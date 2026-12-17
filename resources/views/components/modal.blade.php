@props([
    'id',
    'title' => 'Dialog',
    'size' => 'md',
])

<div id="{{ $id }}" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
    <div class="modal-dialog {{ $size === 'sm' ? 'modal-sm' : '' }}">
        <div class="modal-header">
            <h3 id="{{ $id }}-title" class="modal-title">{{ $title }}</h3>
            <button type="button" class="modal-close" onclick="InventoryUI.closeModal('{{ $id }}')" aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="modal-footer">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
