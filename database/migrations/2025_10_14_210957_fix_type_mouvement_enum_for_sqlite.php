<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pour SQLite, on doit recréer complètement la table
        // car SQLite ne supporte pas la modification d'enum
        
        if (DB::getDriverName() === 'sqlite') {
            // 1. Créer une table temporaire avec la bonne structure
            Schema::create('mouvements_caisse_temp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('caisse_id')->constrained('caisses')->onDelete('cascade');
                // Utiliser TEXT au lieu d'enum pour plus de flexibilité
                $table->string('type_mouvement', 50)->default('entree');
                $table->decimal('montant', 15, 2)->comment('Montant en FCFA');
                $table->text('description')->nullable();
                $table->foreignId('caissier_id')->constrained('caissiers')->onDelete('restrict');
                $table->dateTime('date_operation');
                $table->string('reference')->nullable()->unique();
                $table->enum('statut', ['en_attente', 'valide', 'annule'])->default('valide');
                $table->foreignId('caisse_destination_id')->nullable()->constrained('caisses')->onDelete('set null')->comment('Pour les transferts');
                $table->text('motif')->nullable();
                $table->string('document')->nullable();
                $table->timestamps();

                // Index
                $table->index(['caisse_id', 'type_mouvement', 'date_operation']);
                $table->index('caissier_id');
                $table->index('date_operation');
                $table->index('statut');
            });

            // 2. Copier les données existantes
            DB::statement('INSERT INTO mouvements_caisse_temp 
                SELECT * FROM mouvements_caisse');

            // 3. Supprimer l'ancienne table
            Schema::dropIfExists('mouvements_caisse');

            // 4. Renommer la nouvelle table
            Schema::rename('mouvements_caisse_temp', 'mouvements_caisse');
        } else {
            // Pour MySQL/PostgreSQL, c'est plus simple
            DB::statement("ALTER TABLE mouvements_caisse 
                MODIFY COLUMN type_mouvement 
                ENUM('entree', 'sortie', 'transfert', 'avance', 'encaissement', 'decaissement') 
                DEFAULT 'entree'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pas de rollback possible sans perte de données
        // Les validations empêcheront les mauvaises valeurs
    }
};
