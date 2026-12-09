<?php

use App\Models\CandidateProfile;
use App\Models\ServiceChargeInvoice;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

function setupCrmDuesTestSchema(): void
{
    $tables = [
        'notifications',
        'email_templates',
        'payment_transactions',
        'candidate_ratings',
        'crm_follow_ups',
        'service_charge_invoices',
        'job_applications',
        'job_posts',
        'candidate_profiles',
        'cities',
        'states',
        'qualifications',
        'specializations',
        'subjects',
        'categories',
        'users',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('phone')->nullable();
        $table->string('role')->default('candidate');
        $table->boolean('is_active')->default(true);
        $table->string('password');
        $table->string('referral_code')->nullable();
        $table->unsignedBigInteger('referred_by_id')->nullable();
        $table->timestamp('email_verified_at')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    foreach (['categories', 'subjects', 'qualifications', 'states'] as $master) {
        Schema::create($master, function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    Schema::create('specializations', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('subject_id')->nullable();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('cities', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('state_id')->nullable();
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('candidate_profiles', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->string('vpa_id')->nullable();
        $table->string('agreement_id')->nullable();
        $table->date('date_of_birth')->nullable();
        $table->text('address')->nullable();
        $table->unsignedBigInteger('category_id')->nullable();
        $table->unsignedBigInteger('subject_id')->nullable();
        $table->unsignedBigInteger('specialization_id')->nullable();
        $table->unsignedBigInteger('highest_qualification_id')->nullable();
        $table->unsignedBigInteger('preferred_state_id')->nullable();
        $table->unsignedBigInteger('preferred_city_id')->nullable();
        $table->integer('experience_years')->default(0);
        $table->string('gender')->nullable();
        $table->string('english_fluency')->nullable();
        $table->string('availability_to_join')->nullable();
        $table->string('current_salary')->nullable();
        $table->string('expected_salary')->nullable();
        $table->string('plan_type')->nullable();
        $table->boolean('is_profile_complete')->default(false);
        $table->boolean('is_agreement_signed')->default(false);
        $table->boolean('is_terms_agreed')->default(false);
        $table->boolean('is_fee_paid')->default(false);
        $table->boolean('initial_fee_paid')->default(false);
        $table->decimal('paid_amount', 10, 2)->default(0);
        $table->decimal('pending_amount', 10, 2)->default(0);
        $table->boolean('is_verified')->default(false);
        $table->integer('total_allowed_applications')->default(3);
        $table->integer('used_applications')->default(0);
        $table->string('placed_status')->nullable();
        $table->string('payment_id')->nullable();
        $table->string('resume_path')->nullable();
        $table->string('profile_photo_path')->nullable();
        $table->string('live_photo_path')->nullable();
        $table->string('passport_photo_path')->nullable();
        $table->string('agreement_pdf_path')->nullable();
        $table->string('manual_agreement_path')->nullable();
        $table->string('signature_type')->nullable();
        $table->text('signature_data')->nullable();
        $table->string('signature_ip_address')->nullable();
        $table->string('signature_device_info')->nullable();
        $table->timestamp('signature_date_time')->nullable();
        $table->timestamp('agreement_signed_at')->nullable();
        $table->timestamp('plan_started_at')->nullable();
        $table->timestamp('registration_completed_at')->nullable();
        $table->timestamps();
    });

    Schema::create('job_posts', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('title')->nullable();
        $table->string('school_name')->nullable();
        $table->string('status')->default('pending');
        $table->timestamps();
    });

    Schema::create('job_applications', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('job_post_id')->nullable();
        $table->unsignedBigInteger('candidate_id');
        $table->string('status')->default('applied');
        $table->timestamps();
    });

    Schema::create('service_charge_invoices', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('candidate_id');
        $table->unsignedBigInteger('job_application_id')->nullable();
        $table->decimal('amount', 10, 2)->default(0);
        $table->decimal('late_fee', 10, 2)->default(0);
        $table->decimal('points_redeemed', 10, 2)->default(0);
        $table->decimal('discount_amount', 10, 2)->default(0);
        $table->date('due_date')->nullable();
        $table->string('status')->default('pending');
        $table->string('description')->nullable();
        $table->timestamp('payment_date')->nullable();
        $table->timestamps();
    });

    Schema::create('crm_follow_ups', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('candidate_id');
        $table->unsignedBigInteger('admin_id')->nullable();
        $table->text('notes')->nullable();
        $table->string('next_action')->nullable();
        $table->date('follow_up_date')->nullable();
        $table->timestamp('follow_up_at')->nullable();
        $table->timestamp('reminder_sent_at')->nullable();
        $table->string('status')->default('open');
        $table->timestamps();
    });

    Schema::create('candidate_ratings', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('candidate_id');
        $table->integer('rating')->default(0);
        $table->text('review')->nullable();
        $table->timestamps();
    });

    Schema::create('payment_transactions', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('candidate_id')->nullable();
        $table->string('transaction_id')->nullable();
        $table->decimal('amount', 10, 2)->default(0);
        $table->string('type')->nullable();
        $table->string('status')->default('pending');
        $table->text('gateway_response')->nullable();
        $table->timestamps();
    });

    Schema::create('email_templates', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('subject')->nullable();
        $table->text('body')->nullable();
        $table->timestamps();
    });

    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->string('notifiable_type');
        $table->unsignedBigInteger('notifiable_id');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });
}

function makeCandidateWithDues(array $userOverrides, array $profileOverrides): User
{
    $user = User::create(array_merge([
        'name' => 'Candidate',
        'email' => uniqid('cand_').'@example.com',
        'phone' => (string) random_int(7000000000, 9999999999),
        'role' => 'candidate',
        'password' => 'password123',
        'email_verified_at' => now(),
    ], $userOverrides));

    CandidateProfile::create(array_merge([
        'user_id' => $user->id,
        'is_profile_complete' => true,
        'is_agreement_signed' => true,
        'is_fee_paid' => false,
        'initial_fee_paid' => false,
        'paid_amount' => 0,
        'pending_amount' => 0,
    ], $profileOverrides));

    return $user;
}

beforeEach(function () {
    setupCrmDuesTestSchema();
});

test('crm separates plan dues and service charge dues in stats, filters, and views', function () {
    $admin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin@example.com',
        'phone' => '9999999999',
        'role' => 'admin',
        'password' => 'password123',
        'email_verified_at' => now(),
    ]);

    // 1. Standard plan user with ₹500 plan balance due (and auto-created plan balance invoice)
    $planOnly = makeCandidateWithDues(
        ['name' => 'Plan Due Candidate'],
        [
            'plan_type' => 'standard',
            'initial_fee_paid' => true,
            'is_fee_paid' => false,
            'paid_amount' => 500,
            'pending_amount' => 500,
        ]
    );
    ServiceChargeInvoice::create([
        'candidate_id' => $planOnly->id,
        'amount' => 500,
        'due_date' => now()->addDays(7),
        'status' => 'pending',
        'description' => ServiceChargeInvoice::PLAN_BALANCE_DESCRIPTION,
    ]);

    // 2. Premium plan user with ₹12,000 placement service charge invoice due
    $serviceOnly = makeCandidateWithDues(
        ['name' => 'Service Charge Candidate'],
        [
            'plan_type' => 'premium',
            'initial_fee_paid' => true,
            'is_fee_paid' => true,
            'paid_amount' => 1000,
            'pending_amount' => 12000,
        ]
    );
    ServiceChargeInvoice::create([
        'candidate_id' => $serviceOnly->id,
        'amount' => 12000,
        'due_date' => now()->addDays(5),
        'status' => 'pending',
        'description' => 'Placement Service Charge',
    ]);

    // 3. Candidate with BOTH ₹500 plan due and ₹8,000 placement service charge invoice (+ ₹300 late fee)
    $bothDues = makeCandidateWithDues(
        ['name' => 'Both Dues Candidate'],
        [
            'plan_type' => 'standard',
            'initial_fee_paid' => true,
            'is_fee_paid' => false,
            'paid_amount' => 500,
            'pending_amount' => 8500,
        ]
    );
    ServiceChargeInvoice::create([
        'candidate_id' => $bothDues->id,
        'amount' => 8000,
        'due_date' => now()->addDays(3),
        'status' => 'overdue',
        'late_fee' => 300,
        'description' => null,
    ]);

    // 4. Unpaid new registrant (₹0 paid, no plan chosen) -> should NOT be in Plan Dues or Service Charge Dues
    $unpaidNew = makeCandidateWithDues(
        ['name' => 'Fresh Unpaid Candidate'],
        [
            'plan_type' => null,
            'initial_fee_paid' => false,
            'is_fee_paid' => false,
            'paid_amount' => 0,
            'pending_amount' => 0,
        ]
    );

    expect($planOnly->duesBreakdown())->toBe([
        'plan_due' => 500.0,
        'service_charge_due' => 0.0,
        'total_due' => 500.0,
    ]);
    expect($serviceOnly->duesBreakdown())->toBe([
        'plan_due' => 0.0,
        'service_charge_due' => 12000.0,
        'total_due' => 12000.0,
    ]);
    expect($bothDues->duesBreakdown())->toBe([
        'plan_due' => 500.0,
        'service_charge_due' => 8300.0,
        'total_due' => 8800.0,
    ]);
    expect($unpaidNew->duesBreakdown())->toBe([
        'plan_due' => 0.0,
        'service_charge_due' => 0.0,
        'total_due' => 0.0,
    ]);

    $this->actingAs($admin);

    // Main CRM page shows both cards and split stats
    $indexResponse = $this->get(route('admin.crm.index'));
    $indexResponse->assertStatus(200)
        ->assertSee('Plan Dues')
        ->assertSee('Service Charge Dues')
        ->assertViewHas('stats', function (array $stats) {
            return $stats['pending_plan_dues'] === 2
                && $stats['pending_plan_dues_amount'] === 1000.0
                && $stats['pending_service_charge_dues'] === 2
                && $stats['pending_service_charge_dues_amount'] === 20300.0;
        });

    // Plan dues filter shows Plan Due + Both Dues, excludes Service-only and Fresh Unpaid
    $this->get(route('admin.crm.index', ['status' => 'pending_plan_dues']))
        ->assertStatus(200)
        ->assertSee('Plan Due Candidate')
        ->assertSee('Both Dues Candidate')
        ->assertDontSee('Service Charge Candidate')
        ->assertDontSee('Fresh Unpaid Candidate');

    // Service charge dues filter shows Service-only + Both Dues, excludes Plan-only and Fresh Unpaid
    $this->get(route('admin.crm.index', ['status' => 'pending_service_charge_dues']))
        ->assertStatus(200)
        ->assertSee('Service Charge Candidate')
        ->assertSee('Both Dues Candidate')
        ->assertDontSee('Plan Due Candidate')
        ->assertDontSee('Fresh Unpaid Candidate');

    // Candidate detail page displays both dues separately
    $this->get(route('admin.crm.show', $bothDues->id))
        ->assertStatus(200)
        ->assertSee('Plan Due: ₹500')
        ->assertSee('Service Charge Due: ₹8,300');
});
