<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');

    Schema::dropIfExists('users');
    Schema::dropIfExists('migrations');
    Schema::dropIfExists('activity_logs');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('migrations', function (Blueprint $table) {
        $table->increments('id');
        $table->string('migration');
        $table->integer('batch');
    });

    Schema::create('activity_logs', function (Blueprint $table) {
        $table->increments('id');
    });
});

afterEach(function () {
    Schema::dropIfExists('users');
    Schema::dropIfExists('migrations');
    Schema::dropIfExists('activity_logs');
});

it('importe toutes les lignes des fichiers dépassant mille éléments', function (string $extension) {
    $authUser = User::withoutEvents(fn () => User::factory()->create());
    $rows = [];

    for ($index = 1; $index <= 1205; $index++) {
        $rows[] = ['name' => 'Utilisateur '.$index, 'email' => 'import-'.$index.'@example.test'];
    }

    if ($extension === 'xlsx') {
        $file = UploadedFile::fake()->create('users.xlsx');
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['name', 'email'],
            ...array_map(fn (array $row): array => array_values($row), $rows),
        ]);
        (new Xlsx($spreadsheet))->save($file->getPathname());
        $spreadsheet->disconnectWorksheets();
    } elseif ($extension === 'csv') {
        $content = "name,email\n";
        foreach ($rows as $row) {
            $content .= implode(',', $row)."\n";
        }
        $file = UploadedFile::fake()->createWithContent('users.csv', $content);
    } else {
        $file = UploadedFile::fake()->createWithContent('users.json', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    $this->actingAs($authUser)->postJson('/api/import', [
        'file' => $file,
        'type' => 'users',
        'mode' => 'add',
        'mapping' => json_encode(['name' => 'name', 'email' => 'email'], JSON_THROW_ON_ERROR),
    ])->assertSuccessful()
        ->assertJsonPath('total', 1205)
        ->assertJsonPath('imported', 1205)
        ->assertJsonPath('errors', 0);

    expect(User::where('email', 'like', 'import-%@example.test')->count())->toBe(1205);
    $this->assertDatabaseHas('users', ['email' => 'import-1205@example.test', 'name' => 'Utilisateur 1205']);
})->with(['xlsx', 'csv', 'json']);

it('expose un catalogue dynamique des tables importables', function () {
    $user = User::withoutEvents(fn () => User::factory()->create());

    $response = $this->actingAs($user)->getJson('/api/import/catalog');

    $response->assertSuccessful();

    $tables = collect($response->json('tables'))->pluck('table');
    $formats = collect($response->json('formats'));

    expect($tables)->toContain('users');
    expect($tables)->not()->toContain('migrations');
    expect($formats)->toContain('json');
    expect($formats)->toContain('xml');
    expect($formats)->toContain('sql');
});

it('importe des utilisateurs depuis un fichier json', function () {
    $authUser = User::withoutEvents(fn () => User::factory()->create());

    $payload = [
        [
            'name' => 'Jean Dupont',
            'email' => 'jean.dupont@example.test',
            'password' => 'secret123',
        ],
    ];

    $file = UploadedFile::fake()->createWithContent(
        'users.json',
        json_encode($payload, JSON_THROW_ON_ERROR)
    );

    $response = $this
        ->actingAs($authUser)
        ->postJson('/api/import', [
            'file' => $file,
            'type' => 'users',
            'mode' => 'add',
            'mapping' => json_encode([
                'name' => 'name',
                'email' => 'email',
                'password' => 'password',
            ], JSON_THROW_ON_ERROR),
        ]);

    $response->assertSuccessful();

    $importedUser = User::where('email', 'jean.dupont@example.test')->first();

    expect($importedUser)->not->toBeNull();
    expect($importedUser->name)->toBe('Jean Dupont');
    expect(Hash::check('secret123', $importedUser->password))->toBeTrue();
});

it('préserve les mots de passe déjà hashés lors de l\'importation', function () {
    $authUser = User::withoutEvents(fn () => User::factory()->create());

    // Créer un hash de mot de passe valide
    $hashedPassword = Hash::make('secret123');

    $payload = [
        [
            'name' => 'Marie Martin',
            'email' => 'marie.martin@example.test',
            'password' => $hashedPassword, // Mot de passe déjà hashé
        ],
    ];

    $file = UploadedFile::fake()->createWithContent(
        'users.json',
        json_encode($payload, JSON_THROW_ON_ERROR)
    );

    $response = $this
        ->actingAs($authUser)
        ->postJson('/api/import', [
            'file' => $file,
            'type' => 'users',
            'mode' => 'add',
            'mapping' => json_encode([
                'name' => 'name',
                'email' => 'email',
                'password' => 'password',
            ], JSON_THROW_ON_ERROR),
        ]);

    $response->assertSuccessful();

    $importedUser = User::where('email', 'marie.martin@example.test')->first();

    expect($importedUser)->not->toBeNull();
    expect($importedUser->name)->toBe('Marie Martin');
    // Le mot de passe doit être identique (non re-hashé)
    expect($importedUser->password)->toBe($hashedPassword);
    // Et doit toujours fonctionner pour la connexion
    expect(Hash::check('secret123', $importedUser->password))->toBeTrue();
});
