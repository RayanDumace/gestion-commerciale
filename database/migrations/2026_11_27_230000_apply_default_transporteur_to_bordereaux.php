<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Applique une règle métier explicite : les bordereaux importés sans
     * transporteur sont affectés au transporteur défaut configuré.
     */
    public function up(): void
    {
        if (! Schema::hasTable('transporteurs') || ! Schema::hasTable('bordereaux_livraison')) {
            return;
        }

        $transporteur = $this->resolveConfiguredTransporteur();

        if ($transporteur === null) {
            Log::warning('Transporteur défaut non configuré : aucun bordereau mis à jour. Définissez IMPORT_DEFAULT_TRANSPORTEUR_UUID ou IMPORT_DEFAULT_TRANSPORTEUR_ID.');

            return;
        }

        $hasId = Schema::hasColumn('bordereaux_livraison', 'transporteur_id');
        $hasUuid = Schema::hasColumn('bordereaux_livraison', 'transporteur_uuid');

        if (! $hasId && ! $hasUuid) {
            return;
        }

        $values = [];

        if ($hasId) {
            $values['transporteur_id'] = $transporteur->id;
        }

        if ($hasUuid && isset($transporteur->uuid)) {
            $values['transporteur_uuid'] = $transporteur->uuid;
        }

        $query = DB::table('bordereaux_livraison');

        if ($hasId) {
            $query->whereNull('transporteur_id');
        }

        if ($hasUuid) {
            $query->whereNull('transporteur_uuid');
        }

        $query->update($values);
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function resolveConfiguredTransporteur(): ?object
    {
        $uuid = config('import.default_transporteur_uuid');
        $id = config('import.default_transporteur_id');

        if (blank($uuid) && blank($id)) {
            return null;
        }

        $query = DB::table('transporteurs');

        if (filled($uuid) && Schema::hasColumn('transporteurs', 'uuid')) {
            $query->where('uuid', $uuid);
        } elseif (filled($id)) {
            $query->where('id', $id);
        } else {
            return null;
        }

        $transporteur = $query->first();

        if ($transporteur === null) {
            throw new RuntimeException('Le transporteur défaut configuré est introuvable dans la table transporteurs.');
        }

        return $transporteur;
    }
};
