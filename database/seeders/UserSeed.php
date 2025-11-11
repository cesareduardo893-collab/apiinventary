<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeed extends Seeder {
    public function run() {
        // Usa un valor por defecto directamente
        $adminPassword = 'admin123'; // Cambia por la contraseña que quieras
        
        DB::table('users')->insert([
            [
                'name' => 'Admin',
                'email' => 'admin@gmail.com',
                'email_verified_at' => now(),
                'password' => Hash::make($adminPassword), 
                'role' => 0,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        
        echo "Usuario creado: admin@gmail.com / {$adminPassword}\n";
    }
}