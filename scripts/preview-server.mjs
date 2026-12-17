import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const VIEWS_DIR = path.join(ROOT, 'resources', 'views');
const PUBLIC_DIR = path.join(ROOT, 'public');
const PORT = Number(process.env.PORT || 8080);

const MOCK_DATA = {
  stafRecentTransactions: [
    { waktu: '16:45', kode: 'BRG-001', nama: 'Kopi Arabika 250g', jenis: 'Keluar', jumlah: 4, satuan: 'pcs', catatan: 'Penjualan tunai' },
    { waktu: '15:20', kode: 'BRG-004', nama: 'Gula Aren Cair 1L', jenis: 'Keluar', jumlah: 2, satuan: 'botol', catatan: 'Pemakaian bar minuman' },
    { waktu: '13:10', kode: 'BRG-002', nama: 'Susu UHT Full Cream 1L', jenis: 'Masuk', jumlah: 24, satuan: 'dus', catatan: 'Kulakan Supplier Jaya' },
    { waktu: '11:05', kode: 'BRG-006', nama: 'Cup Plastik 16oz (50pcs)', jenis: 'Keluar', jumlah: 3, satuan: 'pack', catatan: 'Penjualan takeaway' },
    { waktu: '09:30', kode: 'BRG-003', nama: 'Teh Matcha Bubuk 500g', jenis: 'Keluar', jumlah: 1, satuan: 'pcs', catatan: 'Kemasan penyok/rusak' },
  ],
  barangList: [
    { kode: 'BRG-001', nama: 'Kopi Arabika 250g', kategori: 'Bahan Minuman', stok: 18, min: 10, satuan: 'pcs' },
    { kode: 'BRG-002', nama: 'Susu UHT Full Cream 1L', kategori: 'Susu & Dairy', stok: 6, min: 8, satuan: 'dus' },
    { kode: 'BRG-003', nama: 'Teh Matcha Bubuk 500g', kategori: 'Bahan Minuman', stok: 14, min: 5, satuan: 'pcs' },
    { kode: 'BRG-004', nama: 'Gula Aren Cair 1L', kategori: 'Pemanis', stok: 3, min: 6, satuan: 'botol' },
    { kode: 'BRG-005', nama: 'Sirup Vanilla 750ml', kategori: 'Pemanis', stok: 0, min: 4, satuan: 'botol' },
    { kode: 'BRG-006', nama: 'Cup Plastik 16oz (50pcs)', kategori: 'Kemasan', stok: 25, min: 10, satuan: 'pack' },
    { kode: 'BRG-007', nama: 'Sedotan Kertas Steril', kategori: 'Kemasan', stok: 5, min: 5, satuan: 'pack' },
  ],
  lowStockAlerts: [
    { kode: 'BRG-005', nama: 'Sirup Vanilla 750ml', stok: 0, min: 4, satuan: 'botol', estimasi: 'Sudah Habis', status: 'habis' },
    { kode: 'BRG-004', nama: 'Gula Aren Cair 1L', stok: 3, min: 6, satuan: 'botol', estimasi: 'Habis ± 2 hari lagi', status: 'menipis' },
    { kode: 'BRG-007', nama: 'Sedotan Kertas Steril', stok: 5, min: 5, satuan: 'pack', estimasi: 'Habis ± 3 hari lagi', status: 'menipis' },
    { kode: 'BRG-002', nama: 'Susu UHT Full Cream 1L', stok: 6, min: 8, satuan: 'dus', estimasi: 'Habis ± 4 hari lagi', status: 'menipis' },
  ],
  topOutgoing: [
    { nama: 'Kopi Arabika 250g', total: 94, satuan: 'pcs', pct: 100 },
    { nama: 'Susu UHT Full Cream 1L', total: 78, satuan: 'dus', pct: 83 },
    { nama: 'Cup Plastik 16oz (50pcs)', total: 65, satuan: 'pack', pct: 69 },
    { nama: 'Gula Aren Cair 1L', total: 48, satuan: 'botol', pct: 51 },
    { nama: 'Teh Matcha Bubuk 500g', total: 31, satuan: 'pcs', pct: 33 },
  ],
  restockList: [
    { kode: 'BRG-005', nama: 'Sirup Vanilla 750ml', stok: 0, min: 4, ideal: 12, satuan: 'botol', estimasi: 'Sudah Habis (0 hari)', status: 'habis' },
    { kode: 'BRG-004', nama: 'Gula Aren Cair 1L', stok: 3, min: 6, ideal: 15, satuan: 'botol', estimasi: 'Habis ± 2 hari lagi', status: 'menipis' },
    { kode: 'BRG-007', nama: 'Sedotan Kertas Steril', stok: 5, min: 5, ideal: 20, satuan: 'pack', estimasi: 'Habis ± 3 hari lagi', status: 'menipis' },
    { kode: 'BRG-002', nama: 'Susu UHT Full Cream 1L', stok: 6, min: 8, ideal: 24, satuan: 'dus', estimasi: 'Habis ± 4 hari lagi', status: 'menipis' },
  ],
};

function readView(viewName) {
  const rel = viewName.replace(/\./g, path.sep) + '.blade.php';
  return fs.readFileSync(path.join(VIEWS_DIR, rel), 'utf8');
}

function escapeHtml(s) {
  return String(s ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function renderBladeComponents(html, ctx) {
  // <x-status-badge :status="$var" />
  html = html.replace(/<x-status-badge\s+:status="([^"]+)"\s*\/>/g, (_, expr) => {
    const val = expr.trim() === '$status' ? ctx.currentStatus : (ctx.currentItem?.status || 'aman');
    const norm = String(val).toLowerCase();
    const cls = norm === 'habis' ? 'badge-habis' : norm === 'menipis' ? 'badge-menipis' : 'badge-aman';
    const label = norm === 'habis' ? 'Habis' : norm === 'menipis' ? 'Menipis' : 'Aman';
    return `<span class="badge ${cls}"><span style="width:6px;height:6px;border-radius:999px;background:currentColor;"></span> ${label}</span>`;
  });

  // <x-stat-card ...>slot</x-stat-card>
  html = html.replace(/<x-stat-card([^>]*)>([\s\S]*?)<\/x-stat-card>/g, (_, attrStr, slot) => {
    const attrs = {};
    attrStr.replace(/(\w+)="([^"]*)"/g, (__, k, v) => { attrs[k] = v; });
    const tag = attrs.href ? 'a' : 'div';
    const hrefAttr = attrs.href ? ` href="${attrs.href}"` : '';
    const clickable = attrs.href ? ' clickable' : '';
    return `<${tag}${hrefAttr} class="stat-card${clickable}">
      <div>
        <p class="stat-label">${escapeHtml(attrs.label || '')}</p>
        <p class="stat-value">${escapeHtml(attrs.value || '0')}</p>
        ${attrs.meta ? `<p class="stat-meta">${escapeHtml(attrs.meta)}</p>` : ''}
      </div>
      <div class="stat-icon ${attrs.tone || 'primary'}">${slot}</div>
    </${tag}>`;
  });

  // <x-modal ...>...</x-modal>
  html = html.replace(/<x-modal([^>]*)>([\s\S]*?)<\/x-modal>/g, (_, attrStr, inner) => {
    const attrs = {};
    attrStr.replace(/(\w+)="([^"]*)"/g, (__, k, v) => { attrs[k] = v; });
    let footer = '';
    const body = inner.replace(/<x-slot:footer>([\s\S]*?)<\/x-slot:footer>/g, (__, f) => {
      footer = `<div class="modal-footer">${f}</div>`;
      return '';
    });
    const sizeCls = attrs.size === 'sm' ? ' modal-sm' : '';
    return `<div id="${attrs.id}" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="${attrs.id}-title">
      <div class="modal-dialog${sizeCls}">
        <div class="modal-header">
          <h3 id="${attrs.id}-title" class="modal-title">${escapeHtml(attrs.title || 'Dialog')}</h3>
          <button type="button" class="modal-close" onclick="InventoryUI.closeModal('${attrs.id}')" aria-label="Tutup">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </div>
        <div class="modal-body">${body}</div>
        ${footer}
      </div>
    </div>`;
  });

  return html;
}

function evalLoopsAndConditions(html, reqPath, role) {
  // Remove Blade comments
  html = html.replace(/\{\{--[\s\S]*?--\}\}/g, '');

  // Strip @csrf, @error blocks
  html = html.replace(/@csrf/g, '');
  html = html.replace(/@error\([^)]+\)[\s\S]*?@enderror/g, '');
  html = html.replace(/@error\([^)]+\)/g, '');

  // Handle @if(!$isAdmin) ... @else ... @endif in sidebar
  html = html.replace(/@if\(!\$isAdmin\)([\s\S]*?)@else([\s\S]*?)@endif/g, (_, stafBlock, adminBlock) => {
    return role === 'staf' ? stafBlock : adminBlock;
  });

  // Handle @php ... @endphp blocks cleanly
  html = html.replace(/@php[\s\S]*?@endphp/g, '');

  // Expand specific @foreach blocks using MOCK_DATA
  html = html.replace(/@foreach\(\$recent as \$row\)([\s\S]*?)@endforeach/g, (_, tpl) => {
    return MOCK_DATA.stafRecentTransactions.map(row => {
      let out = tpl;
      out = out.replace(/@if\(\$row\['jenis'\] === 'Keluar'\)([\s\S]*?)@else([\s\S]*?)@endif/g,
        (__, a, b) => row.jenis === 'Keluar' ? a : b);
      return out.replace(/\{\{\s*\$row\['(\w+)'\]\s*\}\}/g, (__, k) => escapeHtml(row[k]));
    }).join('');
  });

  html = html.replace(/@foreach\(\$items as \$item\)([\s\S]*?)@endforeach/g, (_, tpl) => {
    return MOCK_DATA.barangList.map(item => {
      const status = item.stok <= 0 ? 'habis' : (item.stok <= item.min ? 'menipis' : 'aman');
      let out = renderBladeComponents(tpl, { currentStatus: status, currentItem: item });
      out = out.replace(/\{\{\s*strtolower\(\$item\['kode'\]\.' '\.\$item\['nama'\]\)\s*\}\}/g,
        escapeHtml((item.kode + ' ' + item.nama).toLowerCase()));
      out = out.replace(/\{\{\s*\$status\s*\}\}/g, status);
      return out.replace(/\{\{\s*\$item\['(\w+)'\]\s*\}\}/g, (__, k) => escapeHtml(item[k]));
    }).join('');
  });

  html = html.replace(/@foreach\(\$alerts as \$item\)([\s\S]*?)@endforeach/g, (_, tpl) => {
    return MOCK_DATA.lowStockAlerts.map(item => {
      let out = renderBladeComponents(tpl, { currentStatus: item.status, currentItem: item });
      out = out.replace(/\{\{\s*\$item\['stok'\] === 0 \? 'text-danger' : ''\s*\}\}/g, item.stok === 0 ? 'text-danger' : '');
      out = out.replace(/\{\{\s*\$item\['stok'\] === 0 \? 'text-danger' : 'text-warn'\s*\}\}/g, item.stok === 0 ? 'text-danger' : 'text-warn');
      return out.replace(/\{\{\s*\$item\['(\w+)'\]\s*\}\}/g, (__, k) => escapeHtml(item[k]));
    }).join('');
  });

  html = html.replace(/@foreach\(\$topItems as \$bar\)([\s\S]*?)@endforeach/g, (_, tpl) => {
    return MOCK_DATA.topOutgoing.map(bar => {
      return tpl.replace(/\{\{\s*\$bar\['(\w+)'\]\s*\}\}/g, (__, k) => escapeHtml(bar[k]));
    }).join('');
  });

  html = html.replace(/@foreach\(\$restockItems as \$r\)([\s\S]*?)@endforeach/g, (_, tpl) => {
    return MOCK_DATA.restockList.map(r => {
      const beli = Math.max(1, r.ideal - r.stok);
      let out = renderBladeComponents(tpl, { currentStatus: r.status, currentItem: r });
      out = out.replace(/\{\{\s*\$beli\s*\}\}/g, String(beli));
      out = out.replace(/\{\{\s*\$r\['stok'\] === 0 \? 'text-danger' : ''\s*\}\}/g, r.stok === 0 ? 'text-danger' : '');
      out = out.replace(/\{\{\s*\$r\['stok'\] === 0 \? 'text-danger' : 'text-warn'\s*\}\}/g, r.stok === 0 ? 'text-danger' : 'text-warn');
      return out.replace(/\{\{\s*\$r\['(\w+)'\]\s*\}\}/g, (__, k) => escapeHtml(r[k]));
    }).join('');
  });

  // Replace layout variables
  const isAdmin = role === 'admin';
  const replacements = {
    'csrf_token() ?? \'\'': 'preview-csrf',
    'old(\'identity\')': '',
    'session(\'error\') ? \'\' : \'hidden\'': 'hidden',
    'session(\'error\') ?? \'Email/username atau kata sandi tidak sesuai.\'': 'Email/username atau kata sandi tidak sesuai.',
    '$restockCount': '4',
    '$userName': isAdmin ? 'Budi Santoso (Pemilik)' : 'Rina Sari (Staf Gudang)',
    '$userInitial': isAdmin ? 'BS' : 'RS',
    '$isAdmin ? \'Role: Admin\' : \'Role: Staf\'': isAdmin ? 'Role: Admin' : 'Role: Staf',
  };

  html = html.replace(/\{\{\s*([\s\S]*?)\s*\}\}/g, (_, expr) => {
    const e = expr.trim();
    if (e in replacements) return replacements[e];
    const m = e.match(/^request\(\)->is\('([^']+)'\)\s*\?\s*'([^']*)'\s*:\s*'([^']*)'$/);
    if (m) {
      return reqPath === '/' + m[1] ? m[2] : m[3];
    }
    return '';
  });

  return html;
}

function renderBladeView(viewName, reqPath, role) {
  let child = readView(viewName);
  const extendsMatch = child.match(/@extends\('([^']+)'\)/);
  if (!extendsMatch) {
    return evalLoopsAndConditions(renderBladeComponents(child, {}), reqPath, role);
  }

  const layoutName = extendsMatch[1];
  let layout = readView(layoutName);

  const sections = {};
  child.replace(/@section\('([^']+)',\s*'([^']*)'\)/g, (_, k, v) => {
    sections[k] = v;
  });
  child.replace(/@section\('([^']+)'\)([\s\S]*?)@endsection/g, (_, k, v) => {
    sections[k] = v.trim();
  });

  const stacks = { scripts: [], styles: [] };
  child.replace(/@push\('([^']+)'\)([\s\S]*?)@endpush/g, (_, name, body) => {
    if (!stacks[name]) stacks[name] = [];
    stacks[name].push(body.trim());
  });

  layout = layout.replace(/@yield\('([^']+)'(?:,\s*'([^']*)')?\)/g, (_, k, def) => {
    return sections[k] !== undefined ? sections[k] : (def || '');
  });

  // Inject preview flag before scripts stack
  const previewFlag = '<script>window.__PREVIEW_MODE__ = true;</script>\n';
  layout = layout.replace(/@stack\('([^']+)'\)/g, (_, name) => {
    const joined = (stacks[name] || []).join('\n');
    return name === 'scripts' ? previewFlag + joined : joined;
  });

  layout = renderBladeComponents(layout, {});
  layout = evalLoopsAndConditions(layout, reqPath, role);
  return layout;
}

const ROUTES = {
  '/': { redirect: '/login' },
  '/login': { view: 'auth.login' },
  '/403': { view: 'errors.403', status: 403 },
  '/staf/dashboard': { view: 'staf.dashboard', defaultRole: 'staf' },
  '/catat-stok': { view: 'stok.catat', defaultRole: 'staf' },
  '/daftar-stok': { view: 'stok.daftar', defaultRole: 'staf' },
  '/admin/dashboard': { view: 'admin.dashboard', defaultRole: 'admin' },
  '/admin/restock': { view: 'admin.restock', defaultRole: 'admin' },
  '/admin/barang': { view: 'admin.barang', defaultRole: 'admin' },
  '/admin/transaksi': { view: 'admin.transaksi', defaultRole: 'admin' },
  '/admin/users': { view: 'admin.users', defaultRole: 'admin' },
};

const MIME = {
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.html': 'text/html; charset=utf-8',
};

const server = http.createServer((req, res) => {
  const urlObj = new URL(req.url, `http://localhost:${PORT}`);
  const reqPath = urlObj.pathname;

  // Serve static assets from public/
  const safePath = path.normalize(reqPath).replace(/^(\.\.[/\\])+/, '');
  const assetPath = path.join(PUBLIC_DIR, safePath);
  if (reqPath !== '/' && fs.existsSync(assetPath) && fs.statSync(assetPath).isFile()) {
    const ext = path.extname(assetPath);
    res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream' });
    fs.createReadStream(assetPath).pipe(res);
    return;
  }

  const route = ROUTES[reqPath];
  if (!route) {
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('404 Halaman tidak ditemukan');
    return;
  }

  if (route.redirect) {
    res.writeHead(302, { Location: route.redirect });
    res.end();
    return;
  }

  const queryRole = urlObj.searchParams.get('role');
  const role = queryRole === 'staf' || queryRole === 'admin'
    ? queryRole
    : (route.defaultRole || 'admin');

  const html = renderBladeView(route.view, reqPath, role);
  res.writeHead(route.status || 200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(html);
});

server.listen(PORT, '127.0.0.1', () => {
  console.log(`Preview server running at http://127.0.0.1:${PORT}`);
});
