/**
 * Dashboard Client Script (JavaScript Native)
 * Seluruh operasi data berkomunikasi melalui REST API Gateway (http://localhost:8000).
 */

const API_BASE = '';

function formatRupiah(num) {
  return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
}

function getJwtToken() {
  return document.getElementById('jwt-token-input').value.trim();
}

function showAlert(message, type = 'success') {
  const container = document.getElementById('alert-container');
  const wrapper = document.createElement('div');
  wrapper.className = `alert alert-${type} alert-dismissible fade show shadow-sm`;
  wrapper.innerHTML = `
    <div>${escapeHtml(message)}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  `;
  container.prepend(wrapper);
  setTimeout(() => {
    if (wrapper.parentNode) wrapper.remove();
  }, 5000);
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

async function apiFetch(path, options = {}) {
  const headers = Object.assign({ 'Content-Type': 'application/json' }, options.headers || {});
  const token = getJwtToken();
  if (token && !headers['Authorization']) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const res = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers,
  });

  const json = await res.json().catch(() => ({ success: false, message: 'Respons bukan JSON valid.' }));
  return { status: res.status, ok: res.ok, json };
}

async function generateToken(expired = false) {
  const endpoint = expired ? '/auth/token?expired=1' : '/auth/token';
  const res = await fetch(endpoint, { method: 'POST' });
  const json = await res.json();
  if (json.success && json.data?.access_token) {
    document.getElementById('jwt-token-input').value = json.data.access_token;
    showAlert(
      expired
        ? 'Token JWT kedaluwarsa diterapkan (untuk simulasi penolakan 401 Unauthorized).'
        : 'Token JWT valid HS256 berhasil dibuat dan diterapkan.',
      expired ? 'warning' : 'success'
    );
    if (!expired) {
      loadPembayaran();
    }
  }
}

async function loadServiceStatus() {
  const grid = document.getElementById('service-status-grid');
  const { ok, json } = await apiFetch('/health');
  if (!ok || !json.data) {
    grid.innerHTML = '<div class="col-12 text-danger">Gagal memuat status service.</div>';
    return;
  }

  const entries = Object.entries(json.data);
  grid.innerHTML = entries
    .map(([name, info]) => {
      const isUp = info.status === 'UP';
      const badgeClass = isUp ? 'bg-success' : 'bg-danger';
      return `
        <div class="col-md-6 col-xl-3">
          <div class="service-pill">
            <div>
              <div class="fw-bold text-dark">${escapeHtml(name)}</div>
              <div class="small text-muted">${escapeHtml(info.url || '')}</div>
            </div>
            <span class="badge ${badgeClass}">${escapeHtml(info.status)}</span>
          </div>
        </div>
      `;
    })
    .join('');
}

async function loadProduk() {
  const tbody = document.getElementById('tbody-produk');
  const { ok, json } = await apiFetch('/produk');
  if (!ok) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-danger">${escapeHtml(json.message || 'Gagal memuat produk')}</td></tr>`;
    return;
  }

  const items = json.data || [];
  document.getElementById('stat-produk').textContent = items.length;

  if (items.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Belum ada produk.</td></tr>';
    return;
  }

  tbody.innerHTML = items
    .map(
      (p) => `
      <tr>
        <td><span class="badge bg-secondary">#${p.id}</span></td>
        <td>
          <div class="fw-semibold">${escapeHtml(p.nama_produk)}</div>
          <div class="small text-muted">${escapeHtml(p.deskripsi || '-')}</div>
        </td>
        <td><span class="badge bg-primary-subtle text-primary">${escapeHtml(p.kategori)}</span></td>
        <td class="fw-semibold">${formatRupiah(p.harga)}</td>
        <td>${p.stok}</td>
        <td>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteProduk(${p.id})">
            <i class="bi bi-trash"></i>
          </button>
        </td>
      </tr>
    `
    )
    .join('');
}

async function deleteProduk(id) {
  if (!confirm(`Hapus produk ID #${id}?`)) return;
  const { ok, json } = await apiFetch(`/produk/${id}`, { method: 'DELETE' });
  if (ok) {
    showAlert(`Produk #${id} berhasil dihapus.`);
    loadProduk();
    loadObservability();
  } else {
    showAlert(json.message || 'Gagal menghapus produk.', 'danger');
  }
}

async function loadPesanan() {
  const tbody = document.getElementById('tbody-pesanan');
  const { ok, json } = await apiFetch('/pesanan');
  if (!ok) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-danger">${escapeHtml(json.message || 'Gagal memuat pesanan')}</td></tr>`;
    return;
  }

  const orders = json.data || [];
  document.getElementById('stat-pesanan').textContent = orders.length;

  if (orders.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Belum ada pesanan.</td></tr>';
    return;
  }

  tbody.innerHTML = orders
    .map((o) => {
      const itemSummary = (o.items || [])
        .map((i) => `${escapeHtml(i.nama_produk)} (x${i.jumlah})`)
        .join('<br>');
      return `
        <tr>
          <td><span class="badge bg-secondary">#${o.id}</span></td>
          <td class="font-monospace small">${escapeHtml(o.kode_pesanan)}</td>
          <td>${escapeHtml(o.nama_pelanggan)}</td>
          <td class="small">${itemSummary || '-'}</td>
          <td class="fw-semibold">${formatRupiah(o.total_harga)}</td>
          <td><span class="badge bg-info text-dark">${escapeHtml(o.status_pesanan)}</span></td>
        </tr>
      `;
    })
    .join('');
}

async function loadPembayaran() {
  const tbody = document.getElementById('tbody-pembayaran');
  const { status, ok, json } = await apiFetch('/pembayaran');
  if (!ok) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-danger">HTTP ${status}: ${escapeHtml(json.message || 'Gagal memuat pembayaran')}</td></tr>`;
    return;
  }

  const payments = json.data || [];
  document.getElementById('stat-pembayaran').textContent = payments.length;

  if (payments.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Belum ada pembayaran.</td></tr>';
    return;
  }

  tbody.innerHTML = payments
    .map((p) => {
      const statusBadge =
        p.status_pembayaran === 'lunas'
          ? 'bg-success'
          : p.status_pembayaran === 'pending'
          ? 'bg-warning text-dark'
          : 'bg-danger';
      return `
        <tr>
          <td><span class="badge bg-secondary">#${p.id}</span></td>
          <td class="font-monospace small">${escapeHtml(p.kode_pembayaran)}</td>
          <td>#${p.pesanan_id}</td>
          <td class="fw-semibold">${formatRupiah(p.jumlah_pembayaran)}</td>
          <td>${escapeHtml(p.metode_pembayaran)}</td>
          <td><span class="badge ${statusBadge}">${escapeHtml(p.status_pembayaran)}</span></td>
          <td>
            <button class="btn btn-sm btn-outline-success" onclick="markPaymentPaid(${p.id})">
              Set Lunas
            </button>
          </td>
        </tr>
      `;
    })
    .join('');
}

async function markPaymentPaid(id) {
  const { status, ok, json } = await apiFetch(`/pembayaran/${id}/status`, {
    method: 'PUT',
    body: JSON.stringify({ status_pembayaran: 'lunas' }),
  });

  if (ok) {
    showAlert(`Status pembayaran #${id} diperbarui menjadi lunas.`);
    loadPembayaran();
    loadObservability();
  } else {
    showAlert(`HTTP ${status}: ${json.message || 'Gagal memperbarui status.'}`, 'danger');
  }
}

async function loadObservability() {
  // 1. Metrics summary
  const metricsRes = await apiFetch('/metrics/summary');
  if (metricsRes.ok && metricsRes.json.data) {
    const summary = metricsRes.json.data;
    const gw = summary['api-gateway'] || {};
    document.getElementById('stat-requests').textContent = gw.total_requests || 0;

    const box = document.getElementById('metrics-summary-box');
    box.innerHTML = Object.entries(summary)
      .map(([svc, m]) => {
        const count = m.duration_count || 0;
        const avgMs = count > 0 ? ((m.duration_sum / count) * 1000).toFixed(2) : '0.00';
        const statusTags = Object.entries(m.by_status || {})
          .map(([code, val]) => `<span class="badge bg-light text-dark border me-1">${code}: ${val}</span>`)
          .join('');
        return `
          <div class="border rounded p-2 mb-2">
            <div class="d-flex justify-content-between">
              <strong>${escapeHtml(svc)}</strong>
              <span class="small text-muted">Avg: ${avgMs} ms</span>
            </div>
            <div class="small mt-1">
              Requests: <strong>${m.total_requests || 0}</strong> |
              Errors: <strong class="text-danger">${m.errors_total || 0}</strong>
            </div>
            <div class="mt-1">${statusTags || '<span class="small text-muted">Belum ada traffic</span>'}</div>
          </div>
        `;
      })
      .join('');
  }

  // 2. Distributed traces
  const tracesRes = await apiFetch('/traces?limit=8');
  const container = document.getElementById('traces-container');
  if (tracesRes.ok && Array.isArray(tracesRes.json.data) && tracesRes.json.data.length > 0) {
    container.innerHTML = tracesRes.json.data
      .map((t) => {
        const spansHtml = (t.spans || [])
          .slice()
          .reverse()
          .map(
            (s) => `
            <div class="trace-span">
              <div class="d-flex justify-content-between small">
                <span><strong>${escapeHtml(s.service)}</strong> &mdash; <code>${escapeHtml(s.operation)}</code></span>
                <span class="badge ${s.http_status_code >= 400 ? 'bg-danger' : 'bg-success'}">${s.http_status_code} (${s.duration_ms} ms)</span>
              </div>
              <div class="text-muted" style="font-size: 11px;">
                span_id: <code>${escapeHtml(s.span_id)}</code> | parent: <code>${escapeHtml(s.parent_span_id || 'root')}</code>
              </div>
            </div>
          `
          )
          .join('');
        return `
          <div class="border rounded p-3 mb-3 bg-light">
            <div class="small mb-2">
              <strong>Trace ID:</strong> <code class="text-primary">${escapeHtml(t.trace_id)}</code>
              <span class="text-muted ms-2">${escapeHtml(t.started_at || '')}</span>
            </div>
            ${spansHtml}
          </div>
        `;
      })
      .join('');
  } else {
    container.innerHTML = '<div class="text-muted small">Belum ada trace tercatat.</div>';
  }
}

document.getElementById('form-produk').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    nama_produk: document.getElementById('prod-nama').value,
    kategori: document.getElementById('prod-kategori').value,
    harga: Number(document.getElementById('prod-harga').value),
    stok: Number(document.getElementById('prod-stok').value),
    deskripsi: document.getElementById('prod-deskripsi').value,
  };

  const { status, ok, json } = await apiFetch('/produk', {
    method: 'POST',
    body: JSON.stringify(payload),
  });

  if (ok) {
    showAlert(`Produk '${json.data.nama_produk}' berhasil ditambahkan (HTTP ${status}).`);
    e.target.reset();
    loadProduk();
    loadObservability();
  } else {
    showAlert(`HTTP ${status}: ${json.message}`, 'danger');
  }
});

document.getElementById('form-pesanan').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    nama_pelanggan: document.getElementById('ord-pelanggan').value,
    items: [
      {
        produk_id: Number(document.getElementById('ord-produk-id').value),
        jumlah: Number(document.getElementById('ord-jumlah').value),
      },
    ],
  };

  const { status, ok, json } = await apiFetch('/pesanan', {
    method: 'POST',
    body: JSON.stringify(payload),
  });

  if (ok) {
    showAlert(`Pesanan ${json.data.kode_pesanan} berhasil dibuat (HTTP ${status}). Trace ID: ${json.meta?.trace_id}`);
    e.target.reset();
    document.getElementById('ord-produk-id').value = 1;
    document.getElementById('ord-jumlah').value = 1;
    loadPesanan();
    loadObservability();
  } else {
    showAlert(`HTTP ${status}: ${json.message}`, 'danger');
  }
});

document.getElementById('form-pembayaran').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    pesanan_id: Number(document.getElementById('pay-pesanan-id').value),
    metode_pembayaran: document.getElementById('pay-metode').value,
  };

  const { status, ok, json } = await apiFetch('/pembayaran', {
    method: 'POST',
    body: JSON.stringify(payload),
  });

  if (ok) {
    showAlert(`Pembayaran ${json.data.kode_pembayaran} berhasil dibuat (HTTP ${status}).`);
    loadPembayaran();
    loadObservability();
  } else {
    showAlert(`HTTP ${status}: ${json.message}`, 'danger');
  }
});

document.getElementById('btn-gen-valid-jwt').addEventListener('click', () => generateToken(false));
document.getElementById('btn-gen-expired-jwt').addEventListener('click', () => generateToken(true));
document.getElementById('btn-refresh-traces').addEventListener('click', loadObservability);
document.getElementById('btn-refresh-all').addEventListener('click', refreshAll);

async function refreshAll() {
  await Promise.all([loadServiceStatus(), loadProduk(), loadPesanan(), loadPembayaran(), loadObservability()]);
}

window.addEventListener('DOMContentLoaded', async () => {
  await generateToken(false);
  await refreshAll();
});
