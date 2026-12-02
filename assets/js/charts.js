// Lightweight responsive Canvas Area Chart renderer (zero external dependencies)
window.renderCoinzaAreaChart = function (canvasId, labels, values, prefix) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || !Array.isArray(values) || values.length === 0) return;

  function draw() {
    const parent = canvas.parentElement;
    const width = Math.max(220, parent ? parent.clientWidth : 640);
    const height = parseInt(canvas.dataset.height || '250', 10);
    const dpr = window.devicePixelRatio || 1;
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = '100%';
    canvas.style.maxWidth = '100%';
    canvas.style.display = 'block';
    canvas.style.height = height + 'px';

    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);

    const styles = getComputedStyle(document.documentElement);
    const accent = styles.getPropertyValue('--accent').trim() || '#029e07';
    const textMuted = styles.getPropertyValue('--text-soft').trim() || '#64748b';
    const border = styles.getPropertyValue('--border').trim() || 'rgba(148,163,184,0.2)';

    const padL = 52, padR = 14, padT = 18, padB = 30;
    const chartW = Math.max(40, width - padL - padR);
    const chartH = Math.max(40, height - padT - padB);

    const minVal = Math.min(...values) * 0.96;
    const maxVal = Math.max(...values) * 1.03 || 100;
    const span = Math.max(1, maxVal - minVal);

    ctx.font = '600 11px Inter, sans-serif';
    ctx.fillStyle = textMuted;
    ctx.strokeStyle = border;
    ctx.lineWidth = 1;

    for (let i = 0; i <= 4; i++) {
      const y = padT + (chartH / 4) * i;
      ctx.beginPath();
      ctx.setLineDash([4, 4]);
      ctx.moveTo(padL, y);
      ctx.lineTo(width - padR, y);
      ctx.stroke();
      ctx.setLineDash([]);

      const val = maxVal - (span / 4) * i;
      const lbl = (prefix || '$') + (val >= 1000 ? (val / 1000).toFixed(1) + 'k' : val.toFixed(0));
      ctx.fillText(lbl, 4, y + 4);
    }

    const pts = values.map((v, idx) => {
      const x = padL + (values.length === 1 ? chartW / 2 : (idx / (values.length - 1)) * chartW);
      const y = padT + chartH - ((v - minVal) / span) * chartH;
      return { x, y, v, label: labels[idx] || '' };
    });

    const grad = ctx.createLinearGradient(0, padT, 0, padT + chartH);
    grad.addColorStop(0, 'rgba(34, 197, 94, 0.34)');
    grad.addColorStop(1, 'rgba(2, 158, 7, 0.0)');

    ctx.beginPath();
    ctx.moveTo(pts[0].x, padT + chartH);
    pts.forEach((p, idx) => {
      if (idx === 0) ctx.lineTo(p.x, p.y);
      else {
        const prev = pts[idx - 1];
        const cx = (prev.x + p.x) / 2;
        ctx.bezierCurveTo(cx, prev.y, cx, p.y, p.x, p.y);
      }
    });
    ctx.lineTo(pts[pts.length - 1].x, padT + chartH);
    ctx.closePath();
    ctx.fillStyle = grad;
    ctx.fill();

    ctx.beginPath();
    pts.forEach((p, idx) => {
      if (idx === 0) ctx.moveTo(p.x, p.y);
      else {
        const prev = pts[idx - 1];
        const cx = (prev.x + p.x) / 2;
        ctx.bezierCurveTo(cx, prev.y, cx, p.y, p.x, p.y);
      }
    });
    ctx.strokeStyle = accent;
    ctx.lineWidth = 2.8;
    ctx.stroke();

    const step = Math.max(1, Math.ceil(pts.length / (width < 420 ? 4 : 7)));
    pts.forEach((p, idx) => {
      ctx.beginPath();
      ctx.arc(p.x, p.y, 3.5, 0, Math.PI * 2);
      ctx.fillStyle = accent;
      ctx.fill();

      if (idx % step === 0 || idx === pts.length - 1) {
        ctx.fillStyle = textMuted;
        ctx.textAlign = 'center';
        ctx.fillText(p.label, p.x, height - 8);
      }
    });
    ctx.textAlign = 'left';
  }

  draw();
  window.addEventListener('resize', draw);
  if ('ResizeObserver' in window && canvas.parentElement) {
    new ResizeObserver(draw).observe(canvas.parentElement);
  }
  new MutationObserver(draw).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
};
