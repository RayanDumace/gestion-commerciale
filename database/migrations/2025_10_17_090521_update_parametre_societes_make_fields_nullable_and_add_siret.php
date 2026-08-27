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

        // Déterminer la colonne après laquelle ajouter les nouvelles colonnes
        $afterColumn = 'num_contribuable';
        if (!Schema::hasColumn('parametre_societes', 'num_contribuable')) {
            $afterColumn = 'description';
            if (!Schema::hasColumn('parametre_societes', 'description')) {
                $afterColumn = null;
            }
        }

        Schema::table('parametre_societes', function (Blueprint $table) use ($afterColumn) {
            // Ajouter le champ SIRET
            if (!Schema::hasColumn('parametre_societes', 'siret')) {
                if ($afterColumn) {
                    $table->string('siret', 191)->nullable()->after($afterColumn);
                } else {
                    $table->string('siret', 191)->nullable();
                }
            }
            
            // Ajouter centre_rattachement s'il n'existe pas
            if (!Schema::hasColumn('parametre_societes', 'centre_rattachement')) {
                $afterCol = 'siret';
                if (!Schema::hasColumn('parametre_societes', 'siret')) {
                    $afterCol = $afterColumn ?: null;
                }
                if ($afterCol) {
                    $table->string('centre_rattachement', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('centre_rattachement', 191)->nullable();
                }
            }
        });

        // Ajouter devise_custom après devise
        if (!Schema::hasColumn('parametre_societes', 'devise_custom')) {
            $afterCol = 'devise';
            if (!Schema::hasColumn('parametre_societes', 'devise')) {
                $afterCol = 'tva';
                if (!Schema::hasColumn('parametre_societes', 'tva')) {
                    $afterCol = null;
                }
            }

            Schema::table('parametre_societes', function (Blueprint $table) use ($afterCol) {
                if ($afterCol) {
                    $table->string('devise_custom', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('devise_custom', 191)->nullable();
                }
            });
        }

        // Ajouter les champs de contact 1 après tva ou devise_custom
        $afterContact = 'tva';
        if (!Schema::hasColumn('parametre_societes', 'tva')) {
            $afterContact = 'devise_custom';
            if (!Schema::hasColumn('parametre_societes', 'devise_custom')) {
                $afterContact = 'devise';
                if (!Schema::hasColumn('parametre_societes', 'devise')) {
                    $afterContact = null;
                }
            }
        }

        Schema::table('parametre_societes', function (Blueprint $table) use ($afterContact) {
            // Ajouter les champs de contact 1 s'ils n'existent pas
            if (!Schema::hasColumn('parametre_societes', 'contact1_nom')) {
                if ($afterContact) {
                    $table->string('contact1_nom', 191)->nullable()->after($afterContact);
                } else {
                    $table->string('contact1_nom', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact1_fonction')) {
                $afterCol = 'contact1_nom';
                if (!Schema::hasColumn('parametre_societes', 'contact1_nom')) {
                    $afterCol = $afterContact ?: null;
                }
                if ($afterCol) {
                    $table->string('contact1_fonction', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact1_fonction', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact1_telephone')) {
                $afterCol = 'contact1_fonction';
                if (!Schema::hasColumn('parametre_societes', 'contact1_fonction')) {
                    $afterCol = 'contact1_nom';
                    if (!Schema::hasColumn('parametre_societes', 'contact1_nom')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact1_telephone', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact1_telephone', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact1_email')) {
                $afterCol = 'contact1_telephone';
                if (!Schema::hasColumn('parametre_societes', 'contact1_telephone')) {
                    $afterCol = 'contact1_fonction';
                    if (!Schema::hasColumn('parametre_societes', 'contact1_fonction')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact1_email', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact1_email', 191)->nullable();
                }
            }
            
            // Ajouter les champs de contact 2 s'ils n'existent pas
            if (!Schema::hasColumn('parametre_societes', 'contact2_nom')) {
                $afterCol = 'contact1_email';
                if (!Schema::hasColumn('parametre_societes', 'contact1_email')) {
                    $afterCol = 'contact1_telephone';
                    if (!Schema::hasColumn('parametre_societes', 'contact1_telephone')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact2_nom', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact2_nom', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact2_fonction')) {
                $afterCol = 'contact2_nom';
                if (!Schema::hasColumn('parametre_societes', 'contact2_nom')) {
                    $afterCol = null;
                }
                if ($afterCol) {
                    $table->string('contact2_fonction', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact2_fonction', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact2_telephone')) {
                $afterCol = 'contact2_fonction';
                if (!Schema::hasColumn('parametre_societes', 'contact2_fonction')) {
                    $afterCol = 'contact2_nom';
                    if (!Schema::hasColumn('parametre_societes', 'contact2_nom')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact2_telephone', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact2_telephone', 191)->nullable();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parametre_societes', function (Blueprint $table) {
            $columnsToCheck = [
                'siret',
                'centre_rattachement',
                'devise_custom',
                'contact1_nom',
                'contact1_fonction',
                'contact1_telephone',
                'contact1_email',
                'contact2_nom',
                'contact2_fonction',
                'contact2_telephone'
            ];
            
            foreach ($columnsToCheck as $column) {
                if (Schema::hasColumn('parametre_societes', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
