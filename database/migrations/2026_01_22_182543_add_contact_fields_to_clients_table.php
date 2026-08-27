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
        Schema::table('clients', function (Blueprint $table) {
            $table->string('nom_contact')->nullable()->after('email');
            $table->string('tel_contact')->nullable()->after('nom_contact');
            $table->string('adresse_contact')->nullable()->after('tel_contact');
            $table->string('mail_contact')->nullable()->after('adresse_contact');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['nom_contact', 'tel_contact', 'adresse_contact', 'mail_contact']);
        });
    }
};
