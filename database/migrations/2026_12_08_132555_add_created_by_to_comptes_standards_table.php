<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('comptes_standards', 'created_by')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->foreignId('created_by')->nullable()->after('obligatoire')->constrained('users')->nullOnDelete();
                $table->index('created_by');
            });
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
