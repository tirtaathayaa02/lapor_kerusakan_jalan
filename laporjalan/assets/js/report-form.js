document.addEventListener('DOMContentLoaded', () => {
  const photoInput = document.getElementById('photo');
  const previewWrapper = document.getElementById('photoPreviewWrapper');
  const previewImg = document.getElementById('photoPreviewImg');
  const btnGetGps = document.getElementById('btnGetGps');
  const latInput = document.getElementById('latitude');
  const lngInput = document.getElementById('longitude');
  const addressInput = document.getElementById('address_text');
  const gpsAlert = document.getElementById('gpsStatusAlert');
  const reportForm = document.getElementById('reportForm');

  let lastNominatimCall = 0;

  function showGpsStatus(type, text) {
    if (!gpsAlert) return;
    gpsAlert.className = `alert alert-${type} py-2 px-3 small mb-3`;
    gpsAlert.textContent = text;
    gpsAlert.classList.remove('d-none');
  }

  if (photoInput && previewWrapper && previewImg) {
    photoInput.addEventListener('change', () => {
      const file = photoInput.files && photoInput.files[0];
      if (!file) {
        previewWrapper.classList.add('d-none');
        previewImg.removeAttribute('src');
        return;
      }

      const allowed = ['image/jpeg', 'image/png'];
      if (!allowed.includes(file.type)) {
        LaporJalanUI.notify('danger', 'Format foto harus JPG, JPEG, atau PNG.');
        photoInput.value = '';
        previewWrapper.classList.add('d-none');
        return;
      }

      if (file.size > 5 * 1024 * 1024) {
        LaporJalanUI.notify('danger', 'Ukuran foto maksimal 5 MB.');
        photoInput.value = '';
        previewWrapper.classList.add('d-none');
        return;
      }

      const reader = new FileReader();
      reader.onload = (e) => {
        previewImg.src = e.target.result;
        previewWrapper.classList.remove('d-none');
      };
      reader.readAsDataURL(file);
    });
  }

  async function reverseGeocodeNominatim(lat, lng) {
    const now = Date.now();
    // Patuhi kebijakan penggunaan Nominatim (jeda minimal 1.1 detik antar permintaan)
    if (now - lastNominatimCall < 1100) {
      return null;
    }
    lastNominatimCall = now;

    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=id`;
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 7000);

    try {
      const resp = await fetch(url, {
        headers: { 'Accept': 'application/json' },
        signal: controller.signal
      });
      clearTimeout(timer);
      if (!resp.ok) return null;
      const data = await resp.json();
      return data && data.display_name ? data.display_name : null;
    } catch (_) {
      clearTimeout(timer);
      return null;
    }
  }

  if (btnGetGps && latInput && lngInput) {
    btnGetGps.addEventListener('click', () => {
      if (!navigator.geolocation) {
        showGpsStatus('warning', 'Browser tidak mendukung Geolocation. Silakan isi latitude, longitude, dan alamat secara manual.');
        return;
      }

      btnGetGps.disabled = true;
      const originalHtml = btnGetGps.innerHTML;
      btnGetGps.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengambil GPS...';
      showGpsStatus('info', 'Sedang meminta koordinat GPS dari perangkat...');

      navigator.geolocation.getCurrentPosition(
        async (pos) => {
          const lat = Number(pos.coords.latitude).toFixed(8);
          const lng = Number(pos.coords.longitude).toFixed(8);
          latInput.value = lat;
          lngInput.value = lng;

          showGpsStatus('info', `Koordinat ditemukan (${lat}, ${lng}). Mencari nama alamat via Nominatim...`);
          const addr = await reverseGeocodeNominatim(lat, lng);

          if (addr && addressInput && addressInput.value.trim() === '') {
            addressInput.value = addr;
          }

          if (addr) {
            showGpsStatus('success', 'Koordinat GPS dan alamat berhasil diisi otomatis. Anda tetap dapat menyesuaikannya.');
          } else {
            showGpsStatus('warning', 'Koordinat GPS tersimpan, namun alamat otomatis belum tersedia. Silakan ketik alamat jalan secara manual.');
          }

          btnGetGps.disabled = false;
          btnGetGps.innerHTML = originalHtml;
        },
        (err) => {
          let msg = 'Gagal mengambil lokasi GPS. ';
          if (err.code === 1) msg += 'Izin lokasi ditolak di browser.';
          else if (err.code === 2) msg += 'Sinyal GPS/lokasi tidak tersedia.';
          else if (err.code === 3) msg += 'Waktu permintaan GPS habis.';
          msg += ' Isi koordinat & alamat secara manual.';

          showGpsStatus('warning', msg);
          btnGetGps.disabled = false;
          btnGetGps.innerHTML = originalHtml;
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
      );
    });
  }

  if (reportForm) {
    reportForm.addEventListener('submit', () => {
      LaporJalanUI.showLoader('Mengunggah foto & menyimpan laporan...');
    });
  }
});