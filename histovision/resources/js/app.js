import {
    createIcons, ArrowRight, BrainCircuit, ChartColumn, ChartNoAxesCombined, ClipboardCheck,
    CloudUpload, Combine, Cpu, Database, Download, ExternalLink, Image, ImageUp, Layers,
    Maximize2, Menu, Microscope, Network, RotateCcw, Scan, ScanLine, ShieldCheck,
    SlidersHorizontal, Sparkles, Target, Trash2, X, ZoomIn, ZoomOut,
} from 'lucide';
import { setupAnalysis } from './analysis';
import { motionEnabled, setupMotion } from './motion';

createIcons({ icons: {
    ArrowRight, BrainCircuit, ChartColumn, ChartNoAxesCombined, ClipboardCheck, CloudUpload,
    Combine, Cpu, Database, Download, ExternalLink, Image, ImageUp, Layers, Maximize2, Menu,
    Microscope, Network, RotateCcw, Scan, ScanLine, ShieldCheck, SlidersHorizontal, Sparkles,
    Target, Trash2, X, ZoomIn, ZoomOut,
}, attrs: { 'aria-hidden': 'true', 'stroke-width': 1.9 } });

const menu = document.querySelector('#menu');
const nav = document.querySelector('#nav');
function toggleMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('open', open);
}
menu.onclick = () => toggleMenu(!nav.classList.contains('open'));
document.addEventListener('click', e => {
    if (!menu.contains(e.target) && !nav.contains(e.target)) toggleMenu(false);
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') toggleMenu(false);
});

if (document.querySelector('#analysis')) setupAnalysis();
setupMotion();

const viewer = document.querySelector('#viewer');
if (viewer) {
    const img = viewer.querySelector('img');
    const save = viewer.querySelector('a');
    document.querySelectorAll('[data-zoom]').forEach(button => {
        button.onclick = () => {
            const original = button.querySelector('img');
            img.src = save.href = original.src;
            save.download = button.closest('article').querySelector('a').download;
            viewer.querySelector('h3').textContent = img.alt = original.alt;
            img.classList.remove('magnified');
            viewer.showModal();
            img.parentElement.scrollTo(0, 0);
        };
    });
    viewer.querySelector('[data-magnify]').onclick = img.onclick = () => img.classList.toggle('magnified');
    viewer.onclick = e => { if (e.target === viewer) viewer.close(); };
    document.querySelectorAll('[data-filter]').forEach(button => {
        button.onclick = () => {
            document.querySelectorAll('[data-filter]').forEach(other => other.setAttribute('aria-pressed', String(button === other)));
            const filter = button.dataset.filter;
            document.querySelectorAll('[data-category]').forEach(card => {
                card.hidden = filter !== 'Semua' && card.dataset.category !== filter;
            });
        };
    });
}

const report = document.querySelector('#report');
if (report) {
    report.onchange = () => document.querySelectorAll('[data-report]').forEach(table => {
        table.hidden = table.dataset.report !== report.value;
    });
    // Support is identical for each model because the test split is shared.
    const rows = Array.from(document.querySelector('[data-report]').tBodies[0].rows);
    import('chart.js/auto').then(({ default: Chart }) => new Chart(document.querySelector('#chart'), {
        type: 'doughnut',
        data: {
            labels: rows.map(row => row.cells[0].textContent),
            datasets: [{ data: rows.map(row => Number(row.cells[4].textContent)), backgroundColor: ['#0d9488','#5eead4','#8b5cf6','#c4b5fd','#3b82f6'] }],
        },
        options: {
            animation: motionEnabled() ? {duration: 650} : false,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: {
                title: { display: true, text: 'Jumlah citra uji per kelas', color: '#0f172a', font: {size: 14} },
                legend: { position: 'bottom', labels: { usePointStyle: true, boxHeight: 8, boxWidth: 8 } },
            },
        },
    }));
}
