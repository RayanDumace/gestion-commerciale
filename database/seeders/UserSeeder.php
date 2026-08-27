<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier si un utilisateur admin existe déjà
        $adminExists = User::where('email', 'admin@example.com')->exists();

        if (!$adminExists) {
            // Créer l'utilisateur admin
            $admin = User::create([
                'name' => 'Administrateur',
                'email' => 'admin@example.com',
                'password' => Hash::make('admin123'),
                'authenticatable_type' => null,
                'authenticatable_id' => null,
                'role' => 'admin',
            ]);

            // Récupérer le rôle super_admin
            $superAdminRole = Role::where('name', 'super_admin')->first();

            if ($superAdminRole) {
                // Assigner le rôle super_admin à l'utilisateur
                $admin->roles()->attach($superAdminRole->id, [
                    'assigned_by' => null,
                    'assigned_at' => now(),
                    'is_active' => true,
                ]);
            }
        }
    }
}
