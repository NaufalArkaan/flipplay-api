<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat User Biasa (role otomatis default = 'user')
        $user1 = User::create([
            'name' => 'Naufal',
            'email' => 'naufal@example.com',
            'password' => 'password123',
        ]);

        $user2 = User::create([
            'name' => 'OtakuUser',
            'email' => 'otaku@example.com',
            'password' => 'password123',
        ]);

        // 2. Panggil CreatorSeeder untuk membuat akun role 'creator' (User ID 3)
        $this->call([
            CreatorSeeder::class,
        ]);

        // 3. Data Media Awal (ID 1 - 4)
        $m1 = Media::create([
            'title' => 'Frieren: Beyond Journey\'s End',
            'type' => 'Anime',
            'genre' => 'Adventure, Fantasy',
            'status' => 'Finished',
            'episodes' => 28,
            'score' => 9.3,
        ]);

        $m2 = Media::create([
            'title' => 'Attack on Titan',
            'type' => 'Anime',
            'genre' => 'Action, Drama',
            'status' => 'Finished',
            'episodes' => 89,
            'score' => 9.0,
        ]);

        $m3 = Media::create([
            'title' => 'Jujutsu Kaisen',
            'type' => 'Anime',
            'genre' => 'Action, Supernatural',
            'status' => 'Ongoing',
            'episodes' => 47,
            'score' => 8.6,
        ]);

        $m4 = Media::create([
            'title' => 'Steins;Gate',
            'type' => 'Anime',
            'genre' => 'Sci-Fi, Thriller',
            'status' => 'Finished',
            'episodes' => 24,
            'score' => 9.1,
        ]);

        // 4. Relasi koleksi awal untuk User ID 1 (Naufal)
        $user1->media()->attach([$m1->id, $m2->id]);
    }
}