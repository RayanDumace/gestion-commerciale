<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            if (!Schema::hasColumn('parametre_societes', 'is_active')) {
                $table->boolean('is_active')->default(false)->after('afficher_agences_construction');
            }

            if (!Schema::hasColumn('parametre_societes', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('is_active');
            }
        });

        $activeExists = DB::table('parametre_societes')->where('is_active', true)->exists();

        if (!$activeExists) {
            $firstCompany = DB::table('parametre_societes')->orderBy('id')->first();

            if ($firstCompany) {
                DB::table('parametre_societes')
                    ->where('id', $firstCompany->id)
                    ->update(['is_active' => true]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            if (Schema::hasColumn('parametre_societes', 'logo_path')) {
                $table->dropColumn('logo_path');
            }

            if (Schema::hasColumn('parametre_societes', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
