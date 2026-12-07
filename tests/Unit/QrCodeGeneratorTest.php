<?php

namespace Tests\Unit;

use App\Support\QrCodeGenerator;
use PHPUnit\Framework\TestCase;

class QrCodeGeneratorTest extends TestCase
{
    public function test_can_generate_svg_markup_and_data_uri(): void
    {
        $svg = QrCodeGenerator::svg('https://smartvillage.id/verifikasi/ABC123XYZ');
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        $uri = QrCodeGenerator::svgDataUri('https://smartvillage.id/verifikasi/ABC123XYZ');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);

        $pngUri = QrCodeGenerator::pngDataUri('https://smartvillage.id/verifikasi/ABC123XYZ');
        $this->assertStringStartsWith('data:image/png;base64,', $pngUri);
    }

    public function test_multi_block_qr_code_produces_valid_reed_solomon_syndromes(): void
    {
        $url = 'http://127.0.0.1:8000/layanan/verifikasi/c8a2b53f-7e92-4c91-91ea-02a24fa688bf';
        $matrix = QrCodeGenerator::matrix($url);
        $size = count($matrix);

        $this->assertSame(37, $size); // Version 5 is 37x37

        // Precompute GF(256) tables
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $exp[$i + 255] = $x;
            $log[$x] = $i;
            $x = ($x << 1);
            if ($x >= 256) $x ^= 0x11D;
        }

        // Identify reserved modules
        $reserved = array_fill(0, $size, array_fill(0, $size, false));
        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$fx, $fy]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $nx = $fx + $dx;
                    $ny = $fy + $dy;
                    if ($nx >= 0 && $nx < $size && $ny >= 0 && $ny < $size) {
                        $reserved[$ny][$nx] = true;
                    }
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $reserved[6][$i] = true;
            $reserved[$i][6] = true;
        }
        foreach ([6, 30] as $ay) {
            foreach ([6, 30] as $ax) {
                if ($reserved[$ay][$ax]) continue;
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $reserved[$ay + $dy][$ax + $dx] = true;
                    }
                }
            }
        }
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
        $reserved[$size - 8][8] = true;

        // Extract unmasked bits
        $bits = '';
        $direction = -1;
        $col = $size - 1;
        while ($col > 0) {
            if ($col === 6) $col--;
            for ($rowStep = 0; $rowStep < $size; $rowStep++) {
                $row = ($direction === -1) ? ($size - 1 - $rowStep) : $rowStep;
                for ($c = 0; $c < 2; $c++) {
                    $currCol = $col - $c;
                    if (!$reserved[$row][$currCol]) {
                        $val = $matrix[$row][$currCol];
                        $mask = (($row + $currCol) % 2 === 0);
                        $bits .= ($val ^ $mask) ? '1' : '0';
                    }
                }
            }
            $direction = -$direction;
            $col -= 2;
        }

        $codewords = [];
        for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
            $codewords[] = bindec(substr($bits, $i, 8));
        }

        $numBlocks = 2;
        $dataPerBlock = 43;
        $ecPerBlock = 24;

        $deinterleavedData = array_fill(0, $numBlocks, []);
        $idx = 0;
        for ($i = 0; $i < $dataPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $deinterleavedData[$b][] = $codewords[$idx++];
            }
        }

        $deinterleavedEc = array_fill(0, $numBlocks, []);
        for ($i = 0; $i < $ecPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $deinterleavedEc[$b][] = $codewords[$idx++];
            }
        }

        for ($b = 0; $b < $numBlocks; $b++) {
            $block = array_merge($deinterleavedData[$b], $deinterleavedEc[$b]);
            for ($i = 0; $i < $ecPerBlock; $i++) {
                $sum = 0;
                foreach ($block as $byte) {
                    $sum = ($sum === 0) ? $byte : $byte ^ $exp[($log[$sum] + $i) % 255];
                }
                $this->assertSame(0, $sum, "Syndrome $i of block $b must be 0");
            }
        }

        // Verify decoded string
        $allDataBytes = array_merge($deinterleavedData[0], $deinterleavedData[1]);
        $dataBitsStream = '';
        foreach ($allDataBytes as $byte) {
            $dataBitsStream .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $mode = substr($dataBitsStream, 0, 4);
        $this->assertSame('0100', $mode); // Byte mode

        $charCount = bindec(substr($dataBitsStream, 4, 8));
        $this->assertSame(strlen($url), $charCount);

        $decodedText = '';
        for ($i = 0; $i < $charCount; $i++) {
            $decodedText .= chr(bindec(substr($dataBitsStream, 12 + ($i * 8), 8)));
        }

        $this->assertSame($url, $decodedText);
    }
}
