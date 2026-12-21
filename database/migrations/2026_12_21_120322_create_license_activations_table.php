<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_activations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('license_id')->constrained('licenses')->cascadeOnDelete();
            $table->string('device_id_hash', 64);
            $table->string('device_name')->nullable();
            $table->string('os_username')->nullable();
            $table->string('os_name')->nullable();
            $table->string('os_version')->nullable();
            $table->string('app_version')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('timezone')->nullable();
            $table->string('locale')->nullable();
            $table->json('machine_info')->nullable();
            $table->string('status', 20)->default('active'); // active|revoked|deactivated
            $table->boolean('is_suspect')->default(false);
            $table->string('suspect_reason')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_validated_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['license_id', 'device_id_hash']);
            $table->index(['device_id_hash', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_activations');
    }
};
