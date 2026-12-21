<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

function makeProgressTestConnection(): array
{
    $directory = storage_path('framework/testing/migrate-with-progress-'.uniqid());
    $database = $directory.'/database.sqlite';

    File::ensureDirectoryExists($directory);
    File::put($database, '');
    File::ensureDirectoryExists($directory.'/migrations');

    File::put($directory.'/migrations/2026_01_01_000000_create_progress_test_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_test_table', function (Blueprint $table) {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_test_table');
    }
};
PHP);

    config([
        'database.connections.progress_test' => [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    return [$directory, $database];
}

it('annonce le nombre de migrations puis chaque migration appliquée', function () {
    [$directory, $database] = makeProgressTestConnection();

    try {
        $this->artisan('app:migrate-with-progress', [
            '--database' => 'progress_test',
            '--path' => [$directory.'/migrations'],
            '--realpath' => true,
            '--force' => true,
        ])
            ->expectsOutputToContain('EM360_TOTAL=1')
            ->expectsOutputToContain('EM360_MIGRATED=1')
            ->expectsOutputToContain('EM360_DONE=1')
            ->assertExitCode(0);

        expect(DB::connection('progress_test')->getSchemaBuilder()->hasTable('progress_test_table'))->toBeTrue();
    } finally {
        DB::purge('progress_test');
        File::deleteDirectory($directory);
    }
});

it('annonce zéro migration quand la base est déjà à jour', function () {
    [$directory, $database] = makeProgressTestConnection();

    try {
        $this->artisan('app:migrate-with-progress', [
            '--database' => 'progress_test',
            '--path' => [$directory.'/migrations'],
            '--realpath' => true,
            '--force' => true,
        ])->assertExitCode(0);

        $this->artisan('app:migrate-with-progress', [
            '--database' => 'progress_test',
            '--path' => [$directory.'/migrations'],
            '--realpath' => true,
            '--force' => true,
        ])
            ->expectsOutputToContain('EM360_TOTAL=0')
            ->expectsOutputToContain('EM360_DONE=0')
            ->assertExitCode(0);
    } finally {
        DB::purge('progress_test');
        File::deleteDirectory($directory);
    }
});
