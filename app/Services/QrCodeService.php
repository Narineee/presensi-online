<?php

namespace App\Services;

use Mpdf\QrCode\Output\Svg;
use Mpdf\QrCode\QrCode;

class QrCodeService
{
    /**
     * Menghasilkan data URI SVG (data:image/svg+xml;base64,...) untuk QR Code.
     */
    public static function generateSvgDataUri(string $text, int $size = 120, string $color = '#0c3773'): string
    {
        $qrCode = new QrCode($text);
        $qrCode->disableBorder();
        $svgOutput = (new Svg)->output($qrCode, $size, 'white', $color);

        return 'data:image/svg+xml;base64,'.base64_encode($svgOutput);
    }

    /**
     * Menghasilkan raw XML SVG untuk disematkan inline dalam HTML.
     */
    public static function generateSvg(string $text, int $size = 120, string $color = '#0c3773'): string
    {
        $qrCode = new QrCode($text);
        $qrCode->disableBorder();

        return (new Svg)->output($qrCode, $size, 'white', $color);
    }
}
