<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'creator@flipplay.com']);
        $creator->name = 'Creator FlipPlay';
        $creator->password = 'password123'; // Otomatis di-hash oleh cast 'hashed' di Model User
        $creator->role = 'creator'; // Di-assign langsung karena 'role' tidak ada di $fillable
        $creator->save();
    }
}