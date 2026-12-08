<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sync_outbox')) {
            return;
        }

        Schema::table('sync_outbox', function (Blueprint $table) {
            if (! Schema::hasColumn('sync_outbox', 'agence_uuid')) {
                $table->uuid('agence_uuid')->nullable()->after('record_uuid')->index();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('sync_outbox') || ! Schema::hasColumn('sync_outbox', 'agence_uuid')) {
            return;
        }

        Schema::table('sync_outbox', function (Blueprint $table) {
            $table->dropColumn('agence_uuid');
        });
    }
};
