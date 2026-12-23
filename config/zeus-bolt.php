<?php

use App\Http\Middleware\TutupBolt;
use App\Models\Bagian;
use App\Models\ButirJawaban;
use App\Models\Kuesioner;
use App\Models\Pertanyaan;
use App\Models\Respon;
use App\Models\User;
use LaraZeus\Bolt\Models\Category;
use LaraZeus\Bolt\Models\Collection;

/*
 * Bolt menyimpan kuesioner, pertanyaan, dan jawaban. Halaman publiknya ditutup,
 * dan modelnya diganti supaya pertanyaan yang sudah dijawab tidak bisa dihapus.
 */
return [
    'middleware' => [TutupBolt::class],

    'models' => [
        'Category' => Category::class,
        'Collection' => Collection::class,
        'Field' => Pertanyaan::class,
        'FieldResponse' => ButirJawaban::class,
        'Form' => Kuesioner::class,
        'Response' => Respon::class,
        'Section' => Bagian::class,
        'User' => User::class,
    ],

    'show_core_presets' => false,
];
