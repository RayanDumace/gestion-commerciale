<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            // Ajouter email après bp si bp existe, sinon après tel_2
            if (!Schema::hasColumn('parametre_societes', 'email')) {
                $afterColumn = 'bp';
                if (!Schema::hasColumn('parametre_societes', 'bp')) {
                    $afterColumn = 'tel_2';
                    if (!Schema::hasColumn('parametre_societes', 'tel_2')) {
                        $afterColumn = null;
                    }
                }

                if ($afterColumn) {
                    $table->string('email', 255)->nullable()->after($afterColumn);
                } else {
                    $table->string('email', 255)->nullable();
                }
            }

            // Ajouter site_web après email
            if (!Schema::hasColumn('parametre_societes', 'site_web')) {
                $afterColumn = 'email';
                if (!Schema::hasColumn('parametre_societes', 'email')) {
                    $afterColumn = 'bp';
                    if (!Schema::hasColumn('parametre_societes', 'bp')) {
                        $afterColumn = 'tel_2';
                        if (!Schema::hasColumn('parametre_societes', 'tel_2')) {
                            $afterColumn = null;
                        }
                    }
                }

                if ($afterColumn) {
                    $table->string('site_web', 255)->nullable()->after($afterColumn);
                } else {
                    $table->string('site_web', 255)->nullable();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            $columnsToDrop = [];

            if (Schema::hasColumn('parametre_societes', 'email')) {
                $columnsToDrop[] = 'email';
            }

            if (Schema::hasColumn('parametre_societes', 'site_web')) {
                $columnsToDrop[] = 'site_web';
            }

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
