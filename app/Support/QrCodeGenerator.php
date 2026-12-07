<?php

namespace App\Support;

/**
 * Pure PHP QR Code (Model 2) Generator.
 * Encodes text/URLs to an SVG or PNG data URI without external dependencies.
 */
class QrCodeGenerator
{
    private const EXP_TABLE = [
        1, 2, 4, 8, 16, 32, 64, 128, 29, 58, 116, 232, 205, 135, 19, 38,
        76, 152, 45, 90, 180, 117, 234, 201, 143, 3, 6, 12, 24, 48, 96, 192,
        157, 39, 78, 156, 37, 74, 148, 53, 106, 212, 217, 223, 219, 211, 219, 211,
        219, 211, 219, 211, 219, 211, 219, 211, 219, 211, 219, 211, 219, 211, 219, 211
    ];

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
        $matrix = self::matrix($text);
        $count = count($matrix);
        $totalSize = $count + ($margin * 2);

        $rects = [];
        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if ($matrix[$y][$x]) {
                    $px = $x + $margin;
                    $py = $y + $margin;
                    $rects[] = "<rect x=\"{$px}\" y=\"{$py}\" width=\"1\" height=\"1\" fill=\"#000000\"/>";
                }
            }
        }

        $rectsMarkup = implode('', $rects);

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalSize} {$totalSize}\" width=\"{$size}\" height=\"{$size}\" shape-rendering=\"crispEdges\"><rect width=\"100%\" height=\"100%\" fill=\"#ffffff\"/>{$rectsMarkup}</svg>";
    }

    /**
     * Generate PNG data URI if GD is available.
     */
    public static function pngDataUri(string $text, int $pixelSize = 6, int $margin = 2): string
    {
        $matrix = self::matrix($text);
        $count = count($matrix);
        $totalModules = $count + ($margin * 2);
        $imgSize = $totalModules * $pixelSize;

        if (! function_exists('imagecreatetruecolor')) {
            return self::svgDataUri($text, $imgSize, $margin);
        }

        $image = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefill($image, 0, 0, $white);

        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if ($matrix[$y][$x]) {
                    $x1 = ($x + $margin) * $pixelSize;
                    $y1 = ($y + $margin) * $pixelSize;
                    imagefilledrectangle($image, $x1, $y1, $x1 + $pixelSize - 1, $y1 + $pixelSize - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($image);
        $data = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($data);
    }

    /**
     * Constructs a 2D boolean grid representing the QR Code matrix.
     */
    public static function matrix(string $text): array
    {
        // QR version capacity table for Byte mode with Level M error correction
        // [version, total_codewords, ec_codewords, data_codewords, num_blocks, align_positions]
        $versions = [
            1 => [26, 10, 16, 1, []],
            2 => [44, 16, 28, 1, [6, 18]],
            3 => [70, 26, 44, 1, [6, 22]],
            4 => [100, 36, 64, 2, [6, 26]],
            5 => [134, 48, 86, 2, [6, 30]],
            6 => [172, 64, 108, 4, [6, 34]],
            7 => [196, 72, 124, 4, [6, 22, 38]],
        ];

        $rawLen = strlen($text);
        $selectedVersion = null;

        foreach ($versions as $ver => $spec) {
            $charCountBits = ($ver <= 9) ? 8 : 16;
            $dataCapacityBits = $spec[2] * 8;
            $requiredBits = 4 + $charCountBits + ($rawLen * 8);
            if ($requiredBits <= $dataCapacityBits) {
                $selectedVersion = $ver;
                break;
            }
        }

        if ($selectedVersion === null) {
            $selectedVersion = 7;
        }

        $spec = $versions[$selectedVersion];
        $totalCodewords = $spec[0];
        $ecCodewords = $spec[1];
        $dataCodewords = $spec[2];

        // 1. Bit Stream Construction (Byte Mode)
        $bits = '0100'; // Byte mode indicator
        $charCountBits = 8;
        $bits .= str_pad(decbin($rawLen), $charCountBits, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $rawLen; $i++) {
            $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }

        // Terminator
        $maxDataBits = $dataCodewords * 8;
        $needed = $maxDataBits - strlen($bits);
        $terminatorLen = min(4, max(0, $needed));
        $bits .= str_repeat('0', $terminatorLen);

        // Pad to byte boundary
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        // Pad bytes (0xEC, 0x11)
        $padBytes = ['11101100', '00010001'];
        $padIdx = 0;
        while (strlen($bits) < $maxDataBits) {
            $bits .= $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Convert bits to data bytes
        $dataBytes = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $dataBytes[] = bindec(substr($bits, $i, 8));
        }

        // 2. Reed-Solomon Error Correction Code & Interleaving
        $numBlocks = $spec[3];
        $ecBytesPerBlock = (int) ($ecCodewords / $numBlocks);
        $dataBytesPerBlock = (int) ($dataCodewords / $numBlocks);

        $dataBlocks = [];
        $ecBlocks = [];
        for ($b = 0; $b < $numBlocks; $b++) {
            $start = $b * $dataBytesPerBlock;
            $blockData = array_slice($dataBytes, $start, $dataBytesPerBlock);
            $dataBlocks[] = $blockData;
            $ecBlocks[] = self::calculateReedSolomon($blockData, $ecBytesPerBlock);
        }

        // Interleave data codewords
        $interleaved = [];
        for ($i = 0; $i < $dataBytesPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $interleaved[] = $dataBlocks[$b][$i];
            }
        }

        // Interleave EC codewords
        for ($i = 0; $i < $ecBytesPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $interleaved[] = $ecBlocks[$b][$i];
            }
        }

        $finalCodewords = $interleaved;

        // 3. Construct Matrix
        $size = 17 + ($selectedVersion * 4);
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // Finder patterns
        self::placeFinderPattern($matrix, $reserved, 0, 0);
        self::placeFinderPattern($matrix, $reserved, $size - 7, 0);
        self::placeFinderPattern($matrix, $reserved, 0, $size - 7);

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $matrix[6][$i] = ($i % 2 === 0);
            $reserved[6][$i] = true;
            $matrix[$i][6] = ($i % 2 === 0);
            $reserved[$i][6] = true;
        }

        // Alignment patterns for version >= 2
        $alignPos = $spec[4];
        if (! empty($alignPos)) {
            foreach ($alignPos as $ay) {
                foreach ($alignPos as $ax) {
                    if ($reserved[$ay][$ax]) {
                        continue;
                    }
                    self::placeAlignmentPattern($matrix, $reserved, $ax - 2, $ay - 2);
                }
            }
        }

        // Reserve format information areas
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
        $matrix[$size - 8][8] = true; // Dark module
        $reserved[$size - 8][8] = true;

        // 4. Place Data Bits
        $dataBits = '';
        foreach ($finalCodewords as $byte) {
            $dataBits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $bitIdx = 0;
        $bitLen = strlen($dataBits);
        $direction = -1; // Going up
        $col = $size - 1;

        while ($col > 0) {
            if ($col === 6) {
                $col--;
            } // Skip vertical timing pattern
            for ($rowStep = 0; $rowStep < $size; $rowStep++) {
                $row = ($direction === -1) ? ($size - 1 - $rowStep) : $rowStep;
                for ($c = 0; $c < 2; $c++) {
                    $currCol = $col - $c;
                    if (! $reserved[$row][$currCol]) {
                        $bit = ($bitIdx < $bitLen) ? ($dataBits[$bitIdx] === '1') : false;
                        $bitIdx++;

                        // Apply Mask Pattern 0: (row + col) % 2 === 0
                        $mask = (($row + $currCol) % 2 === 0);
                        $matrix[$row][$currCol] = $bit ^ $mask;
                    }
                }
            }
            $direction = -$direction;
            $col -= 2;
        }

        // 5. Apply Format Information (Level M = 00, Mask 0 = 000 -> 101010000010010 masked with 101010000010010 XOR 101010000010010 = 0)
        // Format info for (Level M, Mask 0): raw bits 00000 -> BCH 0000000000 -> XOR mask 101010000010010
        $formatBits = '101010000010010';
        self::placeFormatInfo($matrix, $size, $formatBits);

        return $matrix;
    }

    private static function placeFinderPattern(array &$matrix, array &$reserved, int $x, int $y): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $nx = $x + $dx;
                $ny = $y + $dy;
                if ($nx >= 0 && $nx < count($matrix) && $ny >= 0 && $ny < count($matrix)) {
                    $reserved[$ny][$nx] = true;
                    if ($dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6) {
                        $isOuter = ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6);
                        $isInner = ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4);
                        $matrix[$ny][$nx] = ($isOuter || $isInner);
                    } else {
                        $matrix[$ny][$nx] = false;
                    }
                }
            }
        }
    }

    private static function placeAlignmentPattern(array &$matrix, array &$reserved, int $x, int $y): void
    {
        for ($dy = 0; $dy < 5; $dy++) {
            for ($dx = 0; $dx < 5; $dx++) {
                $matrix[$y + $dy][$x + $dx] = ($dx === 0 || $dx === 4 || $dy === 0 || $dy === 4 || ($dx === 2 && $dy === 2));
                $reserved[$y + $dy][$x + $dx] = true;
            }
        }
    }

    private static function placeFormatInfo(array &$matrix, int $size, string $bits): void
    {
        $coordsTopLeft = [
            [0, 8], [1, 8], [2, 8], [3, 8], [4, 8], [5, 8], [7, 8], [8, 8],
            [8, 7], [8, 5], [8, 4], [8, 3], [8, 2], [8, 1], [8, 0]
        ];

        $coordsAround = [
            [8, $size - 1], [8, $size - 2], [8, $size - 3], [8, $size - 4], [8, $size - 5], [8, $size - 6], [8, $size - 7],
            [$size - 8, 8], [$size - 7, 8], [$size - 6, 8], [$size - 5, 8], [$size - 4, 8], [$size - 3, 8], [$size - 2, 8], [$size - 1, 8]
        ];

        for ($i = 0; $i < 15; $i++) {
            $val = ($bits[$i] === '1');
            $matrix[$coordsTopLeft[$i][1]][$coordsTopLeft[$i][0]] = $val;
            $matrix[$coordsAround[$i][1]][$coordsAround[$i][0]] = $val;
        }
    }

    private static function calculateReedSolomon(array $data, int $ecCount): array
    {
        // Precomputed Galois Field GF(256) tables
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $exp[$i + 255] = $x;
            $log[$x] = $i;
            $x = ($x << 1);
            if ($x >= 256) {
                $x ^= 0x11D;
            }
        }

        // Generator polynomial for ecCount
        $poly = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $root = $exp[$i];
            $next = [1];
            for ($j = 1; $j <= count($poly); $j++) {
                $a = ($j < count($poly)) ? $poly[$j] : 0;
                $b = ($poly[$j - 1] === 0) ? 0 : $exp[($log[$poly[$j - 1]] + $log[$root]) % 255];
                $next[] = $a ^ $b;
            }
            $poly = $next;
        }

        // Polynomial division
        $remainder = array_fill(0, $ecCount, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            if ($factor !== 0) {
                $logFactor = $log[$factor];
                for ($j = 0; $j < $ecCount; $j++) {
                    if ($poly[$j + 1] !== 0) {
                        $remainder[$j] ^= $exp[($log[$poly[$j + 1]] + $logFactor) % 255];
                    }
                }
            }
        }

        return $remainder;
    }
}
