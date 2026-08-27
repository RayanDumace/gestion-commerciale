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

        // Déterminer la colonne après laquelle ajouter centre_rattachement
        $afterColumn = 'num_contribuable';
        if (!Schema::hasColumn('parametre_societes', 'num_contribuable')) {
            $afterColumn = null;
        }

        Schema::table('parametre_societes', function (Blueprint $table) use ($afterColumn) {
            // Centre de rattachement (obligatoire) - seulement si n'existe pas
            if (!Schema::hasColumn('parametre_societes', 'centre_rattachement')) {
                if ($afterColumn) {
                    $table->string('centre_rattachement', 191)->default('Non spécifié')->after($afterColumn);
                } else {
                    $table->string('centre_rattachement', 191)->default('Non spécifié');
                }
            }
        });

        // Ajouter devise_custom après devise
        if (!Schema::hasColumn('parametre_societes', 'devise_custom')) {
            $afterCol = 'devise';
            if (!Schema::hasColumn('parametre_societes', 'devise')) {
                $afterCol = null;
            }

            Schema::table('parametre_societes', function (Blueprint $table) use ($afterCol) {
                if ($afterCol) {
                    $table->string('devise_custom', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('devise_custom', 191)->nullable();
                }
            });
        }

        // Déterminer où placer les contacts (après tva ou devise_custom)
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
            // Contact 1 - seulement si n'existent pas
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

            // Contact 2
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
            if (!Schema::hasColumn('parametre_societes', 'contact2_email')) {
                $afterCol = 'contact2_telephone';
                if (!Schema::hasColumn('parametre_societes', 'contact2_telephone')) {
                    $afterCol = 'contact2_fonction';
                    if (!Schema::hasColumn('parametre_societes', 'contact2_fonction')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact2_email', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact2_email', 191)->nullable();
                }
            }

            // Contact 3
            if (!Schema::hasColumn('parametre_societes', 'contact3_nom')) {
                $afterCol = 'contact2_email';
                if (!Schema::hasColumn('parametre_societes', 'contact2_email')) {
                    $afterCol = 'contact2_telephone';
                    if (!Schema::hasColumn('parametre_societes', 'contact2_telephone')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact3_nom', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact3_nom', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact3_fonction')) {
                $afterCol = 'contact3_nom';
                if (!Schema::hasColumn('parametre_societes', 'contact3_nom')) {
                    $afterCol = null;
                }
                if ($afterCol) {
                    $table->string('contact3_fonction', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact3_fonction', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact3_telephone')) {
                $afterCol = 'contact3_fonction';
                if (!Schema::hasColumn('parametre_societes', 'contact3_fonction')) {
                    $afterCol = 'contact3_nom';
                    if (!Schema::hasColumn('parametre_societes', 'contact3_nom')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact3_telephone', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact3_telephone', 191)->nullable();
                }
            }
            if (!Schema::hasColumn('parametre_societes', 'contact3_email')) {
                $afterCol = 'contact3_telephone';
                if (!Schema::hasColumn('parametre_societes', 'contact3_telephone')) {
                    $afterCol = 'contact3_fonction';
                    if (!Schema::hasColumn('parametre_societes', 'contact3_fonction')) {
                        $afterCol = null;
                    }
                }
                if ($afterCol) {
                    $table->string('contact3_email', 191)->nullable()->after($afterCol);
                } else {
                    $table->string('contact3_email', 191)->nullable();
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

        // Supprimer les colonnes seulement si elles existent
        $columnsToDrop = [];
        $columns = [
            'centre_rattachement',
            'devise_custom',
            'contact1_nom',
            'contact1_fonction',
            'contact1_telephone',
            'contact1_email',
            'contact2_nom',
            'contact2_fonction',
            'contact2_telephone',
            'contact2_email',
            'contact3_nom',
            'contact3_fonction',
            'contact3_telephone',
            'contact3_email'
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('parametre_societes', $column)) {
                $columnsToDrop[] = $column;
            }
        }

        if (!empty($columnsToDrop)) {
            Schema::table('parametre_societes', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
