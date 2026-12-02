<?php

namespace App\Services;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * M2-19: scannable code image for voucher / gift card codes.
 *
 * The repo only ships a 2D (QR) library — endroid/qr-code — and no 1D
 * barcode package, so the "barcode" is a QR code that encodes the raw code
 * string (the same thing a cashier would type). Images are rendered on
 * demand and never stored, so bulk-generated codes cost nothing until viewed.
 */
class CodeBarcodeService
{
    /** PNG with the human-readable code printed underneath (for downloads/printing). */
    public function png(string $code, int $size = 300): string
    {
        return (new PngWriter)
            ->write($this->qrCode($code, $size), null, new Label(text: $code))
            ->getString();
    }

    /** Compact SVG data URI, suitable for embedding in an API payload or <img src>. */
    public function svgDataUri(string $code, int $size = 200): string
    {
        return (new SvgWriter)->write($this->qrCode($code, $size))->getDataUri();
    }

    private function qrCode(string $code, int $size): QrCode
    {
        return new QrCode(
            data: $code,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 10,
        );
    }
}
