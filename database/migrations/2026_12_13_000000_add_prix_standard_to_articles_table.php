<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('articles', 'prix_standard')) {
            Schema::table('articles', function (Blueprint $table): void {
                $table->decimal('prix_standard', 15, 2)->nullable()->after('prix_achat');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('articles', 'prix_standard')) {
            Schema::table('articles', function (Blueprint $table): void {
                $table->dropColumn('prix_standard');
            });
        }
    }
};
