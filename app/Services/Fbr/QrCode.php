<?php

namespace App\Services\Fbr;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Common\Version;
use BaconQrCode\Encoder\Encoder;

/** FBR asks for a version 2 (25 x 25) code. It holds the FBR invoice number. */
class QrCode
{
    public static function dataUri(string $text): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M(), 'ISO-8859-1', Version::getVersionForNumber(2))->getMatrix();
        $size = $matrix->getWidth();
        $scale = 10;
        $quiet = 4; // blank modules that scanners need around the code
        $image = imagecreate(($size + 2 * $quiet) * $scale, ($size + 2 * $quiet) * $scale);
        imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    [$px, $py] = [($x + $quiet) * $scale, ($y + $quiet) * $scale];
                    imagefilledrectangle($image, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
                }
            }
        }
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }
}
