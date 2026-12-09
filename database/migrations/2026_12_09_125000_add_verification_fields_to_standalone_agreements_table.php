<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standalone_agreements', function (Blueprint $table) {
            $table->string('live_photo_path', 500)->nullable()->after('signature_data');
            $table->decimal('latitude', 10, 7)->nullable()->after('signer_user_agent');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('standalone_agreements', function (Blueprint $table) {
            $table->dropColumn(['live_photo_path', 'latitude', 'longitude']);
        });
    }
};
