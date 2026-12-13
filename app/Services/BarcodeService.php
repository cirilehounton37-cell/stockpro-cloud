<?php

namespace App\Services;

use App\Models\Product;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Picqer\Barcode\BarcodeGeneratorSVG;

class BarcodeService
{
    public const FORMATS = [
        'AUTO'    => 'Détection automatique',
        'EAN13'   => 'EAN-13',
        'EAN8'    => 'EAN-8',
        'UPCA'    => 'UPC-A',
        'UPCE'    => 'UPC-E',
        'CODE128' => 'Code 128',
        'CODE39'  => 'Code 39',
        'QR'      => 'QR Code',
    ];

    /**
     * Vérifie la validité et détecte le format d'un code-barres tout en conservant les zéros initiaux.
     *
     * @return array{valid: bool, type: string, message: ?string}
     */
    public function validateAndDetect(string $rawCode, ?string $declaredType = null): array
    {
        $code = trim($rawCode);
        if ($code === '') {
            return ['valid' => false, 'type' => 'CODE128', 'message' => 'Code-barres vide.'];
        }

        $type = strtoupper(trim((string) ($declaredType ?: 'AUTO')));

        if ($type === 'AUTO') {
            if (preg_match('/^\d{13}$/', $code) && $this->hasValidEanChecksum($code)) {
                $type = 'EAN13';
            } elseif (preg_match('/^\d{8}$/', $code) && $this->hasValidEanChecksum($code)) {
                $type = 'EAN8';
            } elseif (preg_match('/^\d{12}$/', $code) && $this->hasValidEanChecksum($code)) {
                $type = 'UPCA';
            } else {
                $type = 'CODE128';
            }
        }

        return match ($type) {
            'EAN13' => preg_match('/^\d{13}$/', $code) && $this->hasValidEanChecksum($code)
                ? ['valid' => true, 'type' => 'EAN13', 'message' => null]
                : ['valid' => false, 'type' => 'EAN13', 'message' => 'Un code EAN-13 doit contenir exactement 13 chiffres et une clé de contrôle valide.'],

            'EAN8' => preg_match('/^\d{8}$/', $code) && $this->hasValidEanChecksum($code)
                ? ['valid' => true, 'type' => 'EAN8', 'message' => null]
                : ['valid' => false, 'type' => 'EAN8', 'message' => 'Un code EAN-8 doit contenir exactement 8 chiffres et une clé de contrôle valide.'],

            'UPCA' => preg_match('/^\d{12}$/', $code) && $this->hasValidEanChecksum($code)
                ? ['valid' => true, 'type' => 'UPCA', 'message' => null]
                : ['valid' => false, 'type' => 'UPCA', 'message' => 'Un code UPC-A doit contenir exactement 12 chiffres et une clé de contrôle valide.'],

            'UPCE' => preg_match('/^[01]\d{7}$|^\d{6}$/', $code)
                ? ['valid' => true, 'type' => 'UPCE', 'message' => null]
                : ['valid' => false, 'type' => 'UPCE', 'message' => 'Un code UPC-E doit contenir 6 chiffres ou 8 chiffres commençant par 0 ou 1.'],

            'CODE39' => preg_match('/^[0-9A-Z\-\.\ \$\/\+\%]+$/', $code)
                ? ['valid' => true, 'type' => 'CODE39', 'message' => null]
                : ['valid' => false, 'type' => 'CODE39', 'message' => 'Code 39 accepte uniquement majuscules (A-Z), chiffres (0-9) et - . $ / + % espace.'],

            'QR' => mb_strlen($code) <= 255
                ? ['valid' => true, 'type' => 'QR', 'message' => null]
                : ['valid' => false, 'type' => 'QR', 'message' => 'Contenu QR trop long (255 caractères max).'],

            default => preg_match('/^[\x20-\x7E]{1,80}$/', $code)
                ? ['valid' => true, 'type' => 'CODE128', 'message' => null]
                : ['valid' => false, 'type' => 'CODE128', 'message' => 'Code 128 accepte uniquement les caractères ASCII standards (80 max).'],
        };
    }

    /**
     * Génère un code-barres EAN-13 interne (plage 200-299) unique pour l'entreprise active.
     */
    public function generateInternalEan13(int $companyId): string
    {
        $companyPart = str_pad((string) ($companyId % 10000), 4, '0', STR_PAD_LEFT);
        $attempts = 0;

        do {
            $attempts++;
            $seq = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $body12 = '200' . $companyPart . $seq;
            $code = $body12 . $this->computeEanCheckDigit($body12);
        } while ($attempts < 25 && Product::withTrashed()->where('barcode', $code)->exists());

        return $code;
    }

    /**
     * Retourne un SVG base64 data URI net pour l'affichage navigateur et l'impression PDF.
     */
    public function renderSvgDataUri(string $code, ?string $type = null, int $widthFactor = 2, int $height = 48): string
    {
        $resolved = strtoupper((string) ($type ?: 'CODE128'));

        if ($resolved === 'QR') {
            $options = new QROptions([
                'outputInterface' => QRMarkupSVG::class,
                'outputBase64'    => true,
                'addQuietzone'    => true,
                'drawLightModules'=> false,
            ]);

            return (new QRCode($options))->render($code);
        }

        $generator = new BarcodeGeneratorSVG();

        $picqerType = match ($resolved) {
            'EAN13'  => $generator::TYPE_EAN_13,
            'EAN8'   => $generator::TYPE_EAN_8,
            'UPCA'   => $generator::TYPE_UPC_A,
            'UPCE'   => $generator::TYPE_UPC_E,
            'CODE39' => $generator::TYPE_CODE_39,
            default  => $generator::TYPE_CODE_128,
        };

        try {
            $svg = $generator->getBarcode($code, $picqerType, $widthFactor, $height, '#101d35');
        } catch (\Throwable) {
            $svg = $generator->getBarcode($code, $generator::TYPE_CODE_128, $widthFactor, $height, '#101d35');
        }

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function hasValidEanChecksum(string $digits): bool
    {
        $len = strlen($digits);
        if ($len < 2 || !ctype_digit($digits)) {
            return false;
        }
        $body = substr($digits, 0, -1);
        $expected = $this->computeEanCheckDigit($body);

        return (int) substr($digits, -1) === $expected;
    }

    public function computeEanCheckDigit(string $bodyDigits): int
    {
        $sum = 0;
        $reversed = strrev($bodyDigits);
        $len = strlen($reversed);

        for ($i = 0; $i < $len; $i++) {
            $digit = (int) $reversed[$i];
            $sum += ($i % 2 === 0) ? $digit * 3 : $digit;
        }

        return (10 - ($sum % 10)) % 10;
    }
}
