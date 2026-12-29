/* Ratna Wedding — Lightweight UI Helpers */
document.addEventListener('DOMContentLoaded', () => {
  // Tutup alert flash
  document.querySelectorAll('.alert-close').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.alert')?.remove());
  });

  // Toggle sidebar mobile
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 980 && sidebar.classList.contains('open') &&
          !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Modal helpers
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.modalOpen);
      if (target) target.classList.add('open');
    });
  });
  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.modal-backdrop')?.classList.remove('open'));
  });
  document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  });

  // Konfirmasi hapus/aksi
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', (e) => {
      if (!confirm(form.dataset.confirm)) {
        e.preventDefault();
      }
    });
  });

  // Preview bukti gambar modal
  document.querySelectorAll('[data-preview-img]').forEach(el => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      const modal = document.getElementById('buktiPreviewModal');
      const img = document.getElementById('buktiPreviewImg');
      if (modal && img) {
        img.src = el.dataset.previewImg;
        modal.classList.add('open');
      }
    });
  });

  // Filter tabel cepat
  document.querySelectorAll('[data-table-filter]').forEach(input => {
    input.addEventListener('input', () => {
      const table = document.getElementById(input.dataset.tableFilter);
      if (!table) return;
      const q = input.value.trim().toLowerCase();
      table.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });

  // Ringkasan harga otomatis di form reservasi pelanggan
  const layananSelect = document.getElementById('resLayanan');
  if (layananSelect) {
    const pct = parseFloat(layananSelect.dataset.discountPct || '0');
    const dpPct = parseFloat(layananSelect.dataset.dpPct || '30');
    const fmt = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const updateSummary = () => {
      const opt = layananSelect.options[layananSelect.selectedIndex];
      const harga = parseFloat(opt?.dataset.harga || '0');
      const diskon = Math.round(harga * (pct / 100));
      const total = Math.max(0, harga - diskon);
      const dp = Math.round(total * (dpPct / 100));
      const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
      set('sumHarga', fmt(harga));
      set('sumDiskon', '- ' + fmt(diskon) + ' (' + pct + '%)');
      set('sumTotal', fmt(total));
      set('sumDp', fmt(dp));
    };
    layananSelect.addEventListener('change', updateSummary);
    updateSummary();
  }
});

function openEditModal(modalId, data) {
  const modal = document.getElementById(modalId);
  if (!modal) return;
  Object.entries(data).forEach(([key, val]) => {
    const field = modal.querySelector(`[name="${key}"]`);
    if (field) field.value = val ?? '';
  });
  modal.classList.add('open');
}
