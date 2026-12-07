<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transporteurs')) {
            return;
        }

        Schema::table('transporteurs', function (Blueprint $table): void {
            if (! Schema::hasColumn('transporteurs', 'agence_id')) {
                $table->foreignId('agence_id')->nullable()->after('id')->constrained('agences')->nullOnDelete();
            }
            if (! Schema::hasColumn('transporteurs', 'agence_uuid')) {
                $table->uuid('agence_uuid')->nullable()->after('agence_id')->index();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transporteurs')) {
            return;
        }

        Schema::table('transporteurs', function (Blueprint $table): void {
            if (Schema::hasColumn('transporteurs', 'agence_uuid')) {
                $table->dropColumn('agence_uuid');
            }
            if (Schema::hasColumn('transporteurs', 'agence_id')) {
                $table->dropConstrainedForeignId('agence_id');
            }
        });
    }
};
