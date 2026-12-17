/**
 * Shared UI Helpers - Sistem Inventaris & Peringatan Stok Minimum
 */
window.InventoryUI = (function () {
  function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast' + (type === 'warn' ? ' toast-warn' : type === 'danger' ? ' toast-danger' : '');

    const iconColor = type === 'warn' ? '#D97706' : type === 'danger' ? '#DC2626' : '#059669';
    toast.innerHTML = `
      <span style="color:${iconColor};flex-shrink:0;margin-top:1px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          ${type === 'danger'
            ? '<circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line>'
            : type === 'warn'
            ? '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>'
            : '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>'
          }
        </svg>
      </span>
      <div style="flex:1;">${escapeHtml(message)}</div>
    `;

    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(12px)';
      toast.style.transition = 'all 0.2s ease';
      setTimeout(() => toast.remove(), 220);
    }, 3800);
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
  }

  function toggleSidebar(forceOpen) {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (!sidebar || !backdrop) return;
    const isOpen = typeof forceOpen === 'boolean' ? forceOpen : !sidebar.classList.contains('open');
    sidebar.classList.toggle('open', isOpen);
    backdrop.classList.toggle('open', isOpen);
  }

  function playBeep() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(880, ctx.currentTime);
      gain.gain.setValueAtTime(0.08, ctx.currentTime);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.11);
    } catch (_) {
      // Abaikan jika browser memblokir audio otomatis
    }
  }

  /**
   * Menghasilkan SVG QR Code visual deterministik berbasis kode barang
   * (dan jika library QRCode tersedia, dapat dipakai bersamaan).
   */
  function renderQrPreview(containerEl, codeText) {
    if (!containerEl) return;
    const size = 21;
    let hash = 2166136261;
    for (let i = 0; i < codeText.length; i++) {
      hash ^= codeText.charCodeAt(i);
      hash = Math.imul(hash, 16777619);
    }

    const isFinder = (r, c) => {
      const topLeft = r < 7 && c < 7;
      const topRight = r < 7 && c >= size - 7;
      const bottomLeft = r >= size - 7 && c < 7;
      if (!topLeft && !topRight && !bottomLeft) return null;
      const lr = r >= size - 7 ? r - (size - 7) : r;
      const lc = c >= size - 7 ? c - (size - 7) : c;
      if (lr === 0 || lr === 6 || lc === 0 || lc === 6) return true;
      if (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4) return true;
      return false;
    };

    let rects = '';
    for (let r = 0; r < size; r++) {
      for (let c = 0; c < size; c++) {
        const finder = isFinder(r, c);
        let filled = false;
        if (finder !== null) {
          filled = finder;
        } else if (r === 7 || c === 7) {
          filled = false;
        } else {
          const seed = Math.imul(hash ^ (r * 31 + c * 17), 2654435761) >>> 0;
          filled = (seed & 1) === 1;
        }
        if (filled) {
          rects += `<rect x="${c + 2}" y="${r + 2}" width="1" height="1" fill="#0F172A"/>`;
        }
      }
    }

    const total = size + 4;
    containerEl.innerHTML = `
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${total} ${total}" width="180" height="180" style="background:#FFFFFF;border:1px solid #E2E8F0;border-radius:8px;padding:6px;">
        <rect width="${total}" height="${total}" fill="#FFFFFF"/>
        ${rects}
      </svg>
    `;
  }

  // Close modal when clicking backdrop
  document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
      e.target.classList.remove('open');
    }
  });

  return {
    showToast,
    openModal,
    closeModal,
    toggleSidebar,
    playBeep,
    renderQrPreview,
    escapeHtml,
  };
})();
