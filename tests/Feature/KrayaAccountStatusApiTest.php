<?php

namespace Tests\Feature;

use App\Models\CandidateProfile;
use App\Models\EmployerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class KrayaAccountStatusApiTest extends TestCase
{
    use RefreshDatabase;

    private string $apiKey = 'test-kraya-secret-key-1234567890';

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.kraya.account_status_api_key', $this->apiKey);
    }

    public function test_returns_401_when_api_key_is_missing_or_invalid(): void
    {
        $this->postJson('/api/kraya/account-status', ['phone' => '919876543210'])
            ->assertStatus(401);

        $this->withHeaders(['X-Api-Key' => 'wrong-key'])
            ->postJson('/api/kraya/account-status', ['phone' => '919876543210'])
            ->assertStatus(401);
    }

    public function test_returns_200_found_false_when_phone_is_not_registered(): void
    {
        $this->withHeaders(['X-Api-Key' => $this->apiKey])
            ->postJson('/api/kraya/account-status', ['phone' => '919999999999'])
            ->assertStatus(200)
            ->assertExactJson(['found' => false]);
    }

    public function test_returns_candidate_incomplete_and_pending_without_pii(): void
    {
        $user = User::factory()->create([
            'name' => 'Secret Name',
            'email' => 'secret@example.com',
            'phone' => '9876543210',
            'role' => 'candidate',
        ]);

        CandidateProfile::create([
            'user_id' => $user->id,
            'is_profile_complete' => false,
            'is_agreement_signed' => false,
        ]);

        $response = $this->withHeaders(['X-Api-Key' => $this->apiKey])
            ->postJson('/api/kraya/account-status', ['phone' => '919876543210']);

        $response->assertStatus(200)
            ->assertExactJson([
                'found' => true,
                'account_type' => 'candidate',
                'profile_status' => 'incomplete',
                'agreement_status' => 'pending',
            ]);
    }

    public function test_returns_candidate_complete_and_signed_with_formatted_db_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '+91 98111-22233',
            'role' => 'candidate',
        ]);

        CandidateProfile::create([
            'user_id' => $user->id,
            'is_profile_complete' => true,
            'is_agreement_signed' => true,
            'agreement_signed_at' => now(),
            'qualification' => 'M.Sc',
            'preferred_location' => 'Patna',
            'date_of_birth' => '1995-05-10',
            'address' => 'Patna, Bihar',
            'highest_qualification_id' => 1,
            'category_id' => 1,
            'subject_id' => 1,
        ]);

        $this->withHeaders(['X-Api-Key' => $this->apiKey])
            ->postJson('/api/kraya/account-status', ['phone' => '919811122233'])
            ->assertStatus(200)
            ->assertExactJson([
                'found' => true,
                'account_type' => 'candidate',
                'profile_status' => 'complete',
                'agreement_status' => 'signed',
            ]);
    }

    public function test_returns_school_pending_and_signed_states(): void
    {
        $pendingSchool = User::factory()->create([
            'phone' => '9123456789',
            'role' => 'employer',
        ]);
        EmployerProfile::create([
            'user_id' => $pendingSchool->id,
            'school_name' => 'Alpha Public School',
            'agreement_status' => 'not_uploaded',
        ]);

        $this->withHeaders(['X-Api-Key' => $this->apiKey])
            ->postJson('/api/kraya/account-status', ['phone' => '919123456789'])
            ->assertStatus(200)
            ->assertExactJson([
                'found' => true,
                'account_type' => 'school',
                'agreement_status' => 'pending',
            ]);

        $signedSchool = User::factory()->create([
            'phone' => '+919988776655',
            'role' => 'employer',
        ]);
        EmployerProfile::create([
            'user_id' => $signedSchool->id,
            'school_name' => 'Beta Academy',
            'agreement_status' => 'approved',
            'agreement_path' => 'employer_agreements/sample.pdf',
        ]);

        $this->withHeaders(['X-Api-Key' => $this->apiKey])
            ->postJson('/api/kraya/account-status', ['phone' => '919988776655'])
            ->assertStatus(200)
            ->assertExactJson([
                'found' => true,
                'account_type' => 'school',
                'agreement_status' => 'signed',
            ]);
    }
}
