<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR Code (Model 2) Generator backed by chillerlan/php-qrcode.
 */
class QrCodeGenerator
{
    /**
     * Generate an SVG data URI for the given string.
     */
    public static function svgDataUri(string $text, int $size = 200, int $margin = 2): string
    {
        $svg = self::svg($text, $size, $margin);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Generate SVG markup for the given string.
     */
    public static function svg(string $text, int $size = 200, int $margin = 2): string
    {
        $options = new QROptions([
            'eccLevel' => EccLevel::M,
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'quietzoneSize' => $margin,
            'svgAddXmlHeader' => false,
            'svgViewBoxSize' => $size,
            'drawLightModules' => false,
        ]);

        return (new QRCode($options))->render($text);
    }

    /**
     * Generate PNG data URI if GD is available, otherwise SVG data URI.
     */
    public static function pngDataUri(string $text, int $pixelSize = 6, int $margin = 2): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return self::svgDataUri($text, 200, $margin);
        }

        $options = new QROptions([
            'eccLevel' => EccLevel::M,
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => max(1, $pixelSize),
            'quietzoneSize' => max(1, $margin),
            'imageTransparent' => false,
        ]);

        return (new QRCode($options))->render($text);
    }

    /**
     * Constructs a 2D boolean grid representing the QR Code matrix.
     *
     * @return array<int, array<int, bool>>
     */
    public static function matrix(string $text): array
    {
        $options = new QROptions([
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 0,
        ]);

        $qr = new QRCode($options);
        $qr->addByteSegment($text);
        $qrMatrix = $qr->getQRMatrix();
        $raw = $qrMatrix->getMatrix();

        return array_map(
            static fn (array $row): array => array_map(
                static fn (int $cell): bool => $qrMatrix->isDark($cell),
                $row
            ),
            $raw
        );
    }
}
