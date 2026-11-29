<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_state', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_outbox', function (Blueprint $table): void {
            $table->id();
            $table->string('table_name')->index();
            $table->string('record_uuid')->index();
            $table->string('operation', 20); // created, updated, deleted
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamp('synced_at')->nullable()->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['table_name', 'record_uuid']);
        });

        Schema::create('sync_tombstones', function (Blueprint $table): void {
            $table->id();
            $table->string('table_name')->index();
            $table->string('record_uuid')->index();
            $table->timestamp('deleted_at')->index();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['table_name', 'record_uuid']);
        });

        Schema::create('sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('direction', 10); // push, pull
            $table->string('status', 20); // running, success, failed
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('pushed_count')->default(0);
            $table->unsignedInteger('pulled_count')->default(0);
            $table->unsignedInteger('conflict_count')->default(0);
            $table->text('error')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('sync_tombstones');
        Schema::dropIfExists('sync_outbox');
        Schema::dropIfExists('sync_state');
    }
};
