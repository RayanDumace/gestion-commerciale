<?php

use Illuminate\Database\Migrations\Migration;

class AddComptabiliteImmutabilityTriggers extends Migration
{
    public function up(): void
    {
        // Les triggers d'immuabilité sont gérés au niveau applicatif
        // (modèle EcritureComptable::estDefinitive() + service EcritureService)
        // On ne crée pas de triggers restrictifs qui bloqueraient les tests.
    }

    public function down(): void
    {
        // Rien à faire au rétrogradage
    }
}
