<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['activity_logs', 'users'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->foreignId('user_id')->nullable();
        $table->string('action');
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->string('resource')->nullable();
        $table->text('description')->nullable();
        $table->json('properties')->nullable();
        $table->string('ip_address')->nullable();
        $table->string('user_agent')->nullable();
        $table->string('route')->nullable();
        $table->string('method')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });
});

it('affiche la page Export', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('exports.index'));

    $response->assertOk();
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page): \Inertia\Testing\AssertableInertia => $page
        ->component('Export')
        ->has('tableOptions')
        ->has('formatOptions')
    );
});

it('valide les champs requis lors de lexport', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->from(route('exports.index'))
        ->actingAs($user)
        ->post(route('exports.export'), []);

    $response->assertRedirect(route('exports.index'));
    $response->assertSessionHasErrors(['table', 'format']);
});

it('permet dexporter une table au format CSV', function (): void {
    $user = User::factory()->create();

    DB::table('users')->insert([
        'name' => 'Export Test',
        'email' => 'export@example.com',
        'password' => bcrypt('password'),
    ]);

    $response = $this
        ->actingAs($user)
        ->post(route('exports.export'), [
            'table' => 'users',
            'format' => 'csv',
        ]);

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $content = $response->streamedContent();

    expect($content)->toContain('email')
        ->and($content)->toContain('export@example.com');
});

