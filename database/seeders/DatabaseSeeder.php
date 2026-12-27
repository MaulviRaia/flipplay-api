<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CreatorUserSeeder::class);

        User::factory()->create([
            'name' => 'Andi Pratama',
            'email' => 'andi@flipplay.test',
        ]);

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@flipplay.test',
        ]);

        Media::insert([
            [
                'title' => 'Solo Leveling',
                'type' => 'Manhwa',
                'genre' => 'Action',
                'count' => 179,
                'year' => 2018,
                'synopsis' => 'Sung Jinwoo bangkit dari hunter terlemah menjadi hunter terkuat.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Attack on Titan',
                'type' => 'Anime',
                'genre' => 'Action',
                'count' => 87,
                'year' => 2013,
                'synopsis' => 'Pertarungan umat manusia melawan Titan di balik tembok.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
