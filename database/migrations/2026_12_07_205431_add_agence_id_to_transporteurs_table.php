<?php

use App\Support\Database\LegacyForeignKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::getDriverName() === 'mysql';

        LegacyForeignKey::flushCache();

        if (! Schema::hasTable('transporteurs')) {
            return;
        }

        Schema::table('transporteurs', function (Blueprint $table) use ($isMysql): void {
            if (! Schema::hasColumn('transporteurs', 'agence_id')) {
                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'agence_id', 'agences', true)->after('id');
                } else {
                    $table->foreignId('agence_id')->nullable()->after('id')->constrained('agences')->nullOnDelete();
                }
            }
            if (! Schema::hasColumn('transporteurs', 'agence_uuid')) {
                $table->uuid('agence_uuid')->nullable()->after('agence_id')->index();
            }
        });

        if ($isMysql) {
            LegacyForeignKey::addIfMissing('transporteurs', 'agence_id', 'agences', 'set null');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('transporteurs')) {
            return;
        }

        Schema::table('transporteurs', function (Blueprint $table): void {
            if (Schema::hasColumn('transporteurs', 'agence_uuid')) {
                $table->dropColumn('agence_uuid');
            }
            if (Schema::hasColumn('transporteurs', 'agence_id')) {
                $table->dropConstrainedForeignId('agence_id');
            }
        });
    }
};
