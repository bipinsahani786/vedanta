<?php

use App\Models\StandaloneAgreement;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function setupStandaloneAgreementTestSchema(): void
{
    foreach (['notifications', 'standalone_agreements', 'users'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('phone')->nullable();
        $table->string('role')->default('candidate');
        $table->string('password');
        $table->string('referral_code')->nullable();
        $table->timestamp('email_verified_at')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('standalone_agreements', function (Blueprint $table) {
        $table->id();
        $table->string('agreement_code', 32)->unique();
        $table->string('token', 80)->unique();
        $table->string('recipient_email')->index();
        $table->string('recipient_name')->nullable();
        $table->string('recipient_phone', 30)->nullable();
        $table->string('subject')->nullable();
        $table->text('admin_note')->nullable();
        $table->string('status', 20)->default('pending')->index();
        $table->unsignedBigInteger('sent_by')->nullable();
        $table->timestamp('sent_at')->nullable();
        $table->timestamp('last_sent_at')->nullable();
        $table->unsignedInteger('resent_count')->default(0);
        $table->timestamp('resent_at')->nullable();
        $table->timestamp('expires_at')->nullable()->index();
        $table->timestamp('signed_at')->nullable();
        $table->string('signer_name')->nullable();
        $table->string('signature_type', 20)->nullable();
        $table->longText('signature_data')->nullable();
        $table->string('live_photo_path', 500)->nullable();
        $table->boolean('terms_accepted')->default(false);
        $table->string('signer_ip', 45)->nullable();
        $table->text('signer_user_agent')->nullable();
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->string('pdf_path', 500)->nullable();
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

beforeEach(function () {
    setupStandaloneAgreementTestSchema();
    Storage::fake('public');
});

test('standalone agreement signing requires live photo and location and persists them into PDF', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'role' => 'admin',
        'password' => 'password123',
    ]);

    $agreement = StandaloneAgreement::create([
        'agreement_code' => 'VPA-SA-2026-0001',
        'token' => str_repeat('a', 64),
        'recipient_email' => 'signer@example.com',
        'recipient_name' => 'Rahul Sharma',
        'status' => 'pending',
        'sent_by' => $admin->id,
        'sent_at' => now(),
        'expires_at' => now()->addDays(7),
    ]);

    $this->get(route('standalone-agreement.show', ['token' => $agreement->token]))
        ->assertStatus(200)
        ->assertSee('Live Camera Photo')
        ->assertSee('Live Location (GPS)');

    // Missing live_photo & location should fail validation
    $this->post(route('standalone-agreement.submit', ['token' => $agreement->token]), [
        'signer_name' => 'Rahul Sharma',
        'signature_type' => 'type',
        'typed_signature' => 'Rahul Sharma',
        'terms_accepted' => '1',
    ])->assertSessionHasErrors(['live_photo', 'latitude', 'longitude']);

    // Build a valid 600+ byte PNG data URI
    $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAYAAAAf8/9hAAAAHklEQVR42mNk+M9Qz0AEYBxVSF+FAP5QAw1qGAwAAHYCAQG5z7U2AAAAAElFTkSuQmCC');
    $paddedPng = str_pad($pngBinary, 600, "\0");
    $livePhotoUri = 'data:image/png;base64,' . base64_encode($paddedPng);

    $response = $this->post(route('standalone-agreement.submit', ['token' => $agreement->token]), [
        'signer_name' => 'Rahul Sharma',
        'recipient_phone' => '9876543210',
        'signature_type' => 'type',
        'typed_signature' => 'Rahul Sharma',
        'live_photo' => $livePhotoUri,
        'latitude' => '25.5940950',
        'longitude' => '85.1375645',
        'terms_accepted' => '1',
    ]);

    $response->assertRedirect(route('standalone-agreement.show', ['token' => $agreement->token]));

    $agreement->refresh();
    expect($agreement->status)->toBe('signed');
    expect($agreement->live_photo_path)->not->toBeNull();
    expect((float) $agreement->latitude)->toBe(25.594095);
    expect((float) $agreement->longitude)->toBe(85.1375645);
    expect($agreement->signer_ip)->not->toBeNull();
    Storage::disk('public')->assertExists($agreement->live_photo_path);
    Storage::disk('public')->assertExists($agreement->pdf_path);
});
