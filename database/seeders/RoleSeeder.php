<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([Role::SuperAdmin, Role::Admin, Role::Operator] as $name) {
            Role::query()->firstOrCreate(['name' => $name]);
        }
    }
}
