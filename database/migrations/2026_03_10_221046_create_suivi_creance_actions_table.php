<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('suivi_creance_actions');

        $dataType = 'bigint';
        $columnType = '';

        if (DB::getDriverName() !== 'sqlite' && Schema::hasTable('suivi_creances')) {
            $engine = DB::selectOne(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                ['suivi_creances']
            );
            if ($engine && strtoupper((string) $engine->ENGINE) !== 'INNODB') {
                DB::statement('ALTER TABLE suivi_creances ENGINE=InnoDB');
            }

            $idSpec = DB::selectOne(
                'SELECT DATA_TYPE, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                ['suivi_creances', 'id']
            );

            $dataType = $idSpec ? strtolower((string) $idSpec->DATA_TYPE) : 'bigint';
            $columnType = $idSpec ? strtolower((string) $idSpec->COLUMN_TYPE) : '';
        }

        Schema::create('suivi_creance_actions', function (Blueprint $table) use ($dataType, $columnType) {
            $table->id();

            if ($dataType === 'int') {
                str_contains($columnType, 'unsigned')
                    ? $table->unsignedInteger('suivi_creance_id')
                    : $table->integer('suivi_creance_id');
            } else {
                $table->unsignedBigInteger('suivi_creance_id');
            }

            $table->string('type', 30)->comment('relance ou rappel');
            $table->string('reference', 50)->unique()->comment('Numéro unique pour retrouver l\'action');
            $table->dateTime('date_action');
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->index(['suivi_creance_id', 'type']);
            $table->index('date_action');

            $table->foreign('suivi_creance_id')->references('id')->on('suivi_creances')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suivi_creance_actions');
    }
};
