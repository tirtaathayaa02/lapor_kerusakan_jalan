const LaporJalanCharts = (() => {
  function drawBarChart(canvasId, labels, values, barColor = '#1d4ed8') {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const parent = canvas.parentElement;
    const width = parent ? Math.max(280, parent.clientWidth - 8) : 420;
    const height = 250;
    const dpr = window.devicePixelRatio || 1;

    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, width, height);

    const padLeft = 36;
    const padRight = 16;
    const padTop = 20;
    const padBottom = 46;
    const chartW = Math.max(60, width - padLeft - padRight);
    const chartH = Math.max(60, height - padTop - padBottom);

    const safeVals = Array.isArray(values) ? values.map((v) => Number(v) || 0) : [];
    const safeLabels = Array.isArray(labels) ? labels : [];
    const maxVal = Math.max(5, ...safeVals);

    ctx.strokeStyle = '#e2e8f0';
    ctx.lineWidth = 1;
    ctx.fillStyle = '#64748b';
    ctx.font = '11px Inter, sans-serif';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';

    const steps = 4;
    for (let i = 0; i <= steps; i++) {
      const y = padTop + chartH - (chartH * i) / steps;
      const tickVal = Math.round((maxVal * i) / steps);
      ctx.beginPath();
      ctx.moveTo(padLeft, y);
      ctx.lineTo(padLeft + chartW, y);
      ctx.stroke();
      ctx.fillText(String(tickVal), padLeft - 7, y);
    }

    const count = Math.max(1, safeVals.length);
    const slotW = chartW / count;
    const barW = Math.min(42, Math.max(14, slotW * 0.56));

    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';

    safeVals.forEach((val, idx) => {
      const barH = (val / maxVal) * chartH;
      const x = padLeft + idx * slotW + (slotW - barW) / 2;
      const y = padTop + chartH - barH;

      ctx.fillStyle = barColor;
      ctx.beginPath();
      if (typeof ctx.roundRect === 'function') {
        ctx.roundRect(x, y, barW, barH, [6, 6, 0, 0]);
      } else {
        ctx.rect(x, y, barW, barH);
      }
      ctx.fill();

      if (val > 0) {
        ctx.fillStyle = '#0f172a';
        ctx.font = '600 11px Inter, sans-serif';
        ctx.fillText(String(val), x + barW / 2, Math.max(4, y - 14));
      }

      const rawLabel = String(safeLabels[idx] || '');
      const shortLabel = rawLabel.length > 11 ? rawLabel.slice(0, 10) + '..' : rawLabel;
      ctx.fillStyle = '#475569';
      ctx.font = '11px Inter, sans-serif';
      ctx.fillText(shortLabel, x + barW / 2, padTop + chartH + 8);
    });
  }

  function init(config = {}) {
    const monthly = config.monthly || { labels: [], values: [] };
    const categories = config.categories || { labels: [], values: [] };

    const renderAll = () => {
      drawBarChart('monthlyChartCanvas', monthly.labels, monthly.values, '#1d4ed8');
      drawBarChart('categoryChartCanvas', categories.labels, categories.values, '#0284c7');
    };

    renderAll();

    let resizeTimer = null;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(renderAll, 150);
    });
  }

  return { init };
})();