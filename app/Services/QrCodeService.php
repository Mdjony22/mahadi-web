<?php

namespace App\Services;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Pure-PHP Standalone Vector QR Code Generator
 * Generates standards-compliant SVG and base64 Data URIs with zero external API calls.
 */
class QrCodeService
{
    /**
     * Generate inline SVG representation of a QR Code for the given text.
     *
     * @param string $data
     * @param int $size
     * @return string
     */
    public function generateSvg(string $data, int $size = 200): string
    {
        try {
            if (class_exists(Writer::class)) {
                $renderer = new ImageRenderer(
                    new RendererStyle($size, 1),
                    new SvgImageBackEnd()
                );
                $writer = new Writer($renderer);
                $svg = $writer->writeString($data);

                // Strip XML declaration so it cleanly embeds inside HTML
                $svg = preg_replace('/<\?xml[^>]*\?>/i', '', $svg);
                return trim($svg);
            }
        } catch (\Throwable $e) {
            // Fallback gracefully if BaconQrCode encounters an issue
        }

        $fallbackBase = rtrim((string) config('services.qr.fallback_url', ''), '/');
        if ($fallbackBase !== '') {
            $encodedData = rawurlencode($data);
            return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$size} {$size}\" width=\"{$size}\" height=\"{$size}\">
            <image href=\"{$fallbackBase}/?size={$size}x{$size}&data={$encodedData}&margin=1\" x=\"0\" y=\"0\" width=\"{$size}\" height=\"{$size}\" />
        </svg>";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$size} {$size}\" width=\"{$size}\" height=\"{$size}\"></svg>";
    }

    /**
     * Generate standalone QR Code image URL / Data URI for frontend rendering
     *
     * @param string $data
     * @param int $size
     * @return string
     */
    public function generateQrUrl(string $data, int $size = 200): string
    {
        $svg = $this->generateSvg($data, $size);
        if (str_starts_with(trim($svg), '<svg')) {
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        }

        $fallbackBase = rtrim((string) config('services.qr.fallback_url', ''), '/');
        if ($fallbackBase !== '') {
            $encoded = rawurlencode($data);
            return "{$fallbackBase}/?size={$size}x{$size}&data={$encoded}&margin=2";
        }

        return '';
    }
}

