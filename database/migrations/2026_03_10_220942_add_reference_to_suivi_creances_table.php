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
        Schema::table('suivi_creances', function (Blueprint $table) {
            $table->string('reference', 50)->nullable()->unique()->after('id');
        });

        foreach (DB::table('suivi_creances')->whereNull('reference')->get() as $row) {
            $ref = 'SC'.now()->format('Ymd').'-'.str_pad((string) $row->id, 6, '0', STR_PAD_LEFT);
            DB::table('suivi_creances')->where('id', $row->id)->update(['reference' => $ref]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suivi_creances', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn('reference');
        });
    }
};
