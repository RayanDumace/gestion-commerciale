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
        $date = now()->format('Ymd');
        foreach (DB::table('paiements')->whereNull('reference')->orWhere('reference', '')->get() as $row) {
            $ref = 'REC'.$date.'-'.str_pad((string) $row->id, 6, '0', STR_PAD_LEFT);
            DB::table('paiements')->where('id', $row->id)->update(['reference' => $ref]);
        }

        $duplicates = DB::table('paiements')
            ->select('reference')
            ->whereNotNull('reference')
            ->where('reference', '!=', '')
            ->groupBy('reference')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('reference');

        foreach ($duplicates as $ref) {
            $ids = DB::table('paiements')->where('reference', $ref)->orderBy('id')->pluck('id');
            $first = true;
            foreach ($ids as $id) {
                if ($first) {
                    $first = false;
                    continue;
                }
                $newRef = $ref.'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
                DB::table('paiements')->where('id', $id)->update(['reference' => $newRef]);
            }
        }

        Schema::table('paiements', function (Blueprint $table) {
            $table->string('reference')->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropUnique(['reference']);
        });
        Schema::table('paiements', function (Blueprint $table) {
            $table->string('reference')->nullable()->change();
        });
    }
};
