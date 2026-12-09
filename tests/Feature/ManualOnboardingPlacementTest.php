<?php

use App\Models\CandidateProfile;
use App\Models\Category;
use App\Models\City;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\PaymentTransaction;
use App\Models\Qualification;
use App\Models\ServiceChargeInvoice;
use App\Models\State;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

function setupManualOnboardingTestSchema(): void
{
    $tables = [
        'notifications', 'email_templates', 'payment_transactions', 'candidate_ratings',
        'crm_follow_ups', 'service_charge_invoices', 'job_applications', 'job_posts',
        'candidate_profiles', 'cities', 'states', 'qualifications', 'specializations',
        'subjects', 'categories', 'users',
    ];
    foreach ($tables as $t) {
        Schema::dropIfExists($t);
    }

    Schema::create('users', function (Blueprint $t) {
        $t->id();
        $t->string('name');
        $t->string('email')->unique();
        $t->string('phone')->nullable();
        $t->string('role')->default('candidate');
        $t->boolean('is_active')->default(true);
        $t->string('password');
        $t->string('referral_code')->nullable();
        $t->unsignedBigInteger('referred_by_id')->nullable();
        $t->timestamp('email_verified_at')->nullable();
        $t->rememberToken();
        $t->timestamps();
    });
    foreach (['categories', 'subjects', 'qualifications', 'states'] as $m) {
        Schema::create($m, function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }
    Schema::create('specializations', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('subject_id')->nullable();
        $t->string('name');
        $t->timestamps();
    });
    Schema::create('cities', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('state_id')->nullable();
        $t->string('name');
        $t->boolean('is_active')->default(true);
        $t->timestamps();
    });
    Schema::create('candidate_profiles', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('user_id');
        $t->string('vpa_id')->nullable();
        $t->string('agreement_id')->nullable();
        $t->date('date_of_birth')->nullable();
        $t->text('address')->nullable();
        $t->unsignedBigInteger('category_id')->nullable();
        $t->unsignedBigInteger('subject_id')->nullable();
        $t->unsignedBigInteger('specialization_id')->nullable();
        $t->unsignedBigInteger('highest_qualification_id')->nullable();
        $t->text('other_qualifications')->nullable();
        $t->unsignedBigInteger('preferred_state_id')->nullable();
        $t->unsignedBigInteger('preferred_city_id')->nullable();
        $t->integer('experience_years')->default(0);
        $t->string('gender')->nullable();
        $t->string('english_fluency')->nullable();
        $t->string('residential_preference')->nullable();
        $t->string('availability_to_join')->nullable();
        $t->string('current_school')->nullable();
        $t->string('current_salary')->nullable();
        $t->string('expected_salary')->nullable();
        $t->string('plan_type')->nullable();
        $t->boolean('is_profile_complete')->default(false);
        $t->boolean('is_agreement_signed')->default(false);
        $t->boolean('is_terms_agreed')->default(false);
        $t->boolean('is_fee_paid')->default(false);
        $t->boolean('initial_fee_paid')->default(false);
        $t->decimal('paid_amount', 10, 2)->default(0);
        $t->decimal('pending_amount', 10, 2)->default(0);
        $t->boolean('is_verified')->default(false);
        $t->integer('total_allowed_applications')->default(3);
        $t->integer('used_applications')->default(0);
        $t->string('placed_status')->nullable();
        $t->string('payment_id')->nullable();
        $t->string('resume_path')->nullable();
        $t->string('profile_photo_path')->nullable();
        $t->string('live_photo_path')->nullable();
        $t->string('salary_slip_path')->nullable();
        $t->string('offer_letter_path')->nullable();
        $t->string('agreement_pdf_path')->nullable();
        $t->timestamp('signature_date_time')->nullable();
        $t->timestamp('plan_started_at')->nullable();
        $t->timestamp('registration_completed_at')->nullable();
        $t->timestamps();
    });
    Schema::create('job_posts', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('user_id')->nullable();
        $t->string('title')->nullable();
        $t->string('school_name')->nullable();
        $t->string('status')->default('approved');
        $t->timestamps();
    });
    Schema::create('job_applications', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('job_post_id');
        $t->unsignedBigInteger('candidate_id');
        $t->string('status')->default('applied');
        $t->integer('match_score')->default(0);
        $t->timestamps();
    });
    Schema::create('service_charge_invoices', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('candidate_id');
        $t->unsignedBigInteger('job_application_id')->nullable();
        $t->decimal('amount', 10, 2)->default(0);
        $t->decimal('late_fee', 10, 2)->default(0);
        $t->decimal('points_redeemed', 10, 2)->default(0);
        $t->decimal('discount_amount', 10, 2)->default(0);
        $t->date('due_date')->nullable();
        $t->string('status')->default('pending');
        $t->string('description')->nullable();
        $t->timestamp('payment_date')->nullable();
        $t->timestamps();
    });
    Schema::create('payment_transactions', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('candidate_id')->nullable();
        $t->string('transaction_id')->nullable();
        $t->decimal('amount', 10, 2)->default(0);
        $t->string('type')->nullable();
        $t->string('status')->default('pending');
        $t->text('gateway_response')->nullable();
        $t->timestamps();
    });
    Schema::create('crm_follow_ups', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('candidate_id');
        $t->string('status')->default('open');
        $t->timestamps();
    });
    Schema::create('candidate_ratings', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('candidate_id');
        $t->timestamps();
    });
    Schema::create('email_templates', function (Blueprint $t) {
        $t->id();
        $t->string('name');
        $t->timestamps();
    });
    Schema::create('notifications', function (Blueprint $t) {
        $t->uuid('id')->primary();
        $t->string('type');
        $t->string('notifiable_type');
        $t->unsignedBigInteger('notifiable_id');
        $t->text('data');
        $t->timestamp('read_at')->nullable();
        $t->timestamps();
    });
}

beforeEach(function () {
    setupManualOnboardingTestSchema();
    Mail::fake();
});

test('manual onboarding supports plan auto-price data attributes and old customer placement with service charge', function () {
    $admin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin@example.com',
        'phone' => '9999999999',
        'role' => 'admin',
        'password' => 'password123',
    ]);
    $cat = Category::create(['name' => 'Teaching']);
    $sub = Subject::create(['name' => 'Mathematics']);
    $qual = Qualification::create(['name' => 'M.Sc.']);
    $state = State::create(['name' => 'Bihar']);
    $city = City::create(['state_id' => $state->id, 'name' => 'Patna']);
    $job = JobPost::create([
        'title' => 'TGT Science',
        'school_name' => 'St. Xavier School',
        'status' => 'approved',
    ]);

    $this->actingAs($admin);

    $this->get(route('admin.crm.create'))
        ->assertStatus(200)
        ->assertSee('data-price="500"', false)
        ->assertSee('data-price="1000"', false)
        ->assertSee('has_placement_record');

    // Case 1: Old offline customer on Standard plan (₹500) + pending ₹10,000 service charge
    $this->post(route('admin.crm.store'), [
        'name' => 'Old Offline Candidate',
        'email' => 'old.offline@example.com',
        'phone' => '9876500001',
        'password' => 'secret123',
        'gender' => 'Female',
        'date_of_birth' => '1994-05-10',
        'address' => 'Patna, Bihar',
        'category_id' => $cat->id,
        'subject_id' => $sub->id,
        'highest_qualification_id' => $qual->id,
        'experience_years' => 4,
        'preferred_state_id' => $state->id,
        'preferred_city_id' => $city->id,
        'plan_type' => 'standard',
        'payment_method' => 'CASH',
        'payment_amount' => 500,
        'has_placement_record' => 1,
        'placement_school_name' => 'DPS Patna',
        'placement_job_title' => 'PGT Maths',
        'service_charge_amount' => 10000,
        'service_charge_status' => 'pending',
        'service_charge_due_date' => now()->addDays(10)->toDateString(),
        'service_charge_notes' => 'Old 2025 placement',
    ])->assertRedirect();

    $oldCandidate = User::where('email', 'old.offline@example.com')->firstOrFail();
    expect($oldCandidate->profile->placed_status)->toBe('placed');
    expect((float) $oldCandidate->profile->pending_amount)->toBe(10500.0);
    expect($oldCandidate->duesBreakdown())->toBe([
        'plan_due' => 500.0,
        'service_charge_due' => 10000.0,
        'total_due' => 10500.0,
    ]);

    // Case 2: Old customer placed on a listed job with PAID ₹15,000 service charge
    $this->post(route('admin.crm.store'), [
        'name' => 'Paid Placement Candidate',
        'email' => 'paid.placed@example.com',
        'phone' => '9876500002',
        'password' => 'secret123',
        'gender' => 'Male',
        'date_of_birth' => '1992-03-15',
        'address' => 'Gaya, Bihar',
        'category_id' => $cat->id,
        'subject_id' => $sub->id,
        'highest_qualification_id' => $qual->id,
        'experience_years' => 6,
        'preferred_state_id' => $state->id,
        'preferred_city_id' => $city->id,
        'plan_type' => 'premium',
        'payment_method' => 'ONLINE_TRANSFER',
        'payment_amount' => 1000,
        'has_placement_record' => 1,
        'placement_job_post_id' => $job->id,
        'service_charge_amount' => 15000,
        'service_charge_status' => 'paid',
        'service_charge_payment_method' => 'ONLINE_TRANSFER',
        'service_charge_payment_date' => '2026-10-15',
    ])->assertRedirect();

    $paidCandidate = User::where('email', 'paid.placed@example.com')->firstOrFail();
    expect($paidCandidate->profile->placed_status)->toBe('placed');
    expect((float) $paidCandidate->profile->pending_amount)->toBe(0.0);
    expect(JobApplication::where('candidate_id', $paidCandidate->id)->where('status', 'hired')->exists())->toBeTrue();
    $paidInvoice = ServiceChargeInvoice::where('candidate_id', $paidCandidate->id)->firstOrFail();
    expect($paidInvoice->status)->toBe('paid');
    expect(PaymentTransaction::where('transaction_id', 'MANUAL_SC_'.$paidInvoice->id)->where('status', 'success')->exists())->toBeTrue();
});
