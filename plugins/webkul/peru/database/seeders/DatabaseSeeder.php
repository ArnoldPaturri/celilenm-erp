<?php

namespace Webkul\Peru\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UbigeoSeeder::class,
            PeruAccountSeeder::class,
            PeruTaxSeeder::class,
        ]);
    }
}
