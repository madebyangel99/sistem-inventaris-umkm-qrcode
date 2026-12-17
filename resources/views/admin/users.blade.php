@extends('layouts.app')

@section('title', 'Kelola Akun Staf — StokKita UMKM')
@section('page_title', 'Kelola Akun Staf')
@section('page_subtitle', 'Manajemen akun Admin dan Staf Gudang / Kasir tanpa pendaftaran publik')

@section('topbar_actions')
    <button type="button" class="btn btn-accent" onclick="InventoryUI.openModal('modal-add-user')">
        + Tambah Akun Staf
    </button>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Pengguna Sistem</h2>
        <span class="badge badge-neutral">Otorisasi Berbasis Peran</span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Email / Username</th>
                    <th>Peran</th>
                    <th>Status Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="users-tbody"></tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Akun Staf --}}
<x-modal id="modal-add-user" title="Tambah Akun Staf Baru" size="sm">
    <form id="form-add-user" onsubmit="createUser(event)">
        <div class="form-group">
            <label for="usr-name" class="form-label">Nama Lengkap</label>
            <input id="usr-name" type="text" class="form-control" placeholder="Contoh: Andi Wijaya" required>
        </div>
        <div class="form-group">
            <label for="usr-email" class="form-label">Email / Username</label>
            <input id="usr-email" type="email" class="form-control" placeholder="andi@umkm.id" required>
        </div>
        <div class="form-group">
            <label for="usr-role" class="form-label">Peran</label>
            <select id="usr-role" class="form-control">
                <option value="Staf">Staf Gudang / Kasir</option>
                <option value="Admin">Admin / Pemilik</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label for="usr-pass" class="form-label">Kata Sandi Awal</label>
            <input id="usr-pass" type="password" minlength="6" class="form-control" placeholder="Minimal 6 karakter" required>
        </div>
    </form>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-add-user')">Batal</button>
        <button type="submit" form="form-add-user" class="btn btn-accent">Buat Akun</button>
    </x-slot:footer>
</x-modal>

{{-- Modal Reset Password --}}
<x-modal id="modal-reset-pass" title="Reset Kata Sandi" size="sm">
    <form id="form-reset-pass" onsubmit="confirmResetPass(event)">
        <p class="text-sm text-muted" style="margin:0 0 0.85rem;">Atur kata sandi baru untuk <strong id="reset-user-name"></strong>:</p>
        <div class="form-group" style="margin-bottom:0;">
            <label for="new-user-pass" class="form-label">Kata Sandi Baru</label>
            <input id="new-user-pass" type="password" minlength="6" class="form-control" placeholder="Minimal 6 karakter" required>
        </div>
    </form>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-reset-pass')">Batal</button>
        <button type="submit" form="form-reset-pass" class="btn btn-primary">Simpan Sandi Baru</button>
    </x-slot:footer>
</x-modal>
@endsection

@push('scripts')
<script>
(function () {
    const users = [
        { id: 1, name: 'Budi Santoso', email: 'admin@umkm.id', role: 'Admin', active: true },
        { id: 2, name: 'Rina Sari', email: 'staf@umkm.id', role: 'Staf', active: true },
        { id: 3, name: 'Dedi Pratama', email: 'dedi@umkm.id', role: 'Staf', active: true },
        { id: 4, name: 'Siti Aminah', email: 'siti@umkm.id', role: 'Staf', active: false },
    ];

    let resetTarget = null;

    function renderUsers() {
        const tbody = document.getElementById('users-tbody');
        tbody.innerHTML = users.map((u, idx) => `
            <tr>
                <td class="font-semibold">${InventoryUI.escapeHtml(u.name)}</td>
                <td class="font-mono text-xs text-muted">${InventoryUI.escapeHtml(u.email)}</td>
                <td><span class="badge ${u.role === 'Admin' ? 'badge-neutral' : 'badge-aman'}">${u.role}</span></td>
                <td><span class="badge ${u.active ? 'badge-aman' : 'badge-habis'}">${u.active ? 'Aktif' : 'Nonaktif'}</span></td>
                <td>
                    <div class="flex gap-1">
                        <button type="button" class="btn btn-outline btn-sm" onclick="openResetModal(${idx})">Reset Sandi</button>
                        ${u.role !== 'Admin' ? `<button type="button" class="btn ${u.active ? 'btn-danger-soft' : 'btn-outline'} btn-sm" onclick="toggleUserActive(${idx})">${u.active ? 'Nonaktifkan' : 'Aktifkan'}</button>` : ''}
                    </div>
                </td>
            </tr>
        `).join('');
    }

    window.createUser = function (e) {
        e.preventDefault();
        const name = document.getElementById('usr-name').value.trim();
        const email = document.getElementById('usr-email').value.trim();
        const role = document.getElementById('usr-role').value;

        users.push({ id: Date.now(), name, email, role, active: true });
        InventoryUI.closeModal('modal-add-user');
        document.getElementById('form-add-user').reset();
        InventoryUI.showToast(`Akun ${role} atas nama ${name} berhasil dibuat.`, 'success');
        renderUsers();
    };

    window.openResetModal = function (idx) {
        resetTarget = users[idx];
        document.getElementById('reset-user-name').textContent = resetTarget.name;
        document.getElementById('new-user-pass').value = '';
        InventoryUI.openModal('modal-reset-pass');
    };

    window.confirmResetPass = function (e) {
        e.preventDefault();
        InventoryUI.closeModal('modal-reset-pass');
        InventoryUI.showToast(`Kata sandi ${resetTarget.name} berhasil direset.`, 'success');
    };

    window.toggleUserActive = function (idx) {
        users[idx].active = !users[idx].active;
        InventoryUI.showToast(`Akun ${users[idx].name} kini ${users[idx].active ? 'Aktif' : 'Nonaktif'}.`, users[idx].active ? 'success' : 'warn');
        renderUsers();
    };

    renderUsers();
})();
</script>
@endpush
