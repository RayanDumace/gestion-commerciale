<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('livraisons', function (Blueprint $table) {
            // Modifier la colonne client_id pour être nullable
            $table->unsignedBigInteger('client_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('livraisons', function (Blueprint $table) {
            // Remettre comme non nullable
            $table->unsignedBigInteger('client_id')->nullable(false)->change();
        });
    }
};

