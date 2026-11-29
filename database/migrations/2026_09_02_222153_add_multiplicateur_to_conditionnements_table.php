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
            $table->decimal('multiplicateur', 12, 4)
                ->default(1)
                ->after('libelle')
                ->comment('Nombre de pièces contenu dans ce conditionnement');
        });

        DB::table('conditionnements')
            ->select(['id', 'libelle'])
            ->orderBy('id')
            ->each(function (object $conditionnement): void {
                preg_match('/(?:^|[^0-9])([0-9]+(?:[.,][0-9]+)?)\s*$/u', (string) $conditionnement->libelle, $matches);

                DB::table('conditionnements')
                    ->where('id', $conditionnement->id)
                    ->update([
                        'multiplicateur' => isset($matches[1])
                            ? max(1, (float) str_replace(',', '.', $matches[1]))
                            : 1,
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conditionnements', function (Blueprint $table) {
            $table->dropColumn('multiplicateur');
        });
    }
};
