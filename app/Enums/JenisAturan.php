<?php

namespace App\Enums;

/** Jenis angka yang menentukan skor otomatis. */
enum JenisAturan: string
{
    case Smkp = 'smkp';
    case Persen = 'persen';
    case Jumlah = 'jumlah';
    case Rasio = 'rasio';
}
