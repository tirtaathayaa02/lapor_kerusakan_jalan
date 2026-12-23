const LaporJalanUI = (() => {
  function showLoader(message = 'Memproses permintaan...') {
    let overlay = document.getElementById('ljGlobalLoader');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'ljGlobalLoader';
      overlay.className = 'lj-loader-overlay';
      overlay.innerHTML = `
        <div class="bg-white rounded-4 p-4 shadow-lg text-center" style="min-width: 220px;">
          <div class="spinner-border text-primary mb-2" role="status"></div>
          <div class="fw-semibold text-dark small" id="ljLoaderText"></div>
        </div>
      `;
      document.body.appendChild(overlay);
    }
    document.getElementById('ljLoaderText').textContent = message;
    overlay.classList.add('active');
  }

  function hideLoader() {
    const overlay = document.getElementById('ljGlobalLoader');
    if (overlay) overlay.classList.remove('active');
  }

  function notify(type, message) {
    let container = document.getElementById('ljToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'ljToastContainer';
      container.className = 'toast-container position-fixed top-0 end-0 p-3';
      container.style.zIndex = '2100';
      document.body.appendChild(container);
    }

    const bgMap = {
      success: 'text-bg-success',
      danger: 'text-bg-danger',
      warning: 'text-bg-warning',
      info: 'text-bg-primary'
    };

    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center ${bgMap[type] || 'text-bg-primary'} border-0 rounded-3 shadow`;
    toastEl.setAttribute('role', 'alert');
    toastEl.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${escapeHtml(message)}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    `;
    container.appendChild(toastEl);

    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
    toast.show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function initAdminSidebarToggle() {
    const toggleBtn = document.getElementById('btnToggleAdminSidebar');
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    if (!toggleBtn || !sidebar || !backdrop) return;

    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', () => {
      sidebar.classList.remove('show');
      backdrop.classList.remove('show');
    });
  }

  document.addEventListener('DOMContentLoaded', initAdminSidebarToggle);

  return { showLoader, hideLoader, notify, escapeHtml };
})();