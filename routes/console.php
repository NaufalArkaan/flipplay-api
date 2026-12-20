<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:reset', function () {
    $this->info('1/3 Membersihkan file thumbnail bekas latihan...');
    Storage::disk('public')->deleteDirectory('thumbnails');

    $this->info('2/3 Mereset seluruh tabel database (termasuk cache JWT blacklist) & menjalankan seeder...');
    $this->call('migrate:fresh', ['--seed' => true]);

    $this->info('3/3 Selesai! Database (ID reset ke 1) & storage siap untuk pengujian Postman dari awal.');
})->purpose('Reset database, seeder, JWT blacklist cache, dan file upload untuk latihan/demo Postman');