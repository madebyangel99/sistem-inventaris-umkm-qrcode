@extends('layouts.app')

@section('title', 'Catat Stok')
@section('page_title', 'Catat Stok Masuk / Keluar')
@section('page_subtitle', 'Pindai QR barang atau cari nama barang secara manual.')

@section('content')
<div class="grid grid-cols-1 gap-4" style="max-width:980px;margin:0 auto;">
    {{-- Switch Tab Mode Transaksi --}}
    <div class="card">
        <div class="card-body" style="padding:0.85rem;">
            <div class="mode-tabs" role="tablist" aria-label="Pilih Mode Transaksi">
                <button type="button" id="tab-keluar" class="mode-tab active-keluar" onclick="setMode('keluar')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Barang Keluar (-)</span>
                </button>
                <button type="button" id="tab-masuk" class="mode-tab" onclick="setMode('masuk')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Barang Masuk (+)</span>
                </button>
            </div>
        </div>
    </div>

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <div>
                <strong>Transaksi tidak dapat disimpan:</strong> {{ $errors->first() }}
            </div>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4">
        {{-- Kolom Kiri: Pilih Barang (Scan QR + Manual Autocomplete) --}}
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">1. Pilih Barang</h2>
                <button type="button" id="btn-toggle-camera" class="btn btn-accent btn-sm" onclick="toggleQrCamera()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span id="camera-btn-label">Buka Kamera QR</span>
                </button>
            </div>
            <div class="card-body">
                {{-- Area Kamera html5-qrcode --}}
                <div id="qr-reader-wrap" class="hidden mb-4" style="border:2px dashed #059669;border-radius:var(--radius-md);padding:0.75rem;background:#ECFDF5;">
                    <div id="qr-reader" style="width:100%;border-radius:8px;overflow:hidden;background:#0F172A;min-height:210px;display:flex;align-items:center;justify-content:center;color:#CBD5E1;font-size:0.82rem;">
                        Menyiapkan kamera...
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-2 flex-wrap">
                        <span class="text-xs text-muted">Arahkan kamera ke label QR barang.</span>
                        <div class="flex gap-1" id="simulate-scan-buttons"></div>
                    </div>
                </div>

                {{-- Pencarian Manual (Autocomplete) --}}
                <div class="form-group" style="margin-bottom:0.5rem;">
                    <label for="manual-search" class="form-label">Cari Barang</label>
                    <div style="position:relative;">
                        <input
                            id="manual-search"
                            type="text"
                            class="form-control"
                            placeholder="Ketik kode (BRG-001) atau nama barang..."
                            autocomplete="off"
                            oninput="filterManualItems(this.value)"
                            onfocus="filterManualItems(this.value)"
                        >
                        <div id="autocomplete-list" class="hidden" style="position:absolute;left:0;right:0;top:calc(100% + 4px);background:#FFFFFF;border:1px solid var(--border-subtle);border-radius:var(--radius-sm);box-shadow:var(--shadow-lg);z-index:30;max-height:220px;overflow-y:auto;"></div>
                    </div>
                </div>

                <div class="mt-3">
                    <p class="text-xs text-muted mb-2">Atau pilih cepat barang:</p>
                    <div class="flex flex-wrap gap-2" id="quick-pick-chips"></div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Detail Barang & Form Jumlah --}}
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">2. Detail Transaksi</h2>
                <span id="mode-indicator-badge" class="badge badge-habis">Mode: Barang Keluar (-)</span>
            </div>
            <div class="card-body">
                {{-- Detail Barang Terpilih --}}
                <div id="empty-selected-state" style="padding:1.5rem;border:1px dashed var(--border-subtle);border-radius:var(--radius-sm);text-align:center;color:var(--text-muted);margin-bottom:1rem;">
                    Belum ada barang dipilih. Pindai QR atau cari barang di sebelah kiri.
                </div>

                <div id="selected-item-box" class="hidden mb-4" style="padding:1rem;border-radius:var(--radius-sm);background:#F8FAFC;border:1px solid var(--border-subtle);">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-mono text-xs text-muted" id="sel-kode">-</div>
                            <div style="font-size:1.05rem;font-weight:700;color:var(--primary);" id="sel-nama">-</div>
                            <div class="text-xs text-muted mt-1" id="sel-kategori">-</div>
                        </div>
                        <span id="sel-status-badge" class="badge badge-aman">Aman</span>
                    </div>
                    <div class="flex items-center justify-between mt-3" style="padding-top:0.65rem;border-top:1px solid var(--border-subtle);">
                        <span class="text-sm text-muted">Sisa Stok Saat Ini</span>
                        <span style="font-size:1.15rem;font-weight:800;color:var(--primary);" class="num">
                            <span id="sel-stok">0</span> <span id="sel-satuan" class="text-sm font-semibold text-muted">pcs</span>
                        </span>
                    </div>
                </div>

                <form id="catat-stok-form" action="/catat-stok" method="POST" onsubmit="submitTransaction(event)">
                    @csrf
                    <input type="hidden" id="input-mode" name="jenis" value="{{ old('jenis', request('mode') === 'masuk' ? 'masuk' : 'keluar') }}">
                    <input type="hidden" id="input-barang-id" name="barang_id" value="{{ old('barang_id', '') }}">

                    <div class="form-group">
                        <label for="input-jumlah" class="form-label">Jumlah</label>
                        <div class="flex items-center gap-2">
                            <button type="button" class="btn btn-outline" style="width:44px;font-size:1.1rem;" onclick="adjustQty(-1)" aria-label="Kurangi jumlah">-</button>
                            <input
                                id="input-jumlah"
                                name="jumlah"
                                type="number"
                                min="1"
                                step="1"
                                value="{{ old('jumlah', 1) }}"
                                class="form-control num @error('jumlah') is-invalid @enderror"
                                style="text-align:center;font-weight:700;font-size:1.05rem;"
                                oninput="validateFormState()"
                            >
                            <button type="button" class="btn btn-outline" style="width:44px;font-size:1.1rem;" onclick="adjustQty(1)" aria-label="Tambah jumlah">+</button>
                        </div>
                        <div id="qty-error-box" class="alert alert-danger mt-2 hidden" role="alert">
                            <span id="qty-error-text"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="input-catatan" class="form-label">Catatan (Opsional)</label>
                        <input
                            id="input-catatan"
                            name="catatan"
                            type="text"
                            value="{{ old('catatan', '') }}"
                            class="form-control"
                            placeholder="Contoh: Penjualan, pemakaian, atau barang rusak."
                        >
                    </div>

                    <button type="submit" id="btn-submit-stok" class="btn btn-accent btn-lg w-full" disabled>
                        Simpan Transaksi Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
<script>
(function () {
    const items = @json($itemsPayload ?? []);
    const initialBarangId = @json(old('barang_id'));
    const initialSelectedCode = @json(request('selected'));
    const initialMode = @json(old('jenis', request('mode') === 'masuk' ? 'masuk' : 'keluar'));

    let mode = initialMode === 'masuk' ? 'masuk' : 'keluar';
    let selectedItem = null;
    let qrScanner = null;
    let cameraActive = false;

    const tabKeluar = document.getElementById('tab-keluar');
    const tabMasuk = document.getElementById('tab-masuk');
    const modeInput = document.getElementById('input-mode');
    const modeBadge = document.getElementById('mode-indicator-badge');
    const submitBtn = document.getElementById('btn-submit-stok');
    const qtyInput = document.getElementById('input-jumlah');
    const qtyErrorBox = document.getElementById('qty-error-box');
    const qtyErrorText = document.getElementById('qty-error-text');

    function getStatusInfo(item) {
        if (item.stok <= 0) return { cls: 'badge-habis', label: 'Habis' };
        if (item.stok <= item.min) return { cls: 'badge-menipis', label: 'Menipis' };
        return { cls: 'badge-aman', label: 'Aman' };
    }

    function renderQuickChips() {
        const wrap = document.getElementById('quick-pick-chips');
        wrap.innerHTML = items.slice(0, 5).map(it => `
            <button type="button" class="btn btn-outline btn-sm" onclick="selectItemByCode('${InventoryUI.escapeHtml(it.kode)}')">
                ${InventoryUI.escapeHtml(it.kode)} · ${InventoryUI.escapeHtml(it.nama.split(' ').slice(0, 2).join(' '))} (${it.stok})
            </button>
        `).join('');

        const simWrap = document.getElementById('simulate-scan-buttons');
        if (simWrap) {
            simWrap.innerHTML = items.slice(0, 2).map(it => `
                <button type="button" class="btn btn-outline btn-sm" onclick="simulateScan('${InventoryUI.escapeHtml(it.kode)}')">Simulasi Scan ${InventoryUI.escapeHtml(it.kode)}</button>
            `).join('');
        }
    }

    window.setMode = function (nextMode) {
        mode = nextMode;
        modeInput.value = mode;
        tabKeluar.className = 'mode-tab' + (mode === 'keluar' ? ' active-keluar' : '');
        tabMasuk.className = 'mode-tab' + (mode === 'masuk' ? ' active-masuk' : '');

        if (mode === 'keluar') {
            modeBadge.className = 'badge badge-habis';
            modeBadge.textContent = 'Mode: Barang Keluar (-)';
            submitBtn.className = 'btn btn-accent btn-lg w-full';
            submitBtn.textContent = 'Simpan Transaksi Keluar';
        } else {
            modeBadge.className = 'badge badge-aman';
            modeBadge.textContent = 'Mode: Barang Masuk (+)';
            submitBtn.className = 'btn btn-primary btn-lg w-full';
            submitBtn.textContent = 'Simpan Transaksi Masuk';
        }
        validateFormState();
    };

    window.filterManualItems = function (query) {
        const list = document.getElementById('autocomplete-list');
        const q = (query || '').trim().toLowerCase();
        const matches = items.filter(it =>
            it.kode.toLowerCase().includes(q) || it.nama.toLowerCase().includes(q)
        );

        if (!matches.length) {
            list.innerHTML = '<div style="padding:0.75rem;color:var(--text-muted);font-size:0.82rem;">Barang tidak ditemukan.</div>';
        } else {
            list.innerHTML = matches.map(it => {
                const st = getStatusInfo(it);
                return `
                    <button type="button" onclick="selectItemByCode('${InventoryUI.escapeHtml(it.kode)}')" style="width:100%;text-align:left;padding:0.65rem 0.85rem;border:none;background:#FFFFFF;border-bottom:1px solid #F1F5F9;cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div class="font-semibold" style="color:var(--primary);">${InventoryUI.escapeHtml(it.nama)}</div>
                            <div class="text-xs text-muted font-mono">${InventoryUI.escapeHtml(it.kode)} · ${InventoryUI.escapeHtml(it.kategori)}</div>
                        </div>
                        <span class="badge ${st.cls}">${it.stok} ${InventoryUI.escapeHtml(it.satuan)}</span>
                    </button>
                `;
            }).join('');
        }
        list.classList.remove('hidden');
    };

    function findItemByScannedPayload(rawPayload) {
        const raw = String(rawPayload || '').trim();
        if (!raw) return null;

        const byCode = items.find(it => it.kode.toUpperCase() === raw.toUpperCase());
        if (byCode) return byCode;

        try {
            const url = new URL(raw, window.location.origin);
            const pathMatch = url.pathname.match(/^\/barang\/(\d+)\/?$/i);
            if (pathMatch) {
                const byId = items.find(it => Number(it.id) === Number(pathMatch[1]));
                if (byId) return byId;
            }
            const kodeParam = url.searchParams.get('kode');
            if (kodeParam) {
                return items.find(it => it.kode.toUpperCase() === kodeParam.trim().toUpperCase()) || null;
            }
        } catch (_) {
            // Bukan URL; perlakukan sebagai kode biasa.
        }

        return null;
    }

    window.selectScannedPayload = function (rawPayload) {
        const found = findItemByScannedPayload(rawPayload);
        if (!found) {
            document.getElementById('autocomplete-list').classList.add('hidden');
            InventoryUI.showToast('QR Code atau kode barang tidak dikenali: ' + String(rawPayload || '').trim(), 'danger');
            return false;
        }
        window.selectItemByCode(found.kode);
        return true;
    };

    window.selectItemByCode = function (kode) {
        const found = items.find(it => it.kode.toUpperCase() === String(kode || '').trim().toUpperCase());
        document.getElementById('autocomplete-list').classList.add('hidden');
        if (!found) {
            InventoryUI.showToast('Kode QR tidak dikenali: ' + kode, 'danger');
            return;
        }
        selectedItem = found;
        document.getElementById('manual-search').value = `${found.kode} - ${found.nama}`;
        document.getElementById('input-barang-id').value = found.id;
        document.getElementById('empty-selected-state').classList.add('hidden');
        document.getElementById('selected-item-box').classList.remove('hidden');
        renderSelectedItem();
        validateFormState();
    };

    function renderSelectedItem() {
        if (!selectedItem) return;
        const st = getStatusInfo(selectedItem);
        document.getElementById('sel-kode').textContent = selectedItem.kode;
        document.getElementById('sel-nama').textContent = selectedItem.nama;
        document.getElementById('sel-kategori').textContent = selectedItem.kategori;
        document.getElementById('sel-stok').textContent = selectedItem.stok;
        document.getElementById('sel-satuan').textContent = selectedItem.satuan;
        const badge = document.getElementById('sel-status-badge');
        badge.className = 'badge ' + st.cls;
        badge.textContent = st.label;
    }

    window.adjustQty = function (delta) {
        const current = parseInt(qtyInput.value || '0', 10);
        const next = Math.max(1, (isNaN(current) ? 0 : current) + delta);
        qtyInput.value = next;
        validateFormState();
    };

    window.validateFormState = function () {
        const qty = parseInt(qtyInput.value, 10);
        let errorMsg = '';

        if (!selectedItem) {
            submitBtn.disabled = true;
            qtyErrorBox.classList.add('hidden');
            return false;
        }

        if (isNaN(qty) || qty <= 0) {
            errorMsg = 'Jumlah harus lebih besar dari 0 (minimal 1).';
        } else if (mode === 'keluar' && qty > selectedItem.stok) {
            errorMsg = `Stok tidak mencukupi (tersedia: ${selectedItem.stok} ${selectedItem.satuan}).`;
        }

        if (errorMsg) {
            qtyErrorText.textContent = errorMsg;
            qtyErrorBox.classList.remove('hidden');
            submitBtn.disabled = true;
            return false;
        }

        qtyErrorBox.classList.add('hidden');
        submitBtn.disabled = false;
        return true;
    };

    window.simulateScan = function (kode) {
        InventoryUI.playBeep();
        if (window.selectScannedPayload(kode)) {
            InventoryUI.showToast('QR Code terbaca: ' + kode, 'success');
        }
    };

    window.toggleQrCamera = async function () {
        const wrap = document.getElementById('qr-reader-wrap');
        const label = document.getElementById('camera-btn-label');

        if (cameraActive) {
            cameraActive = false;
            wrap.classList.add('hidden');
            label.textContent = 'Buka Kamera QR';
            if (qrScanner) {
                try { await qrScanner.stop(); } catch (_) {}
            }
            return;
        }

        cameraActive = true;
        wrap.classList.remove('hidden');
        label.textContent = 'Tutup Kamera';

        if (typeof Html5Qrcode !== 'undefined') {
            try {
                qrScanner = new Html5Qrcode('qr-reader');
                await qrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        InventoryUI.playBeep();
                        if (window.selectScannedPayload(decodedText)) {
                            InventoryUI.showToast('QR terpindai: ' + decodedText, 'success');
                        }
                    }
                );
            } catch (err) {
                document.getElementById('qr-reader').innerHTML =
                    '<div style="padding:1rem;text-align:center;">Kamera tidak tersedia di perangkat ini.<br><span style="color:#94A3B8;">Gunakan tombol Simulasi Scan atau Input Manual di bawah.</span></div>';
            }
        } else {
            document.getElementById('qr-reader').innerHTML =
                '<div style="padding:1rem;text-align:center;">Mode Preview Kamera QR.<br><span style="color:#94A3B8;">Klik tombol Simulasi Scan di bawah untuk uji pindai.</span></div>';
        }
    };

    window.submitTransaction = function (e) {
        if (!validateFormState()) {
            e.preventDefault();
            return;
        }
        if (window.__PREVIEW_MODE__) {
            e.preventDefault();
            const qty = parseInt(qtyInput.value, 10);
            selectedItem.stok = mode === 'keluar' ? selectedItem.stok - qty : selectedItem.stok + qty;
            renderSelectedItem();
            renderQuickChips();
            validateFormState();
            InventoryUI.showToast(
                `Berhasil mencatat ${mode === 'keluar' ? 'barang keluar' : 'barang masuk'}: ${qty} ${selectedItem.satuan} ${selectedItem.nama}.`,
                'success'
            );
            document.getElementById('input-catatan').value = '';
            qtyInput.value = 1;
            validateFormState();
        }
    };

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#manual-search') && !e.target.closest('#autocomplete-list')) {
            document.getElementById('autocomplete-list').classList.add('hidden');
        }
    });

    renderQuickChips();
    setMode(mode);

    if (initialBarangId) {
        const byId = items.find(it => String(it.id) === String(initialBarangId));
        if (byId) selectItemByCode(byId.kode);
    } else if (initialSelectedCode) {
        const byCode = items.find(it => it.kode.toUpperCase() === String(initialSelectedCode).toUpperCase());
        if (byCode) selectItemByCode(byCode.kode);
    }
})();
</script>
@endpush
