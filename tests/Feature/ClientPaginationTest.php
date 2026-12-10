<?php

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');

    foreach (['clients', 'taux_tvas', 'taux_precomptes', 'villes', 'users'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->string('role')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('taux_tvas', function (Blueprint $table): void {
        $table->id();
        $table->string('libelle')->nullable();
        $table->decimal('taux_tva', 8, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('taux_precomptes', function (Blueprint $table): void {
        $table->id();
        $table->string('libelle')->nullable();
        $table->decimal('taux_precompte', 8, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('villes', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->string('raison_sociale')->nullable();
        $table->string('sigle')->nullable();
        $table->string('abrege')->nullable();
        $table->string('type')->nullable();
        $table->string('categorie')->nullable();
        $table->string('nui')->nullable();
        $table->string('email')->nullable();
        $table->decimal('remise', 8, 2)->default(0);
        $table->decimal('solde', 12, 2)->default(0);
        $table->decimal('credit', 12, 2)->default(0);
        $table->decimal('plafond_credit', 12, 2)->default(0);
        $table->integer('delai_echeance')->default(30);
        $table->boolean('is_export')->default(false);
        $table->unsignedBigInteger('taux_tva_id')->nullable();
        $table->unsignedBigInteger('taux_precompte_id')->nullable();
        $table->unsignedBigInteger('ville_id')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->timestamps();
    });

    $this->actingAs(User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Test Client',
        'email' => 'client-pagination@example.test',
        'password' => bcrypt('password'),
        'email_verified_at' => now(),
    ])));
});

function creerClientPaginate(string $nom, string $categorie, string $code): Client
{
    return Client::create([
        'nom' => $nom,
        'code' => $code,
        'categorie' => $categorie,
        'type' => 'societe',
        'delai_echeance' => 30,
    ]);
}

it('returns ten clients per page with global counters', function (): void {
    foreach (range(1, 8) as $index) {
        creerClientPaginate("Client taxable {$index}", 'taxable', 'CLI-T'.$index);
    }
    foreach (range(1, 2) as $index) {
        creerClientPaginate("Client exonere {$index}", 'exonere', 'CLI-E'.$index);
    }
    creerClientPaginate('Client export', 'export', 'CLI-X1');
    creerClientPaginate('Client autre', 'autre', 'CLI-A1');

    $premierePage = $this->getJson('/clients?paginate=1&per_page=10&page=1');
    $premierePage->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.from', 1)
        ->assertJsonPath('meta.to', 10)
        ->assertJsonPath('meta.counts.total', 12)
        ->assertJsonPath('meta.counts.taxable', 8)
        ->assertJsonPath('meta.counts.exonere', 2)
        ->assertJsonPath('meta.counts.export', 1)
        ->assertJsonPath('meta.counts.autre', 1);

    $this->getJson('/clients?paginate=1&per_page=10&page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 2);
});

it('normalises mixed-case and plural client categories in the counters', function (): void {
    creerClientPaginate('Client taxable majuscule', 'TAXABLE', 'CLI-TM1');
    creerClientPaginate('Client exonere majuscule', 'EXONERE', 'CLI-EM1');
    creerClientPaginate('Client export pluriel', 'EXPORTS', 'CLI-XP1');
    creerClientPaginate('Client export minuscule', 'export', 'CLI-XP2');
    creerClientPaginate('Client categorie diverse', 'particulier', 'CLI-PD1');

    $this->getJson('/clients?paginate=1')
        ->assertOk()
        ->assertJsonPath('meta.counts.total', 5)
        ->assertJsonPath('meta.counts.taxable', 1)
        ->assertJsonPath('meta.counts.exonere', 1)
        ->assertJsonPath('meta.counts.export', 2)
        ->assertJsonPath('meta.counts.autre', 1);

    $this->getJson('/clients?paginate=1&categorie=export')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.counts.total', 5);
});

it('applies filters and safe sorting on the paginated endpoint', function (): void {
    creerClientPaginate('Alpha Taxable', 'taxable', 'CLI-003');
    creerClientPaginate('Beta Taxable', 'taxable', 'CLI-001');
    creerClientPaginate('Gamma Exonere', 'exonere', 'CLI-002');

    $this->getJson('/clients?paginate=1&categorie=taxable&tri=code&direction=desc')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.code', 'CLI-003')
        ->assertJsonPath('data.1.code', 'CLI-001')
        ->assertJsonPath('meta.counts.total', 3);

    $this->getJson('/clients?paginate=1&recherche=Gamma')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nom', 'Gamma Exonere');

    $this->getJson('/clients?paginate=1&tri=champ_inexistant&per_page=999')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 50)
        ->assertJsonPath('data.0.nom', 'Alpha Taxable');
});

it('keeps the legacy list response and loads complete client details', function (): void {
    $client = creerClientPaginate('Client detail', 'taxable', 'CLI-D1');

    $this->getJson('/clients')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.nom', 'Client detail');

    $this->getJson("/clients/{$client->id}")
        ->assertOk()
        ->assertJsonPath('id', $client->id)
        ->assertJsonPath('nom', 'Client detail')
        ->assertJsonPath('created_by_name', null)
        ->assertJsonPath('taux_tva', null);
});
