<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('permissions')->where('name', 'view.valorisation_stock')->exists();

        if (! $exists) {
            DB::table('permissions')->insert([
                'name' => 'view.valorisation_stock',
                'display_name' => 'Voir Valorisation du stock',
                'description' => 'Consulter et exporter la valorisation du stock (CMP et coût standard)',
                'module' => 'Gestion de Stock',
                'action' => 'view',
                'resource' => 'valorisation_stock',
                'is_system' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'view.valorisation_stock')->delete();
    }
};
