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
        if (!Schema::hasTable('clients')) {
            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'rcc')) {
                if (DB::getDriverName() === 'sqlite') {
                    $table->string('rcc', 100)->nullable();
                } else {
                    $table->string('rcc', 100)->nullable()->after('nui');
                }
            }
            if (!Schema::hasColumn('clients', 'bp')) {
                if (DB::getDriverName() === 'sqlite') {
                    $table->string('bp', 100)->nullable();
                } else {
                    $table->string('bp', 100)->nullable()->after('ville_id');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('clients')) {
            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'rcc')) {
                $table->dropColumn('rcc');
            }
            if (Schema::hasColumn('clients', 'bp')) {
                $table->dropColumn('bp');
            }
        });
    }
};
