<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BarangQrController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService
    ) {
    }

    /**
     * Endpoint QR SVG asli untuk pratinjau dan unduhan label barang (khusus Admin).
     */
    public function svg(Request $request, Barang $barang): Response
    {
        $svg = $this->qrCodeService->svgFor($barang, 300);
        $filename = 'QR-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', $barang->kode) . '.svg';

        $disposition = $request->boolean('download')
            ? 'attachment; filename="' . $filename . '"'
            : 'inline; filename="' . $filename . '"';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Halaman cetak label QR mandiri: hanya label yang tercetak, bukan seluruh UI.
     */
    public function label(Barang $barang): View
    {
        $barang->load('category');

        return view('admin.qr-label', [
            'barang' => $barang,
            'qrSvg' => $this->qrCodeService->svgFor($barang, 320),
            'payload' => $this->qrCodeService->payloadFor($barang),
        ]);
    }
}
