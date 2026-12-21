<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_validation_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('license_id')->constrained('licenses')->cascadeOnDelete();
            $table->foreignUuid('license_activation_id')->nullable()->constrained('license_activations')->nullOnDelete();
            $table->string('action', 20); // activate|validate|deactivate
            $table->string('result', 20); // success|failed|suspect
            $table->string('message')->nullable();
            $table->string('device_id_hash', 64)->nullable();
            $table->string('device_name')->nullable();
            $table->string('os_username')->nullable();
            $table->string('os_name')->nullable();
            $table->string('os_version')->nullable();
            $table->string('app_version')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('timezone')->nullable();
            $table->string('locale')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['license_id', 'created_at']);
            $table->index(['license_activation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_validation_logs');
    }
};
