<?php

/** Angka dengan koma desimal, misalnya 12,34. Yang kosong ditulis sebagai garis pendek. */
function angka(float|int|null $x, int $desimal = 2): string
{
    return $x === null ? '-' : number_format($x, $desimal, ',', '.');
}
