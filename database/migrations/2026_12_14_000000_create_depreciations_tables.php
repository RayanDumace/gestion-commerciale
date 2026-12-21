<?php

use App\Support\Database\LegacyForeignKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::getDriverName() === 'mysql';

        LegacyForeignKey::flushCache();

        if (! Schema::hasTable('types_depreciations')) {
            Schema::create('types_depreciations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('code', 30)->unique();
                $table->string('libelle');
                $table->text('description')->nullable();
                $table->decimal('taux_defaut', 5, 2)->default(0);
                $table->string('compte_charge', 20)->default('6813');
                $table->string('compte_provision', 20)->default('391');
                $table->string('compte_reprise', 20)->default('7813');
                $table->boolean('actif')->default(true);
                $table->unsignedInteger('ordre')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('depreciations')) {
            Schema::create('depreciations', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('numero', 50)->unique();
                $table->date('date_constat');
                $table->string('nature', 20)->default('depreciation');
                $table->string('statut', 20)->default('brouillon');

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'entrepot_id', 'agences', true);
                } else {
                    $table->foreignId('entrepot_id')->nullable()->constrained('agences')->nullOnDelete();
                }
                $table->uuid('entrepot_uuid')->nullable()->index();

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'type_depreciation_id', 'types_depreciations', true);
                } else {
                    $table->foreignId('type_depreciation_id')->nullable()->constrained('types_depreciations')->nullOnDelete();
                }
                $table->uuid('type_depreciation_uuid')->nullable()->index();

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'depreciation_origine_id', 'depreciations', true);
                } else {
                    $table->foreignId('depreciation_origine_id')->nullable()->constrained('depreciations')->nullOnDelete();
                }
                $table->uuid('depreciation_origine_uuid')->nullable()->index();

                $table->text('observation')->nullable();
                $table->decimal('total_valeur_brute', 15, 2)->default(0);
                $table->decimal('total_depreciation', 15, 2)->default(0);
                $table->decimal('total_valeur_nette', 15, 2)->default(0);
                $table->decimal('quantite_totale', 15, 3)->default(0);
                $table->unsignedInteger('nombre_articles')->default(0);

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'created_by', 'users', true);
                } else {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                $table->uuid('created_by_uuid')->nullable()->index();

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'valide_par', 'users', true);
                } else {
                    $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
                }
                $table->uuid('valide_par_uuid')->nullable()->index();
                $table->timestamp('date_validation')->nullable();

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'annule_par', 'users', true);
                } else {
                    $table->foreignId('annule_par')->nullable()->constrained('users')->nullOnDelete();
                }
                $table->uuid('annule_par_uuid')->nullable()->index();
                $table->timestamp('date_annulation')->nullable();
                $table->text('motif_annulation')->nullable();

                $table->timestamps();

                $table->index(['statut', 'nature']);
                $table->index('date_constat');
            });
        }

        if (! Schema::hasTable('ligne_depreciations')) {
            Schema::create('ligne_depreciations', function (Blueprint $table) use ($isMysql): void {
                $table->id();
                $table->uuid('uuid')->unique();

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'depreciation_id', 'depreciations');
                } else {
                    $table->foreignId('depreciation_id')->constrained('depreciations')->cascadeOnDelete();
                }
                $table->uuid('depreciation_uuid')->nullable()->index();

                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'article_id', 'articles');
                } else {
                    $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
                }
                $table->uuid('article_uuid')->nullable()->index();

                $table->decimal('quantite', 15, 3)->default(0);
                $table->string('unite', 50)->nullable();
                $table->string('conditionnement')->nullable();
                $table->decimal('multiplicateur', 15, 3)->nullable();
                $table->decimal('cmup_unitaire', 15, 4)->default(0);
                $table->decimal('valeur_brute', 15, 2)->default(0);
                $table->decimal('taux', 5, 2)->nullable();
                $table->decimal('montant_depreciation', 15, 2)->default(0);
                $table->decimal('valeur_nette', 15, 2)->default(0);
                $table->text('observation')->nullable();

                $table->timestamps();
            });
        }

        if ($isMysql) {
            LegacyForeignKey::addIfMissing('depreciations', 'entrepot_id', 'agences', 'set null');
            LegacyForeignKey::addIfMissing('depreciations', 'type_depreciation_id', 'types_depreciations', 'set null');
            LegacyForeignKey::addIfMissing('depreciations', 'depreciation_origine_id', 'depreciations', 'set null');
            LegacyForeignKey::addIfMissing('depreciations', 'created_by', 'users', 'set null');
            LegacyForeignKey::addIfMissing('depreciations', 'valide_par', 'users', 'set null');
            LegacyForeignKey::addIfMissing('depreciations', 'annule_par', 'users', 'set null');

            LegacyForeignKey::addIfMissing('ligne_depreciations', 'depreciation_id', 'depreciations', 'cascade');
            LegacyForeignKey::addIfMissing('ligne_depreciations', 'article_id', 'articles', 'cascade');
        }

        $this->seedTypes();
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_depreciations');
        Schema::dropIfExists('depreciations');
        Schema::dropIfExists('types_depreciations');
    }

    private function seedTypes(): void
    {
        if (! Schema::hasTable('types_depreciations')) {
            return;
        }

        $types = [
            ['code' => 'OBSOLESCENCE', 'libelle' => 'Obsolescence', 'description' => 'Articles devenus obsolètes ou technologiquement dépassés.', 'taux_defaut' => 50, 'ordre' => 1],
            ['code' => 'CASSE', 'libelle' => 'Casse / avarie', 'description' => 'Articles endommagés, cassés ou non commercialisables.', 'taux_defaut' => 100, 'ordre' => 2],
            ['code' => 'PEREMPTION', 'libelle' => 'Péremption', 'description' => 'Articles arrivés à péremption ou proches de la date limite.', 'taux_defaut' => 100, 'ordre' => 3],
            ['code' => 'COMMERCIALE', 'libelle' => 'Dépréciation commerciale', 'description' => 'Baisse de valeur liée au marché ou à une promotion nécessaire.', 'taux_defaut' => 30, 'ordre' => 4],
            ['code' => 'TECHNOLOGIQUE', 'libelle' => 'Dépréciation technologique', 'description' => 'Perte de valeur liée à l’évolution technologique.', 'taux_defaut' => 20, 'ordre' => 5],
            ['code' => 'AUTRE', 'libelle' => 'Autre dépréciation', 'description' => 'Dépréciation spécifique à documenter.', 'taux_defaut' => 0, 'ordre' => 6],
        ];

        foreach ($types as $type) {
            $exists = DB::table('types_depreciations')->where('code', $type['code'])->exists();

            if ($exists) {
                continue;
            }

            $attributes = [
                'code' => $type['code'],
                'libelle' => $type['libelle'],
                'description' => $type['description'],
                'taux_defaut' => $type['taux_defaut'],
                'compte_charge' => '6813',
                'compte_provision' => '391',
                'compte_reprise' => '7813',
                'actif' => true,
                'ordre' => $type['ordre'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('types_depreciations', 'uuid')) {
                $attributes['uuid'] = (string) Str::uuid();
            }

            DB::table('types_depreciations')->insert($attributes);
        }
    }
};
