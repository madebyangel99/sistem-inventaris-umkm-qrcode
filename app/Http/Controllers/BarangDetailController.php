<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\View\View;

class BarangDetailController extends Controller
{
    /**
     * Halaman detail barang yang dituju oleh hasil pemindaian QR Code.
     * Dapat diakses Admin maupun Staf yang sudah terautentikasi.
     */
    public function show(Barang $barang): View
    {
        $barang->load('category');

        return view('barang.show', [
            'barang' => $barang,
        ]);
    }
}
