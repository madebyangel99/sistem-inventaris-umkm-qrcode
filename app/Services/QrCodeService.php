<?php

namespace App\Services;

use App\Models\Barang;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Isi QR adalah URL absolut ke halaman detail barang yang dilindungi auth/role.
     * ID barang bersifat unik dan stabil meskipun nama/kode barang diperbarui.
     */
    public function payloadFor(Barang $barang): string
    {
        return route('barang.show', ['barang' => $barang->id]);
    }

    /**
     * Hasilkan QR Code SVG asli (standar ISO/IEC 18004) tanpa layanan online.
     */
    public function svgFor(Barang $barang, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(max(120, $size), 2),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($this->payloadFor($barang));
    }
}
