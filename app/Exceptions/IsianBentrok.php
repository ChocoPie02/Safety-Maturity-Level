<?php

namespace App\Exceptions;

use RuntimeException;

/** Butir di isian bersama sudah diubah orang lain sejak layar ini dibuka. */
class IsianBentrok extends RuntimeException {}
