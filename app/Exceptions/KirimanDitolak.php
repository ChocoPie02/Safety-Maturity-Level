<?php

namespace App\Exceptions;

use Exception;

/** Kiriman responden yang tidak bisa diterima, dengan penjelasan yang boleh dibaca responden. */
class KirimanDitolak extends Exception
{
    /** @param string $sebab identitas, sudah_mengisi, ditutup, atau isian */
    public function __construct(string $pesan, public readonly string $sebab)
    {
        parent::__construct($pesan);
    }
}
