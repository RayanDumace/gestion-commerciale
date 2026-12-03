<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventaires')) {
            Schema::table('inventaires', function (Blueprint $table): void {
                if (! Schema::hasColumn('inventaires', 'annule_par')) {
                    $table->unsignedBigInteger('annule_par')->nullable()->after('valide_par');
                }

                if (! Schema::hasColumn('inventaires', 'annule_par_uuid')) {
                    $table->uuid('annule_par_uuid')->nullable()->after('annule_par');
                }

                if (! Schema::hasColumn('inventaires', 'date_annulation')) {
                    $table->timestamp('date_annulation')->nullable()->after('date_validation');
                }
            });
        }

        if (Schema::hasTable('ligne_inventaires')) {
            Schema::table('ligne_inventaires', function (Blueprint $table): void {
                if (! Schema::hasColumn('ligne_inventaires', 'justifie')) {
                    $table->boolean('justifie')->default(false)->after('conforme');
                }

                if (! Schema::hasColumn('ligne_inventaires', 'justification')) {
                    $table->text('justification')->nullable()->after('justifie');
                }

                if (! Schema::hasColumn('ligne_inventaires', 'justifie_par')) {
                    $table->unsignedBigInteger('justifie_par')->nullable()->after('justification');
                }

                if (! Schema::hasColumn('ligne_inventaires', 'justifie_par_uuid')) {
                    $table->uuid('justifie_par_uuid')->nullable()->after('justifie_par');
                }

                if (! Schema::hasColumn('ligne_inventaires', 'date_justification')) {
                    $table->timestamp('date_justification')->nullable()->after('justifie_par_uuid');
                }

                if (! Schema::hasColumn('ligne_inventaires', 'entree_stock_id')) {
                    $table->unsignedBigInteger('entree_stock_id')->nullable()->after('date_justification');
                }

                if (! Schema::hasColumn('ligne_inventaires', 'sortie_stock_id')) {
                    $table->unsignedBigInteger('sortie_stock_id')->nullable()->after('entree_stock_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ligne_inventaires')) {
            Schema::table('ligne_inventaires', function (Blueprint $table): void {
                foreach (['sortie_stock_id', 'entree_stock_id', 'date_justification', 'justifie_par_uuid', 'justifie_par', 'justification', 'justifie'] as $column) {
                    if (Schema::hasColumn('ligne_inventaires', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('inventaires')) {
            Schema::table('inventaires', function (Blueprint $table): void {
                foreach (['date_annulation', 'annule_par_uuid', 'annule_par'] as $column) {
                    if (Schema::hasColumn('inventaires', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
