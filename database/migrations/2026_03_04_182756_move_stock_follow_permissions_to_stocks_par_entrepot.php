<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERMISSION_NAMES = ['view.stock_follow', 'export.stock_follow'];

    public function up(): void
    {
        $permissions = DB::table('permissions')
            ->whereIn('name', self::PERMISSION_NAMES)
            ->get();

        foreach ($permissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true) ?? [];
            $metadata['category'] = 'Gestion de Stock';
            $metadata['subcategory'] = 'Stocks par Entrepôt';

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'module' => 'gestion_stock',
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        $permissions = DB::table('permissions')
            ->whereIn('name', self::PERMISSION_NAMES)
            ->get();

        foreach ($permissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true) ?? [];
            unset($metadata['category'], $metadata['subcategory']);
            $metadata = json_encode($metadata);

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'module' => 'stock',
                    'metadata' => $metadata,
                    'updated_at' => now(),
                ]);
        }
    }
};
