<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordres_achat', function (Blueprint $table): void {
            $table->boolean('masque')->default(false)->after('cloture_le');
            $table->timestamp('masque_le')->nullable()->after('masque');
        });
    }

    public function down(): void
    {
        Schema::table('ordres_achat', function (Blueprint $table): void {
            $table->dropColumn(['masque', 'masque_le']);
        });
    }
};
