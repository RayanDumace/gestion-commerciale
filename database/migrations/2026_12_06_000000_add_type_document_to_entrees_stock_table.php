<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('entrees_stock') || Schema::hasColumn('entrees_stock', 'type_document')) {
            return;
        }

        Schema::table('entrees_stock', function (Blueprint $table): void {
            $table->string('type_document')->nullable()->after('date_entree');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('entrees_stock') || ! Schema::hasColumn('entrees_stock', 'type_document')) {
            return;
        }

        Schema::table('entrees_stock', function (Blueprint $table): void {
            $table->dropColumn('type_document');
        });
    }
};
