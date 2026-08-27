<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('billing_formats', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedInteger('paper_width_mm');
            $table->unsignedInteger('paper_height_mm')->nullable();
            $table->unsignedInteger('margin_top')->default(5);
            $table->unsignedInteger('margin_bottom')->default(5);
            $table->unsignedInteger('margin_left')->default(5);
            $table->unsignedInteger('margin_right')->default(5);
            $table->unsignedInteger('font_size')->default(10);
            $table->boolean('show_table_border')->default(true);
            $table->string('type', 20)->default('page'); // page, ticket
            $table->string('template_type', 20)->default('modular'); // modular, full
            $table->string('header_template', 50)->nullable();
            $table->string('footer_template', 50)->nullable();
            $table->string('body_template', 50)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billing_formats');
    }
};
