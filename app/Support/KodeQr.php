<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** QR PNG (data URI) untuk dokumen PDF; butuh ekstensi GD. */
class KodeQr
{
    public static function dataUri(string $isi, int $skala = 5): string
    {
        $opsi = new QROptions(['outputInterface' => QRGdImagePNG::class, 'outputBase64' => true, 'scale' => $skala, 'quietzoneSize' => 1]);

        return (new QRCode($opsi))->render($isi);
    }
}
