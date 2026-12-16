<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            'Infrastruktur Jalan',
            'Penerangan Jalan Umum',
            'Kebersihan dan Persampahan',
            'Fasilitas Umum',
            'Drainase dan Banjir',
            'Lingkungan',
            'Pelayanan Publik',
            'Lainnya',
        ] as $name) {
            Category::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => \Illuminate\Support\Str::slug($name)],
            );
        }
    }
}
