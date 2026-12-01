<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suivi_creances', function (Blueprint $table) {
            $table->string('reference', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('suivi_creances', function (Blueprint $table) {
            $table->string('reference', 50)->nullable()->change();
        });
    }
};
