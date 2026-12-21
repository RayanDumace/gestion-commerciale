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

        if (! Schema::hasColumn('comptes_standards', 'created_by')) {
            Schema::table('comptes_standards', function (Blueprint $table) use ($isMysql): void {
                if ($isMysql) {
                    LegacyForeignKey::idColumn($table, 'created_by', 'users', true)->after('obligatoire');
                } else {
                    $table->foreignId('created_by')->nullable()->after('obligatoire')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (! Schema::hasIndex('comptes_standards', ['created_by'])) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->index('created_by');
            });
        }

        if ($isMysql) {
            LegacyForeignKey::addIfMissing('comptes_standards', 'created_by', 'users', 'set null');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('comptes_standards', 'created_by')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->dropForeign(['created_by']);
                $table->dropIndex(['created_by']);
                $table->dropColumn('created_by');
            });
        }
    }
};
