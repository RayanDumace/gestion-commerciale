<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conditionnements') || Schema::hasColumn('conditionnements', 'sous_conditionnement_uuid')) {
            return;
        }

        Schema::table('conditionnements', function (Blueprint $table): void {
            $table->char('sous_conditionnement_uuid', 36)->nullable()->after('sous_conditionnement_id');
            $table->index('sous_conditionnement_uuid', 'cond_sous_cond_uuid_idx');
        });

        if (Schema::hasColumn('conditionnements', 'sous_conditionnement_id') && Schema::hasColumn('conditionnements', 'uuid')) {
            DB::table('conditionnements')
                ->whereNotNull('sous_conditionnement_id')
                ->select('id', 'sous_conditionnement_id')
                ->orderBy('id')
                ->chunkById(100, function ($rows): void {
                    foreach ($rows as $row) {
                        $parentUuid = DB::table('conditionnements')
                            ->where('id', $row->sous_conditionnement_id)
                            ->value('uuid');

                        if ($parentUuid !== null) {
                            DB::table('conditionnements')
                                ->where('id', $row->id)
                                ->update(['sous_conditionnement_uuid' => $parentUuid]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('conditionnements') || ! Schema::hasColumn('conditionnements', 'sous_conditionnement_uuid')) {
            return;
        }

        Schema::table('conditionnements', function (Blueprint $table): void {
            $table->dropIndex('cond_sous_cond_uuid_idx');
            $table->dropColumn('sous_conditionnement_uuid');
        });
    }
};
