<?php

namespace App\Exceptions;

use RuntimeException;

/** Langkah periode belum bisa dijalankan. Pesannya ditampilkan ke pengguna. */
class PeriodeDitolak extends RuntimeException {}
