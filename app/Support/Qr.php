<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final class Qr
{
    public static function svg(string $isi): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRMarkupSVG::class, 'outputBase64' => false, 'eccLevel' => EccLevel::M, 'svgAddXmlHeader' => false,
            'connectPaths' => true, 'drawLightModules' => false,
        ])))->render($isi);
    }
}
