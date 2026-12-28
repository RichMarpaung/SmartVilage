<?php

namespace App\Support;

class LoginCaptcha
{
    public const SESSION_KEY = 'login_captcha_code';

    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const LENGTH = 5;

    /**
     * Generate a new captcha code, store it in session, and return its image data URI.
     */
    public function generate(): string
    {
        $code = $this->randomCode();
        session([self::SESSION_KEY => $code]);

        return $this->renderDataUri($code);
    }

    /**
     * Verify the submitted captcha against the session code and consume it.
     */
    public function verify(?string $input): bool
    {
        $expected = session(self::SESSION_KEY);
        session()->forget(self::SESSION_KEY);

        if (! is_string($expected) || $expected === '' || ! is_string($input)) {
            return false;
        }

        return hash_equals(mb_strtolower($expected), mb_strtolower(trim($input)));
    }

    private function randomCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $code;
    }

    private function renderDataUri(string $code): string
    {
        if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
            return $this->renderPngDataUri($code);
        }

        return $this->renderSvgDataUri($code);
    }

    private function renderPngDataUri(string $code): string
    {
        $width = 160;
        $height = 48;
        $image = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($image, 245, 248, 244);
        imagefilledrectangle($image, 0, 0, $width, $height, $bg);

        $gridColor = imagecolorallocate($image, 224, 235, 226);
        for ($x = 12; $x < $width; $x += 16) {
            imageline($image, $x, 0, $x, $height, $gridColor);
        }
        for ($y = 10; $y < $height; $y += 12) {
            imageline($image, 0, $y, $width, $y, $gridColor);
        }

        $lineColors = [
            imagecolorallocate($image, 167, 211, 182),
            imagecolorallocate($image, 186, 207, 193),
            imagecolorallocate($image, 214, 211, 209),
        ];

        for ($i = 0; $i < 5; $i++) {
            imageline(
                $image,
                random_int(0, (int) ($width / 3)),
                random_int(0, $height),
                random_int((int) ($width * 2 / 3), $width),
                random_int(0, $height),
                $lineColors[array_rand($lineColors)],
            );
        }

        for ($i = 0; $i < 70; $i++) {
            imagesetpixel(
                $image,
                random_int(0, $width - 1),
                random_int(0, $height - 1),
                $lineColors[array_rand($lineColors)],
            );
        }

        $textPalette = [
            [6, 78, 59],
            [15, 95, 29],
            [28, 25, 23],
            [4, 120, 87],
        ];

        $slotWidth = (int) (($width - 20) / strlen($code));

        foreach (str_split($code) as $index => $char) {
            $glyph = imagecreatetruecolor(18, 24);
            imagealphablending($glyph, false);
            imagesavealpha($glyph, true);
            $transparent = imagecolorallocatealpha($glyph, 0, 0, 0, 127);
            imagefilledrectangle($glyph, 0, 0, 18, 24, $transparent);

            [$r, $g, $b] = $textPalette[array_rand($textPalette)];
            $ink = imagecolorallocate($glyph, $r, $g, $b);
            imagestring($glyph, 5, 4, 4, $char, $ink);

            $rotated = imagerotate($glyph, random_int(-16, 16), $transparent);
            imagedestroy($glyph);

            $srcW = imagesx($rotated);
            $srcH = imagesy($rotated);
            $scale = 1.65;
            $dstW = (int) round($srcW * $scale);
            $dstH = (int) round($srcH * $scale);

            $dstX = 10 + ($index * $slotWidth) + random_int(-2, 3);
            $dstY = (int) round(($height - $dstH) / 2) + random_int(-4, 4);

            imagecopyresampled($image, $rotated, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);
            imagedestroy($rotated);
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    private function renderSvgDataUri(string $code): string
    {
        $chars = '';
        $colors = ['#064e3b', '#0f5f1d', '#1c1917', '#047857'];

        foreach (str_split($code) as $index => $char) {
            $x = 22 + ($index * 28) + random_int(-2, 2);
            $y = 31 + random_int(-3, 3);
            $angle = random_int(-14, 14);
            $color = $colors[array_rand($colors)];
            $safeChar = htmlspecialchars($char, ENT_QUOTES, 'UTF-8');
            $chars .= "<text x=\"{$x}\" y=\"{$y}\" fill=\"{$color}\" font-family=\"monospace\" font-size=\"24\" font-weight=\"800\" transform=\"rotate({$angle} {$x} {$y})\">{$safeChar}</text>";
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="48" viewBox="0 0 160 48">'
            .'<rect width="160" height="48" fill="#f5f8f4" rx="8"/>'
            .'<path d="M8 14 Q80 4 152 18" stroke="#a7d3b6" stroke-width="1.5" fill="none"/>'
            .'<path d="M10 36 Q85 44 150 28" stroke="#bacfc1" stroke-width="1.5" fill="none"/>'
            .$chars
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
