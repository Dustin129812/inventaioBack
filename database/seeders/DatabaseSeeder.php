<?php

namespace Database\Seeders;

use App\Models\Bodegas;
use App\Models\Roles;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{


    public function run(): void
    {
        // User::factory(10)->create();
        Roles::insert([
            ['name' => 'admin'],
            ['name' => 'user'],
        ]);
        Bodegas::insert([
            ['name' => 'bodega 1'],
            ['name' => 'bodega 2']
        ]);


        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'), // o Hash::make('password')
            'role_id' => 1,
            'bodega_id' => 1,
        ]);
    }
}
