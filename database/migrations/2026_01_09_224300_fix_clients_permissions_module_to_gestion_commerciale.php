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
        // Corriger les permissions clients qui ont le module 'commercial' au lieu de 'gestion_commerciale'
        $permissionsClients = [
            'clients.create',
            'clients.action',
            'clients.view',
        ];

        foreach ($permissionsClients as $permissionName) {
            $permission = DB::table('permissions')->where('name', $permissionName)->first();
            
            if ($permission && $permission->module === 'commercial') {
                // Mettre à jour le module
                DB::table('permissions')
                    ->where('name', $permissionName)
                    ->update([
                        'module' => 'gestion_commerciale',
                        'updated_at' => now(),
                    ]);
                
                // S'assurer que les métadonnées sont également correctes
                $metadata = json_decode($permission->metadata ?? '{}', true);
                $metadata['module'] = 'gestion_commerciale';
                
                DB::table('permissions')
                    ->where('name', $permissionName)
                    ->update([
                        'metadata' => json_encode($metadata),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rétablir le module 'commercial' si nécessaire
        $permissionsClients = [
            'clients.create',
            'clients.action',
            'clients.view',
        ];

        foreach ($permissionsClients as $permissionName) {
            $permission = DB::table('permissions')->where('name', $permissionName)->first();
            
            if ($permission && $permission->module === 'gestion_commerciale') {
                DB::table('permissions')
                    ->where('name', $permissionName)
                    ->update([
                        'module' => 'commercial',
                        'updated_at' => now(),
                    ]);
                
                $metadata = json_decode($permission->metadata ?? '{}', true);
                $metadata['module'] = 'commercial';
                
                DB::table('permissions')
                    ->where('name', $permissionName)
                    ->update([
                        'metadata' => json_encode($metadata),
                        'updated_at' => now(),
                    ]);
            }
        }
    }
};
