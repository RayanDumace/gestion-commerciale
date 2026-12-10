<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('commerciaux')) {
            return;
        }

        Schema::table('commerciaux', function (Blueprint $table): void {
            if (! Schema::hasColumn('commerciaux', 'agence_id')) {
                $table->unsignedBigInteger('agence_id')->nullable()->after('zone_geographique');
            }

            if (! Schema::hasColumn('commerciaux', 'agence_uuid')) {
                $table->char('agence_uuid', 36)->nullable()->after('agence_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('commerciaux')) {
            return;
        }

        Schema::table('commerciaux', function (Blueprint $table): void {
            if (Schema::hasColumn('commerciaux', 'agence_uuid')) {
                $table->dropColumn('agence_uuid');
            }

            if (Schema::hasColumn('commerciaux', 'agence_id')) {
                $table->dropColumn('agence_id');
            }
        });
    }
};
