<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_presences') || ! Schema::hasColumn('user_presences', 'uuid')) {
            return;
        }

        $sessionHashes = DB::table('user_presences')
            ->whereNull('uuid')
            ->pluck('session_hash');

        foreach ($sessionHashes as $sessionHash) {
            DB::table('user_presences')
                ->where('session_hash', $sessionHash)
                ->update(['uuid' => (string) Str::uuid()]);
        }
    }

    /**
     * Les uuid créés ici ne peuvent pas être distingués de ceux déjà présents.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }
};
