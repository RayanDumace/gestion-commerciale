<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('conditionnements', function (Blueprint $table) {
            $table->string('conditionnement', 191)->nullable()->after('id');
        });

        DB::table('conditionnements')
            ->select(['id', 'libelle'])
            ->orderBy('id')
            ->each(function (object $reference): void {
                $conditionnement = trim((string) $reference->libelle);
                $libelle = preg_replace(
                    '/\s*(?:[-\/_x×]\s*)?[0-9]+(?:[.,][0-9]+)?\s*$/iu',
                    '',
                    $conditionnement,
                );
                $libelle = trim((string) $libelle) ?: $conditionnement;

                DB::table('conditionnements')
                    ->where('id', $reference->id)
                    ->update([
                        'conditionnement' => $conditionnement,
                        'libelle' => $libelle,
                    ]);
            });

        Schema::table('conditionnements', function (Blueprint $table) {
            $table->string('conditionnement', 191)->nullable(false)->change();
            $table->index('conditionnement', 'cond_conditionnement_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conditionnements', function (Blueprint $table) {
            $table->dropIndex('cond_conditionnement_idx');
            $table->dropColumn('conditionnement');
        });
    }
};
