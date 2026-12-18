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
@if(isset($errors) && $errors->any())
    <div class="alert alert-danger mb-4" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <div>
            <strong>Gagal memproses akun:</strong> {{ $errors->first() }}
        </div>
    </div>
@endif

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

<form id="form-toggle-user" action="/admin/users/0/toggle-active" method="POST" class="hidden">
    @csrf
    @method('PATCH')
</form>

{{-- Modal Tambah Akun Staf --}}
<x-modal id="modal-add-user" title="Tambah Akun Staf Baru" size="sm">
    <form id="form-add-user" action="/admin/users" method="POST" onsubmit="createUser(event)">
        @csrf
        <div class="form-group">
            <label for="usr-name" class="form-label">Nama Lengkap</label>
            <input id="usr-name" name="name" type="text" class="form-control" placeholder="Contoh: Andi Wijaya" required>
        </div>
        <div class="form-group">
            <label for="usr-email" class="form-label">Email</label>
            <input id="usr-email" name="email" type="email" class="form-control" placeholder="andi@umkm.id" required>
        </div>
        <div class="form-group">
            <label for="usr-username" class="form-label">Username (Opsional)</label>
            <input id="usr-username" name="username" type="text" class="form-control font-mono" placeholder="contoh: andi">
        </div>
        <div class="form-group">
            <label for="usr-role" class="form-label">Peran</label>
            <select id="usr-role" name="role" class="form-control">
                <option value="staf">Staf Gudang / Kasir</option>
                <option value="admin">Admin / Pemilik</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label for="usr-pass" class="form-label">Kata Sandi Awal</label>
            <input id="usr-pass" name="password" type="password" minlength="6" class="form-control" placeholder="Minimal 6 karakter" required>
        </div>
    </form>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-add-user')">Batal</button>
        <button type="submit" form="form-add-user" class="btn btn-accent">Buat Akun</button>
    </x-slot:footer>
</x-modal>

{{-- Modal Reset Password --}}
<x-modal id="modal-reset-pass" title="Reset Kata Sandi" size="sm">
    <form id="form-reset-pass" action="/admin/users/0/reset-password" method="POST" onsubmit="confirmResetPass(event)">
        @csrf
        @method('PATCH')
        <p class="text-sm text-muted" style="margin:0 0 0.85rem;">Atur kata sandi baru untuk <strong id="reset-user-name"></strong>:</p>
        <div class="form-group" style="margin-bottom:0;">
            <label for="new-user-pass" class="form-label">Kata Sandi Baru</label>
            <input id="new-user-pass" name="password" type="password" minlength="6" class="form-control" placeholder="Minimal 6 karakter" required>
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
    const users = @json($usersPayload ?? []);
    const currentUserId = @json(auth()->id());
    let resetTarget = null;

    function renderUsers() {
        const tbody = document.getElementById('users-tbody');
        tbody.innerHTML = users.length ? users.map((u, idx) => {
            const isSelf = currentUserId && Number(u.id) === Number(currentUserId);
            const usernameInfo = u.username ? ` <span class="text-muted">(@${InventoryUI.escapeHtml(u.username)})</span>` : '';
            return `
                <tr>
                    <td class="font-semibold">${InventoryUI.escapeHtml(u.name)}${isSelf ? ' <span class="badge badge-neutral">Anda</span>' : ''}</td>
                    <td class="font-mono text-xs text-muted">${InventoryUI.escapeHtml(u.email)}${usernameInfo}</td>
                    <td><span class="badge ${u.role === 'Admin' ? 'badge-neutral' : 'badge-aman'}">${InventoryUI.escapeHtml(u.role)}</span></td>
                    <td><span class="badge ${u.active ? 'badge-aman' : 'badge-habis'}">${u.active ? 'Aktif' : 'Nonaktif'}</span></td>
                    <td>
                        <div class="flex gap-1">
                            <button type="button" class="btn btn-outline btn-sm" onclick="openResetModal(${idx})">Reset Sandi</button>
                            ${!isSelf ? `<button type="button" class="btn ${u.active ? 'btn-danger-soft' : 'btn-outline'} btn-sm" onclick="toggleUserActive(${idx})">${u.active ? 'Nonaktifkan' : 'Aktifkan'}</button>` : ''}
                        </div>
                    </td>
                </tr>
            `;
        }).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Belum ada akun terdaftar.</td></tr>';
    }

    window.createUser = function (e) {
        if (window.__PREVIEW_MODE__) {
            e.preventDefault();
            const name = document.getElementById('usr-name').value.trim();
            const email = document.getElementById('usr-email').value.trim();
            const roleVal = document.getElementById('usr-role').value;
            const roleLabel = roleVal === 'admin' ? 'Admin' : 'Staf';

            users.push({ id: Date.now(), name, email, role: roleLabel, active: true });
            InventoryUI.closeModal('modal-add-user');
            document.getElementById('form-add-user').reset();
            InventoryUI.showToast(`Akun ${roleLabel} atas nama ${name} berhasil dibuat.`, 'success');
            renderUsers();
        }
    };

    window.openResetModal = function (idx) {
        resetTarget = users[idx];
        document.getElementById('reset-user-name').textContent = resetTarget.name;
        document.getElementById('new-user-pass').value = '';
        document.getElementById('form-reset-pass').action = `/admin/users/${resetTarget.id}/reset-password`;
        InventoryUI.openModal('modal-reset-pass');
    };

    window.confirmResetPass = function (e) {
        if (window.__PREVIEW_MODE__) {
            e.preventDefault();
            InventoryUI.closeModal('modal-reset-pass');
            InventoryUI.showToast(`Kata sandi ${resetTarget.name} berhasil direset.`, 'success');
        }
    };

    window.toggleUserActive = function (idx) {
        const target = users[idx];
        if (!window.__PREVIEW_MODE__) {
            const toggleForm = document.getElementById('form-toggle-user');
            toggleForm.action = `/admin/users/${target.id}/toggle-active`;
            toggleForm.submit();
            return;
        }
        target.active = !target.active;
        InventoryUI.showToast(`Akun ${target.name} kini ${target.active ? 'Aktif' : 'Nonaktif'}.`, target.active ? 'success' : 'warn');
        renderUsers();
    };

    renderUsers();
})();
</script>
@endpush
