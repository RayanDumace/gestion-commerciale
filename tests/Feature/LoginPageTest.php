<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    URL::forceRootUrl('http://localhost');
    $this->withoutVite();

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('parametre_societes', function (Blueprint $table) {
        $table->id();
        $table->string('nom');
        $table->string('nom_court');
        $table->boolean('is_active')->default(false);
        $table->string('logo_path')->nullable();
        $table->timestamps();
    });

    DB::table('users')->insert([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

test('login page displays the connected company name', function () {
    DB::table('parametre_societes')->insert([
        'nom' => 'K2N Cameroun',
        'nom_court' => 'K2N',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->get('/login');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/Login')
        ->where('entrepriseNom', 'K2N Cameroun'));
});

test('login page does not display a company name when none is configured', function () {
    $response = $this->get('/login');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/Login')
        ->where('entrepriseNom', null));
});
