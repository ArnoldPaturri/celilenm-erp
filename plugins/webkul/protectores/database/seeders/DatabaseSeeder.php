<?php

namespace Webkul\Protectores\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MaterialSeeder::class,
            AdicionalSeeder::class,
            AttributeSeeder::class,
        ]);
    }
}
