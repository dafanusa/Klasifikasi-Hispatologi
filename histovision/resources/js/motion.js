const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

export function motionEnabled() {
    return !reduced.matches;
}

function setupLens(lens) {
    function zoom(active) {
        lens.setAttribute('aria-pressed', String(active));
        lens.title = active ? 'Kembali ke ukuran awal' : 'Perbesar sampel jaringan';
        lens.setAttribute('aria-label', lens.title);
    }

    function focus(event) {
        const box = lens.getBoundingClientRect();
        const position = (value, span) => Math.max(0, Math.min(100, value / span * 100)) + '%';
        lens.style.setProperty('--focus-x', position(event.clientX - box.left, box.width));
        lens.style.setProperty('--focus-y', position(event.clientY - box.top, box.height));
    }

    lens.addEventListener('pointermove', event => {
        if (event.pointerType === 'mouse' && lens.matches('[aria-pressed=true]')) focus(event);
    });
    lens.addEventListener('click', event => {
        if (event.detail) focus(event);
        else {
            lens.style.removeProperty('--focus-x');
            lens.style.removeProperty('--focus-y');
        }
        zoom(lens.getAttribute('aria-pressed') !== 'true');
    });
    lens.addEventListener('keydown', event => {
        if (event.key === 'Escape') zoom(false);
    });
}

// Project two strands around a common axis. Depth controls the bead size and opacity.
function strand(ctx, x, y, length, angle, phase, intensity) {
    ctx.save();
    ctx.translate(x, y);
    ctx.rotate(angle);
    const radius = length * 0.115;
    const step = length / 36;
    const colors = ['#0d9488', '#8b5cf6'];
    let previous = [];
    for (let i = 0; i <= 36; i++) {
        const t = i / 36;
        const theta = t * Math.PI * 3.6 + phase;
        const fade = Math.sin(t * Math.PI) * intensity;
        const offset = Math.cos(theta) * radius;
        const u = (t - 0.5) * length;
        const center = Math.sin(t * Math.PI * 2) * radius * 0.24;
        ctx.globalAlpha = fade * 0.57;
        ctx.strokeStyle = '#55a5bd';
        ctx.lineWidth = 1.2;
        ctx.beginPath();
        ctx.moveTo(u, center - offset);
        ctx.lineTo(u, center + offset);
        ctx.stroke();
        for (let j = 0; j < 2; j++) {
            const side = j ? 1 : -1;
            const depth = (1 + side * Math.sin(theta)) / 2;
            const v = center + side * offset;
            ctx.globalAlpha = fade * (0.35 + depth * 0.65);
            ctx.strokeStyle = ctx.fillStyle = colors[j];
            if (i > 0) {
                ctx.lineWidth = 1 + 1.7 * depth;
                ctx.beginPath();
                ctx.moveTo(u - step, previous[j]);
                ctx.lineTo(u, v);
                ctx.stroke();
            }
            ctx.beginPath();
            ctx.arc(u, v, step * (0.24 + 0.24 * depth), 0, 2 * Math.PI);
            ctx.fill();
            previous[j] = v;
        }
    }
    ctx.restore();
}

function setupHelix(canvas) {
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    const banner = canvas.closest('.cta');
    let frame, width, height, visible = false, phase = 0, last = 0;
    function draw() {
        ctx.clearRect(0, 0, width, height);
        if (banner) {
            strand(ctx, width * 0.61, height * 0.52, 420, -0.93, phase, 0.55);
        } else {
            const length = Math.min(460, width * 0.32);
            const margin = Math.max(0, (width - 690) * 0.24);
            strand(ctx, margin, height * 0.47, length, -0.8, phase, 0.47);
            strand(ctx, width - margin, height * 0.5, length, -0.8, phase + 2, 0.47);
        }
    }
    function tick(now) {
        if (now - last >= 1000 / 30) {
            phase += Math.min(now - last, 60) * 0.00072;
            last = now;
            draw();
        }
        frame = requestAnimationFrame(tick);
    }
    function update() {
        cancelAnimationFrame(frame);
        if (motionEnabled() && visible && !document.hidden) frame = requestAnimationFrame(tick);
    }
    new ResizeObserver(() => {
        const ratio = Math.min(window.devicePixelRatio, 2);
        width = canvas.clientWidth;
        height = canvas.clientHeight;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw();
    }).observe(canvas);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        update();
    }).observe(canvas);
    document.addEventListener('visibilitychange', update);
    reduced.addEventListener('change', update);
}

export function setupMotion() {
    const lens = document.querySelector('.lens');
    if (lens) setupLens(lens);
    if (!window.IntersectionObserver) return;

    const reveal = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('arrived');
            reveal.unobserve(entry.target);
        }
    });
    document.querySelectorAll('.stats > div, .step, .band .card, .cta, .figure, .content .card, .flow li')
        .forEach(element => reveal.observe(element));
    if (window.ResizeObserver) document.querySelectorAll('.helix').forEach(setupHelix);
}
