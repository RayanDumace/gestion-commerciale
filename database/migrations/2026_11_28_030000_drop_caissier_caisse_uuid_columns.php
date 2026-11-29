<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Le pivot caissier_caisse reste sur les clés legacy : ses appelants
     * fournissent des identifiants et la relation deviendrait UUID-first.
     */
    public function up(): void
    {
        if (! Schema::hasTable('caissier_caisse')) {
            return;
        }

        Schema::table('caissier_caisse', function (Blueprint $table): void {
            if (Schema::hasColumn('caissier_caisse', 'caissier_uuid')) {
                $table->dropColumn('caissier_uuid');
            }

            if (Schema::hasColumn('caissier_caisse', 'caisse_uuid')) {
                $table->dropColumn('caisse_uuid');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('caissier_caisse')) {
            return;
        }

        Schema::table('caissier_caisse', function (Blueprint $table): void {
            if (! Schema::hasColumn('caissier_caisse', 'caissier_uuid')) {
                $table->string('caissier_uuid')->nullable();
            }

            if (! Schema::hasColumn('caissier_caisse', 'caisse_uuid')) {
                $table->string('caisse_uuid')->nullable();
            }
        });
    }
};
