<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sequences_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 8);
            $table->string('scope_key', 96);
            $table->unsignedBigInteger('next_value')->default(1);
            $table->timestamps();

            $table->unique(['type', 'scope_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sequences_documents');
    }
};
