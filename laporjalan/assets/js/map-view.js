const LaporJalanMap = (() => {
  let mapInstance = null;
  let markersLayer = null;
  let userLocationLayer = null;
  let baseUrl = '';

  const STATUS_COLOR = {
    'Menunggu Verifikasi': '#d97706',
    'Diverifikasi': '#0284c7',
    'Sedang Diproses': '#7c3aed',
    'Selesai': '#16a34a',
    'Ditolak': '#dc2626'
  };

  function getColor(status) {
    return STATUS_COLOR[status] || '#1d4ed8';
  }

  function init(config = {}) {
    baseUrl = config.baseUrl || document.body.dataset.baseUrl || '';
    const containerId = config.containerId || 'laporJalanMap';
    const mapEl = document.getElementById(containerId);
    if (!mapEl || typeof L === 'undefined') return;

    const defaultCenter = config.center || [5.55463, 95.31715];
    const defaultZoom = config.zoom || 13;

    mapInstance = L.map(containerId).setView(defaultCenter, defaultZoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(mapInstance);

    markersLayer = L.layerGroup().addTo(mapInstance);
    userLocationLayer = L.layerGroup().addTo(mapInstance);

    const filterCategory = document.getElementById('filterCategory');
    const filterStatus = document.getElementById('filterStatus');
    const btnLocateMe = document.getElementById('btnLocateMe');

    const reloadMarkers = () => {
      const cat = filterCategory ? filterCategory.value : '';
      const st = filterStatus ? filterStatus.value : '';
      fetchMarkers(cat, st);
    };

    if (filterCategory) filterCategory.addEventListener('change', reloadMarkers);
    if (filterStatus) filterStatus.addEventListener('change', reloadMarkers);

    if (btnLocateMe) {
      btnLocateMe.addEventListener('click', locateUser);
    }

    if (Array.isArray(config.initialMarkers)) {
      renderMarkers(config.initialMarkers);
    } else {
      fetchMarkers('', '');
    }
  }

  async function fetchMarkers(category = '', status = '') {
    const params = new URLSearchParams();
    if (category) params.set('category', category);
    if (status) params.set('status', status);

    const endpoint = `${baseUrl}/api/map-markers.php` + (params.toString() ? `?${params.toString()}` : '');

    try {
      const resp = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
      if (!resp.ok) return;
      const json = await resp.json();
      const items = Array.isArray(json.data) ? json.data : (Array.isArray(json.markers) ? json.markers : []);
      renderMarkers(items);
    } catch (err) {
      console.error('Gagal memuat marker peta:', err);
    }
  }

  function renderMarkers(items) {
    if (!mapInstance || !markersLayer) return;
    markersLayer.clearLayers();

    const countBadge = document.getElementById('markerCountBadge');
    if (countBadge) {
      countBadge.textContent = `${items.length} Titik Laporan`;
    }

    if (!items.length) return;

    const bounds = [];

    items.forEach((item) => {
      const lat = parseFloat(item.latitude);
      const lng = parseFloat(item.longitude);
      if (Number.isNaN(lat) || Number.isNaN(lng)) return;

      bounds.push([lat, lng]);
      const color = getColor(item.status);

      const marker = L.circleMarker([lat, lng], {
        radius: 10,
        fillColor: color,
        color: '#ffffff',
        weight: 2.5,
        opacity: 1,
        fillOpacity: 0.92
      });

      const rawPhoto = (item.photo_path || 'assets/images/default-marker.svg').replace(/^\/+/, '');
      const photoUrl = `${baseUrl}/${rawPhoto}`;
      const title = LaporJalanUI.escapeHtml(item.title || 'Laporan Kerusakan');
      const category = LaporJalanUI.escapeHtml(item.category || '-');
      const status = LaporJalanUI.escapeHtml(item.status || '-');
      const address = LaporJalanUI.escapeHtml(item.address_text || '-');
      const desc = LaporJalanUI.escapeHtml(item.description || '');
      const note = item.admin_note ? `<div class="mt-1 small text-primary"><strong>Catatan:</strong> ${LaporJalanUI.escapeHtml(item.admin_note)}</div>` : '';

      const popupHtml = `
        <div style="min-width: 220px; max-width: 260px;">
          <img src="${photoUrl}" alt="${title}" style="width:100%;height:125px;object-fit:cover;border-radius:8px;margin-bottom:8px;">
          <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
            <span class="badge bg-light text-dark border" style="font-size:11px;">${category}</span>
            <span class="badge" style="background:${color};font-size:11px;">${status}</span>
          </div>
          <div class="fw-bold mb-1" style="font-size:14px;">${title}</div>
          <div class="text-muted mb-1" style="font-size:12px;"><i class="fa-solid fa-location-dot text-danger me-1"></i>${address}</div>
          ${desc ? `<div class="text-secondary" style="font-size:12px;">${desc}</div>` : ''}
          ${note}
        </div>
      `;

      marker.bindPopup(popupHtml);
      marker.addTo(markersLayer);
    });

    if (bounds.length > 0) {
      mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 15 });
    }
  }

  function locateUser() {
    if (!mapInstance || !userLocationLayer) return;
    if (!navigator.geolocation) {
      LaporJalanUI.notify('warning', 'Browser tidak mendukung fitur lokasi GPS.');
      return;
    }

    LaporJalanUI.showLoader('Mendeteksi lokasi Anda...');
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        LaporJalanUI.hideLoader();
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        userLocationLayer.clearLayers();

        const locMarker = L.circleMarker([lat, lng], {
          radius: 9,
          fillColor: '#2563eb',
          color: '#ffffff',
          weight: 3,
          fillOpacity: 1
        }).bindPopup('<strong>Lokasi Anda Saat Ini</strong>').addTo(userLocationLayer);

        mapInstance.setView([lat, lng], 16);
        locMarker.openPopup();
        LaporJalanUI.notify('success', 'Lokasi Anda berhasil ditampilkan di peta.');
      },
      () => {
        LaporJalanUI.hideLoader();
        LaporJalanUI.notify('warning', 'Tidak dapat mengakses lokasi GPS Anda.');
      },
      { enableHighAccuracy: true, timeout: 10000 }
    );
  }

  return { init, renderMarkers, fetchMarkers };
})();