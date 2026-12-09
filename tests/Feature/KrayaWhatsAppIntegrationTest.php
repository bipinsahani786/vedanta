<?php

namespace Tests\Feature;

use App\Jobs\SendBulkWhatsAppJob;
use App\Jobs\SendCandidateBulkWhatsAppChunkJob;
use App\Models\CandidateProfile;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WhatsAppMessageLog;
use App\Services\KrayaWhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KrayaWhatsAppIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function configureWhatsAppFake(): void
    {
        config()->set('services.kraya.whatsapp_enabled', true);
        config()->set('services.kraya.whatsapp_token', 'test-jwt-token');
        config()->set('services.kraya.whatsapp_from', '916205222537');
        config()->set('services.kraya.whatsapp_base_url', 'https://api.kraya-ai.com/api');

        Http::fake([
            'https://api.kraya-ai.com/api/whatsapp/templates*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'display_name' => 'vpa_payment_confirmed',
                        'category' => 'UTILITY',
                        'language' => 'en',
                        'status' => 'APPROVED',
                        'affected_sequences_count' => 1,
                        'components' => [
                            ['type' => 'BODY', 'text' => 'Payment confirmed cleanly.'],
                        ],
                    ],
                    [
                        'id' => 2,
                        'display_name' => 'vpa_profile_forwarded',
                        'category' => 'UTILITY',
                        'language' => 'en',
                        'status' => 'APPROVED',
                        'affected_sequences_count' => 1,
                        'components' => [
                            ['type' => 'BODY', 'text' => 'Hi {{1}}, your profile has been forwarded.'],
                        ],
                    ],
                    [
                        'id' => 3,
                        'display_name' => 'vpa_profile_reminder_1',
                        'category' => 'MARKETING',
                        'language' => 'en',
                        'status' => 'APPROVED',
                        'affected_sequences_count' => 1,
                        'components' => [
                            ['type' => 'BODY', 'text' => 'Hi {{1}}, complete your profile.'],
                        ],
                    ],
                ],
            ], 200),
            'https://api.kraya-ai.com/api/whatsapp/template-message' => Http::response([
                'success' => true,
                'message' => 'Queued',
                'message_id' => 'wamid.test.123',
            ], 200),
            'https://api.kraya-ai.com/api/whatsapp/session-message' => Http::response([
                'success' => true,
                'message' => 'Session Queued',
                'message_id' => 'wamid.sess.456',
            ], 200),
        ]);
    }

    public function test_option_one_hybrid_defaults_and_master_switch_and_dedup(): void
    {
        $this->configureWhatsAppFake();
        Cache::forget(KrayaWhatsAppService::CACHE_TEMPLATES_KEY);
        $wa = app(KrayaWhatsAppService::class);

        // Option 1: Transactional defaults ON, sequence-overlap defaults OFF
        $this->assertTrue($wa->isMasterEnabled());
        $this->assertTrue($wa->isEventEnabled('payment_confirmed'));
        $this->assertTrue($wa->isEventEnabled('application_shortlisted'));
        $this->assertFalse($wa->isEventEnabled('onboarding_profile_reminder'));
        $this->assertFalse($wa->isEventEnabled('website_lead_welcome'));

        // Transactional event sends with fitted 0 params for vpa_payment_confirmed
        $res1 = $wa->sendEventTemplate('payment_confirmed', '9876543210', 'Asha Sharma', ['Asha'], null);
        $this->assertTrue($res1['success']);
        $this->assertSame('wamid.test.123', $res1['message_id']);
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'recipient_phone' => '919876543210',
            'event_key' => 'payment_confirmed',
            'template_name' => 'vpa_payment_confirmed',
            'status' => 'sent',
        ]);

        // Rapid second identical event hits 10-min cooldown dedup
        $resDup = $wa->sendEventTemplate('payment_confirmed', '9876543210', 'Asha Sharma', ['Asha'], null);
        $this->assertFalse($resDup['success']);
        $this->assertSame('duplicate_cooldown', $resDup['reason'] ?? null);

        // Sequence-overlap event is skipped cleanly
        $resOff = $wa->sendEventTemplate('onboarding_profile_reminder', '9876543210', 'Asha Sharma', ['Asha'], null);
        $this->assertFalse($resOff['success']);
        $this->assertSame('event_disabled', $resOff['reason'] ?? null);

        // Master switch OFF blocks even transactional events
        SiteSetting::setValue(KrayaWhatsAppService::SETTING_MASTER_KEY, '0');
        $resMasterOff = $wa->sendEventTemplate('application_shortlisted', '9876543210', 'Asha Sharma', ['Asha'], null);
        $this->assertFalse($resMasterOff['success']);
        $this->assertSame('master_disabled', $resMasterOff['reason'] ?? null);
    }

    public function test_admin_whatsapp_settings_bulk_whatsapp_crm_and_schools_endpoints(): void
    {
        $this->configureWhatsAppFake();
        Cache::forget(KrayaWhatsAppService::CACHE_TEMPLATES_KEY);

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@vedanta.test',
            'phone' => '9111111111',
            'role' => 'admin',
            'password' => Hash::make('Password123!'),
        ]);

        $cand = User::create([
            'name' => 'Riya Verma',
            'email' => 'riya@vedanta.test',
            'phone' => '9876543211',
            'role' => 'candidate',
            'password' => Hash::make('Password123!'),
        ]);
        CandidateProfile::create([
            'user_id' => $cand->id,
            'is_fee_paid' => false,
        ]);

        $school = User::create([
            'name' => 'Delhi Public School',
            'email' => 'dps@vedanta.test',
            'phone' => '9876543212',
            'role' => 'employer',
            'password' => Hash::make('Password123!'),
        ]);

        // Settings GET & POST
        $this->actingAs($admin)->get(route('admin.whatsapp-settings.index'))->assertStatus(200);
        $this->actingAs($admin)->post(route('admin.whatsapp-settings.update'), [
            'master_enabled' => '1',
            'from_number' => '916205222537',
            'events' => [
                'payment_confirmed' => ['enabled' => '1', 'template' => 'vpa_payment_confirmed'],
                'onboarding_profile_reminder' => ['enabled' => '1', 'template' => 'vpa_profile_reminder_1'],
            ],
        ])->assertRedirect();

        $this->assertSame('1', SiteSetting::getValue('wa_event_onboarding_profile_reminder_enabled'));

        // Bulk WhatsApp Page GET & POST
        $this->actingAs($admin)->get(route('admin.bulk-whatsapp.index'))->assertStatus(200);

        Bus::fake();
        $this->actingAs($admin)->post(route('admin.bulk-whatsapp.send'), [
            'send_mode' => 'template',
            'template_name' => 'vpa_profile_forwarded',
            'params' => ['{first_name}'],
            'target_type' => 'candidate',
        ])->assertRedirect();
        Bus::assertDispatched(SendBulkWhatsAppJob::class);

        // Candidate CRM Bulk WhatsApp
        $this->actingAs($admin)->post(route('admin.crm.candidate.bulk-whatsapp'), [
            'candidate_ids' => [$cand->id],
            'send_mode' => 'smart_onboarding',
        ])->assertRedirect();
        Bus::assertDispatched(SendCandidateBulkWhatsAppChunkJob::class);

        // Candidate CRM Single WhatsApp (real HTTP fake)
        $this->actingAs($admin)->post(route('admin.crm.candidate.send-whatsapp', $cand->id), [
            'send_mode' => 'template',
            'template_name' => 'vpa_profile_forwarded',
            'params' => ['{first_name}'],
        ])->assertRedirect();
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'user_id' => $cand->id,
            'recipient_phone' => '919876543211',
            'event_key' => 'crm_candidate_single',
            'status' => 'sent',
        ]);

        // School CRM Single & Bulk WhatsApp
        $this->actingAs($admin)->post(route('admin.schools.send-whatsapp', $school->id), [
            'send_mode' => 'session',
            'session_message' => 'Hello {first_name}',
        ])->assertRedirect();
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'user_id' => $school->id,
            'recipient_phone' => '919876543212',
            'message_type' => 'session',
            'status' => 'sent',
        ]);

        $this->actingAs($admin)->post(route('admin.schools.bulk-whatsapp'), [
            'school_ids' => [$school->id],
            'send_mode' => 'template',
            'template_name' => 'vpa_profile_forwarded',
            'params' => ['{first_name}'],
        ])->assertRedirect();
        Bus::assertDispatched(SendBulkWhatsAppJob::class);

        // Also render CRM Index, CRM Show, Schools Index, Schools Show, Bulk Email, Referral Dashboard
        $this->actingAs($admin)->get(route('admin.crm.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.crm.show', $cand->id))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.schools.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.schools.show', $school->id))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.bulk-email.index'))->assertStatus(200);
    }
}
