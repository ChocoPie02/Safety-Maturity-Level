<?php

/** Angka dengan koma desimal, misalnya 58,91. Yang kosong ditulis sebagai garis pendek. */
function angka(float|int|null $x, int $desimal = 2): string
{
    return $x === null ? '-' : number_format($x, $desimal, ',', '.');
}
