<?php

namespace App\Support;

use RuntimeException;

class QrCodeSvg
{
    /**
     * Version 1..10 (ECC Level L) specification table:
     * [totalCodewords, ecCodewordsPerBlock, group1Blocks, group1Data, group2Blocks, group2Data, alignmentCenters]
     *
     * @var array<int, array{0:int, 1:int, 2:int, 3:int, 4:int, 5:int, 6:array<int, int>}>
     */
    private const array VERSIONS = [
        1 => [26, 7, 1, 19, 0, 0, []],
        2 => [44, 10, 1, 34, 0, 0, [6, 18]],
        3 => [70, 15, 1, 55, 0, 0, [6, 22]],
        4 => [100, 20, 1, 80, 0, 0, [6, 26]],
        5 => [134, 26, 1, 108, 0, 0, [6, 30]],
        6 => [172, 18, 2, 68, 0, 0, [6, 34]],
        7 => [196, 20, 2, 78, 0, 0, [6, 22, 38]],
        8 => [242, 24, 2, 97, 0, 0, [6, 24, 42]],
        9 => [292, 30, 2, 116, 0, 0, [6, 26, 46]],
        10 => [346, 18, 2, 68, 2, 69, [6, 28, 50]],
    ];

    /**
     * ECC Level L format info strings (masks 0..7) pre-masked with 0x5412.
     *
     * @var array<int, int>
     */
    private const array FORMAT_INFO_L = [
        0x77C4, 0x72F3, 0x7DAA, 0x789D,
        0x662F, 0x6318, 0x6C41, 0x6976,
    ];

    private const array VERSION_INFO = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    public static function render(string $payload, int $size = 132): string
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $version = self::selectVersion(count($bytes));
        $spec = self::VERSIONS[$version];
        $totalDataBytes = ($spec[2] * $spec[3]) + ($spec[4] * $spec[5]);

        $bits = self::encodeByteStream($bytes, $totalDataBytes);
        $codewords = self::interleaveWithEcc($bits, $spec);

        $dim = $version * 4 + 17;
        $modules = array_fill(0, $dim, array_fill(0, $dim, false));
        $isFunction = array_fill(0, $dim, array_fill(0, $dim, false));

        self::drawFunctionPatterns($modules, $isFunction, $dim, $version, $spec[6]);
        self::drawCodewords($modules, $isFunction, $dim, $codewords);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestModules = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($modules, $isFunction, $dim, $mask);
            self::drawFormatBits($candidate, $dim, $mask);
            if ($version >= 7) {
                self::drawVersionBits($candidate, $dim, $version);
            }
            $penalty = self::calculatePenalty($candidate, $dim);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestModules = $candidate;
            }
        }

        $quiet = 2;
        $viewBox = $dim + ($quiet * 2);
        $paths = [];
        for ($y = 0; $y < $dim; $y++) {
            for ($x = 0; $x < $dim; $x++) {
                if ($bestModules[$y][$x]) {
                    $px = $x + $quiet;
                    $py = $y + $quiet;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$viewBox.' '.$viewBox.'" width="'.$size.'" height="'.$size.'" role="img" aria-label="Receipt verification QR code">'
            .'<rect width="100%" height="100%" fill="#ffffff"/>'
            .'<path d="'.implode('', $paths).'" fill="#0f172a"/>'
            .'</svg>';
    }

    private static function selectVersion(int $byteLength): int
    {
        foreach (self::VERSIONS as $version => $spec) {
            $capacity = ($spec[2] * $spec[3]) + ($spec[4] * $spec[5]);
            // 4-bit mode + 8-bit length (versions 1..9) or 16-bit length (version 10+)
            $headerBits = $version <= 9 ? 12 : 20;
            $requiredBytes = (int) ceil(($headerBits + ($byteLength * 8)) / 8);
            if ($requiredBytes <= $capacity) {
                return $version;
            }
        }

        throw new RuntimeException('QR payload exceeds supported version capacity.');
    }

    /**
     * @param  array<int, int>  $bytes
     * @return array<int, int>
     */
    private static function encodeByteStream(array $bytes, int $capacityBytes): array
    {
        $bits = [];
        self::appendBits($bits, 0b0100, 4); // Byte mode
        $countBits = count($bytes) > 255 || $capacityBytes > 292 ? 16 : 8;
        self::appendBits($bits, count($bytes), $countBits);

        foreach ($bytes as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        $capacityBits = $capacityBytes * 8;
        $terminator = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminator);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (count($bits) < $capacityBits) {
            self::appendBits($bits, $padBytes[$padIndex % 2], 8);
            $padIndex++;
        }

        $dataBytes = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataBytes[] = $val;
        }

        return $dataBytes;
    }

    /**
     * @param  array<int, int>  $bits
     */
    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /**
     * @param  array<int, int>  $data
     * @param  array{0:int, 1:int, 2:int, 3:int, 4:int, 5:int, 6:array<int, int>}  $spec
     * @return array<int, int>
     */
    private static function interleaveWithEcc(array $data, array $spec): array
    {
        [$total, $ecLen, $g1Count, $g1Data, $g2Count, $g2Data] = $spec;
        $divisor = self::rsDivisor($ecLen);

        $blocks = [];
        $eccBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Count + $g2Count; $i++) {
            $len = $i < $g1Count ? $g1Data : $g2Data;
            $block = array_slice($data, $offset, $len);
            $offset += $len;
            $blocks[] = $block;
            $eccBlocks[] = self::rsRemainder($block, $divisor);
        }

        $result = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($blocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($eccBlocks as $ecc) {
                $result[] = $ecc[$i];
            }
        }

        return $result;
    }

    /**
     * @return array<int, int>
     */
    private static function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMultiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMultiply($root, 0x02);
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $data
     * @param  array<int, int>  $divisor
     * @return array<int, int>
     */
    private static function rsRemainder(array $data, array $divisor): array
    {
        $degree = count($divisor);
        $result = array_fill(0, $degree, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $result[$i] ^= self::gfMultiply($divisor[$i], $factor);
            }
        }

        return $result;
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $isFunction
     * @param  array<int, int>  $alignCenters
     */
    private static function drawFunctionPatterns(array &$modules, array &$isFunction, int $dim, int $version, array $alignCenters): void
    {
        for ($i = 0; $i < $dim; $i++) {
            self::setFunctionModule($modules, $isFunction, 6, $i, $i % 2 === 0);
            self::setFunctionModule($modules, $isFunction, $i, 6, $i % 2 === 0);
        }

        self::drawFinderPattern($modules, $isFunction, $dim, 3, 3);
        self::drawFinderPattern($modules, $isFunction, $dim, $dim - 4, 3);
        self::drawFinderPattern($modules, $isFunction, $dim, 3, $dim - 4);

        $numAlign = count($alignCenters);
        for ($i = 0; $i < $numAlign; $i++) {
            for ($j = 0; $j < $numAlign; $j++) {
                if (! (($i === 0 && $j === 0) || ($i === 0 && $j === $numAlign - 1) || ($i === $numAlign - 1 && $j === 0))) {
                    self::drawAlignmentPattern($modules, $isFunction, $alignCenters[$i], $alignCenters[$j]);
                }
            }
        }

        // Reserve format bits
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                self::setFunctionModule($modules, $isFunction, 8, $i, false);
                self::setFunctionModule($modules, $isFunction, $i, 8, false);
            }
        }
        for ($i = $dim - 8; $i < $dim; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $i, false);
            self::setFunctionModule($modules, $isFunction, $i, 8, false);
        }
        self::setFunctionModule($modules, $isFunction, 8, $dim - 8, true);

        if ($version >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    self::setFunctionModule($modules, $isFunction, $i, $dim - 11 + $j, false);
                    self::setFunctionModule($modules, $isFunction, $dim - 11 + $j, $i, false);
                }
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $isFunction
     */
    private static function drawFinderPattern(array &$modules, array &$isFunction, int $dim, int $x, int $y): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $xx = $x + $dx;
                $yy = $y + $dy;
                if ($xx >= 0 && $xx < $dim && $yy >= 0 && $yy < $dim) {
                    $dist = max(abs($dx), abs($dy));
                    self::setFunctionModule($modules, $isFunction, $xx, $yy, $dist !== 2 && $dist !== 4);
                }
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $isFunction
     */
    private static function drawAlignmentPattern(array &$modules, array &$isFunction, int $x, int $y): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                self::setFunctionModule($modules, $isFunction, $x + $dx, $y + $dy, $dist !== 1);
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $isFunction
     */
    private static function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, bool $isDark): void
    {
        $modules[$y][$x] = $isDark;
        $isFunction[$y][$x] = true;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $isFunction
     * @param  array<int, int>  $codewords
     */
    private static function drawCodewords(array &$modules, array $isFunction, int $dim, array $codewords): void
    {
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;

        for ($right = $dim - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $dim; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? ($dim - 1 - $vert) : $vert;
                    if (! $isFunction[$y][$x] && $bitIndex < $totalBits) {
                        $byte = $codewords[$bitIndex >> 3];
                        $modules[$y][$x] = (($byte >> (7 - ($bitIndex & 7))) & 1) !== 0;
                        $bitIndex++;
                    }
                }
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $isFunction
     * @return array<int, array<int, bool>>
     */
    private static function applyMask(array $modules, array $isFunction, int $dim, int $mask): array
    {
        for ($y = 0; $y < $dim; $y++) {
            for ($x = 0; $x < $dim; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => (($x * $y) % 2 + ($x * $y) % 3) === 0,
                    6 => ((($x * $y) % 2 + ($x * $y) % 3) % 2) === 0,
                    7 => ((($x + $y) % 2 + ($x * $y) % 3) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $modules[$y][$x] = ! $modules[$y][$x];
                }
            }
        }

        return $modules;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     */
    private static function drawFormatBits(array &$modules, int $dim, int $mask): void
    {
        $bits = self::FORMAT_INFO_L[$mask];

        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[7][8] = (($bits >> 6) & 1) !== 0;
        $modules[8][8] = (($bits >> 7) & 1) !== 0;
        $modules[8][7] = (($bits >> 8) & 1) !== 0;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = (($bits >> $i) & 1) !== 0;
        }

        for ($i = 0; $i < 8; $i++) {
            $modules[8][$dim - 1 - $i] = (($bits >> $i) & 1) !== 0;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$dim - 15 + $i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[$dim - 8][8] = true;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     */
    private static function drawVersionBits(array &$modules, int $dim, int $version): void
    {
        $bits = self::VERSION_INFO[$version] ?? 0;
        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) !== 0;
            $a = $dim - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $modules[$b][$a] = $bit;
            $modules[$a][$b] = $bit;
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     */
    private static function calculatePenalty(array $modules, int $dim): int
    {
        $penalty = 0;

        for ($y = 0; $y < $dim; $y++) {
            $runColor = $modules[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $dim; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        for ($x = 0; $x < $dim; $x++) {
            $runColor = $modules[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $dim; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        for ($y = 0; $y < $dim - 1; $y++) {
            for ($x = 0; $x < $dim - 1; $x++) {
                $c = $modules[$y][$x];
                if ($c === $modules[$y][$x + 1] && $c === $modules[$y + 1][$x] && $c === $modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }
}
