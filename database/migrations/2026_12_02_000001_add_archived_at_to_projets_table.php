<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('projets', 'archived_at')) {
            return;
        }

        Schema::table('projets', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('date_annulation');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('projets', 'archived_at')) {
            return;
        }

        Schema::table('projets', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
