<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('articles', 'prix_libelles')) {
                $table->json('prix_libelles')->nullable();
            }

            if (! Schema::hasColumn('articles', 'charges_achat')) {
                $table->decimal('charges_achat', 15, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            if (Schema::hasColumn('articles', 'prix_libelles')) {
                $table->dropColumn('prix_libelles');
            }

            if (Schema::hasColumn('articles', 'charges_achat')) {
                $table->dropColumn('charges_achat');
            }
        });
    }
};
