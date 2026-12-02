<?php

namespace Database\Seeders;

use App\Models\MediaCast;
use Illuminate\Database\Seeder;

class MediaCastSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        MediaCast::factory(10)->create();
    }
}
