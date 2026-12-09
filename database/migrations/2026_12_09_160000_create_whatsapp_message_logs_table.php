<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 32)->index();
            $table->string('message_type', 24)->default('template'); // template | session
            $table->string('event_key', 64)->nullable()->index();
            $table->string('template_name', 120)->nullable()->index();
            $table->json('params_json')->nullable();
            $table->text('message_body')->nullable();
            $table->string('status', 24)->default('sent')->index(); // sent | failed | skipped
            $table->string('provider_message_id', 120)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('error_message')->nullable();
            $table->json('response_json')->nullable();
            $table->timestamps();

            $table->index(['recipient_phone', 'event_key', 'created_at'], 'wa_logs_phone_event_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_message_logs');
    }
};
