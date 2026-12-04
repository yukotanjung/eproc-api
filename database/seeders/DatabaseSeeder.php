<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            JobTypeSeeder::class,
            JobFieldSeeder::class,
            ProcurementStageSeeder::class,
            ProcurementMethodSeeder::class,
            UnitSeeder::class,
            ProvinceCitySeeder::class,
            EducationLevelSeeder::class,
            BusinessTypeSeeder::class,
        ]);
    }
}
