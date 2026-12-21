import { setupGradcam, appendGradcamPage } from './gradcam';
import { analyze } from './browser-inference';

const get = id => document.getElementById(id);
const percent = value => (value * 100).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '%';
const duration = ms => ms.toLocaleString('id-ID', {maximumFractionDigits: 2}) + ' ms';

async function isStaticImage(file) {
    const bytes = new DataView(await file.arrayBuffer());
    if (bytes.byteLength < 8) return false;
    if (file.type === 'image/jpeg') return bytes.getUint16(0) === 0xffd8 && bytes.getUint8(2) === 0xff;
    if (bytes.getUint32(0) !== 0x89504e47 || bytes.getUint32(4) !== 0x0d0a1a0a) return false;
    // Animated PNGs have an acTL chunk before the first IDAT.
    for (let i = 8; i + 12 <= bytes.byteLength; i += bytes.getUint32(i) + 12) {
        const type = bytes.getUint32(i + 4);
        if (type === 0x6163544c) return false;
        if (type === 0x49444154) return true;
    }
    return false;
}

export function setupAnalysis() {
    const gradcam = setupGradcam();
    const form = get('analysis');
    const fieldset = form.querySelector('fieldset');
    const submit = form.querySelector('[type="submit"]');
    const fileInput = get('image');
    const drop = get('drop');
    const error = get('error');
    let file, preview, prediction;
    let version = 0;

    function state(name) {
        for (const id of ['empty','loading','result']) get(id).hidden = name !== id;
        if (name === 'loading') get('scan-photo').src = preview;
        else get('scan-photo').removeAttribute('src');
        fieldset.disabled = name === 'loading';
        error.hidden = true;
        if (name !== 'result') {
            prediction = null;
            gradcam.reset();
        }
    }
    function clear() {
        version++;
        state('empty');
        if (preview) URL.revokeObjectURL(preview);
        file = preview = null;
        fileInput.value = '';
        get('photo').removeAttribute('src');
        get('selection').hidden = true;
        get('prompt').hidden = false;
        submit.disabled = true;
    }
    function fail(message) {
        error.textContent = message;
        error.hidden = false;
        error.scrollIntoView({block: 'nearest'});
    }
    async function selectFile(source) {
        if (fieldset.disabled) return;
        clear();
        const current = version;
        try {
            const candidate = await source;
            if (version !== current) return;
            if (!['image/jpeg','image/png'].includes(candidate?.type)) return fail('Pilih satu citra JPEG atau PNG.');
            if (candidate.size > 5 * 1024 ** 2) return fail('Ukuran maksimum 5 MB.');
            const valid = await isStaticImage(candidate);
            if (version !== current) return;
            if (!valid) return fail('Gunakan berkas JPEG atau PNG statis yang valid.');
            const photo = get('photo');
            preview = URL.createObjectURL(candidate);
            photo.src = preview;
            await photo.decode();
            if (version !== current) return;
            if (Math.max(photo.naturalHeight, photo.naturalWidth) > 4096) {
                clear();
                return fail('Panjang tiap sisi maksimal 4.096 piksel.');
            }
            file = candidate;
            get('filename').textContent = file.name;
            get('size').textContent = (file.size / 1024).toFixed(1) + ' KB · ' + photo.naturalWidth + ' × ' + photo.naturalHeight + ' px';
            get('selection').hidden = false;
            get('prompt').hidden = true;
            submit.disabled = false;
        } catch {
            if (version !== current) return;
            clear();
            fail('Citra gagal dibaca. Silakan pilih berkas lain.');
        }
    }

    document.querySelectorAll('[data-pick]').forEach(button => button.onclick = () => fileInput.click());
    fileInput.onchange = () => { if (fileInput.files.length) selectFile(fileInput.files[0]); };
    get('remove').onclick = clear;
    const model = get('model');
    const base = form.dataset.modelBase;
    function updateSize() {
        if (!base) return;
        const sizes = { ResNet50: 94, MobileNetV2: 9, Ensemble: 103 };
        get('model-size').textContent = 'Unduhan pertama sekitar ' + sizes[model.value] + ' MB. MobileNetV2 paling ringan.';
    }
    updateSize();
    model.onchange = () => { state('empty'); updateSize(); };
    document.querySelectorAll('[data-sample]').forEach(button => {
        button.onclick = () => selectFile(fetch(button.firstElementChild.src, {headers: {Accept: 'image/jpeg'}}).then(async response => {
            if (!response.ok) throw new Error();
            return new File([await response.blob()], button.title, {type: 'image/jpeg'});
        }));
    });
    drop.ondragover = event => {
        event.preventDefault();
        if (!fieldset.disabled) drop.classList.add('dragging');
    };
    drop.ondragleave = () => drop.classList.remove('dragging');
    drop.ondrop = event => {
        event.preventDefault();
        drop.classList.remove('dragging');
        const files = event.dataTransfer.files;
        selectFile(files.length === 1 ? files[0] : null);
    };

    function render(data) {
        prediction = data;
        get('winner').textContent = data.labels[data.winner];
        get('confidence').textContent = percent(data.scores[data.winner]);
        get('used').textContent = 'Model · ' + data.mode;
        get('time').textContent = 'Inferensi · ' + duration(data.ms);
        gradcam.render(data);
        const bars = get('bars');
        bars.replaceChildren();
        for (const [code, value] of Object.entries(data.scores)) {
            const row = document.createElement('div');
            row.className = 'score';
            const label = document.createElement('span');
            label.textContent = data.labels[code];
            const score = document.createElement('strong');
            score.textContent = percent(value);
            const bar = document.createElement('progress');
            bar.value = value;
            bar.setAttribute('aria-label', data.labels[code]);
            row.append(label, score, bar);
            bars.append(row);
        }
        state('result');
    }

    form.onsubmit = async event => {
        event.preventDefault();
        if (!file || fieldset.disabled) return;
        const body = base ? null : new FormData(form);
        body?.set('image', file);
        state('loading');
        const output = get('output');
        if (window.innerWidth < 1024 || output.getBoundingClientRect().top < 20) {
            output.scrollIntoView({block: 'start'});
        }
        if (base) {
            const status = text => { get('analysis-status').textContent = text; };
            status('Menyiapkan TensorFlow.js…');
            try {
                render(await analyze(get('photo'), model.value, base, status));
            } catch (error) {
                state('empty');
                fail(error.message || 'Analisis di browser gagal.');
            }
            return;
        }
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(form.action, {method: 'POST', body, headers: {Accept: 'application/json'}, signal: controller.signal});
            const data = await response.json();
            if (!response.ok) {
                state('empty');
                const messages = {419: 'Sesi berakhir. Muat ulang halaman.', 429: 'Terlalu banyak permintaan. Coba lagi dalam satu menit.'};
                return fail(messages[response.status] || data.message || 'Analisis gagal. Silakan coba lagi.');
            }
            render(data);
        } catch {
            state('empty');
            fail('Layanan analisis tidak merespons. Periksa koneksi dan coba lagi.');
        } finally {
            clearTimeout(timeout);
        }
    };
    get('repeat').onclick = () => form.requestSubmit();
    get('pdf').onclick = async () => {
        get('pdf').disabled = true;
        try {
            await downloadReport(prediction, get('include-cam').checked);
        } catch {
            fail('PDF tidak dapat dibuat. Silakan coba lagi.');
        } finally {
            get('pdf').disabled = false;
        }
    };
}

async function downloadReport(data, includeCam) {
    const { PDFDocument, StandardFonts, rgb } = await import('pdf-lib');
    const pdf = await PDFDocument.create();
    const page = pdf.addPage([595, 842]);
    const bold = await pdf.embedFont(StandardFonts.HelveticaBold);
    const regular = await pdf.embedFont(StandardFonts.Helvetica);
    const ink = rgb(0.06,0.09,0.17);
    const teal = rgb(0.05,0.47,0.44);
    function line(text, y, size=12, font=regular, color=ink, x=48) {
        page.drawText(text, {x, y, size, font, color});
    }
    line('HistoVision AI', 770, 23, bold, teal);
    line('Laporan klasifikasi citra histopatologi', 735, 17, bold);
    line('Model: ' + data.mode + '    |    Waktu inferensi: ' + duration(data.ms), 694);
    line('Kelas prediksi', 628, 12, bold, teal);
    line(data.labels[data.winner], 598, 18, bold);
    line('Skor keyakinan: ' + percent(data.scores[data.winner]), 572);
    line('Probabilitas per kelas', 515, 14, bold);
    Object.entries(data.scores).forEach(([key, score], index) => {
        const y = 480 - index * 58;
        line(data.labels[key], y);
        line(percent(score), y, 12, bold, teal, 490);
        page.drawRectangle({ x:48, y:y-17, width:495, height:5, color:rgb(0.9,0.94,0.95) });
        page.drawRectangle({ x:48, y:y-17, width:495*score, height:5, color:teal });
    });
    line('Hanya untuk penelitian dan edukasi.', 130, 11, bold);
    line('Hasil klasifikasi tidak menggantikan diagnosis tenaga medis profesional.', 110, 11);
    if (includeCam && data.gradcam) {
        await appendGradcamPage(pdf, data, { bold, regular, ink, teal });
    }
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([await pdf.save()], {type:'application/pdf'}));
    link.download = 'HistoVision-' + data.mode + '.pdf';
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
}
