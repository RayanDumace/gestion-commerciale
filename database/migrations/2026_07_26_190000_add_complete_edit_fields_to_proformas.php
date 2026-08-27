<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proformas', function (Blueprint $table) {
            $table->foreignId('remise_id')->nullable()->after('remise')->constrained('remises')->nullOnDelete();
            $table->foreignId('motif_remise_id')->nullable()->after('remise_id')->constrained('motifs_remise')->nullOnDelete();
            $table->text('justification_remise')->nullable()->after('motif_remise_id');
        });

        Schema::table('ligne_proformas', function (Blueprint $table) {
            $table->decimal('multiplicateur', 12, 3)->default(1)->after('type_unite');
        });
    }

    public function down(): void
    {
        Schema::table('ligne_proformas', function (Blueprint $table) {
            $table->dropColumn('multiplicateur');
        });
        Schema::table('proformas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('motif_remise_id');
            $table->dropConstrainedForeignId('remise_id');
            $table->dropColumn('justification_remise');
        });
    }
};
