<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'owner@resto.test'], [
            'name' => 'Pemilik',
            'password' => 'password',
            'role' => Role::Owner,
        ]);

        $this->call(MasterDataSeeder::class);

        if (! app()->isProduction()) {
            $this->call([DemoSeeder::class, SampleMenuSeeder::class]);
        }
    }
}
