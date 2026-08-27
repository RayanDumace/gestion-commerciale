<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Commercial;
use App\Models\Vendeur;
use App\Models\Caissier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class SyncExistingUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:existing-users {--force : Forcer la synchronisation même si des comptes existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchroniser les commerciaux, vendeurs et caissiers existants avec la table users';
    
    /**
     * Rapport de synchronisation
     */
    protected $rapport = [];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
