const get = id => document.getElementById(id);
const pngUrl = encoded => 'data:image/png;base64,' + encoded;

export function setupGradcam() {
    const dialog = get('cam-dialog');
    const models = get('cam-models');
    const images = document.querySelectorAll('[data-cam]');
    const views = document.querySelectorAll('[data-view]');
    let model;

    function enlarge(key) {
        const image = document.querySelector('[data-cam="' + key + '"] img');
        get('cam-large').src = get('cam-download').href = image.src;
        get('cam-large').alt = image.alt;
        get('cam-heading').textContent = 'Grad-CAM · ' + model;
        get('cam-download').download = 'HistoVision-' + model + '-' + key + '.png';
        views.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.view === key)));
        if (!dialog.open) dialog.showModal();
    }
    images.forEach(button => button.onclick = () => enlarge(button.dataset.cam));
    views.forEach(button => button.onclick = () => enlarge(button.dataset.view));
    get('cam-close').onclick = () => dialog.close();
    dialog.onclick = event => { if (event.target === dialog) dialog.close(); };

    function reset() {
        dialog.close();
        models.replaceChildren();
        models.hidden = get('cam-visuals').hidden = get('cam-export').hidden = true;
        get('include-cam').checked = false;
        images.forEach(button => button.querySelector('img').removeAttribute('src'));
        get('cam-large').removeAttribute('src');
        get('cam-download').removeAttribute('href');
        get('cam-target').textContent = '';
    }

    function render(data) {
        const cam = data.gradcam;
        const message = get('cam-message');
        if (!cam) {
            message.hidden = false;
            message.textContent = 'Peta Grad-CAM belum tersedia. Pastikan layanan Python sudah diperbarui.';
            return;
        }
        const names = Object.keys(cam.maps);
        get('cam-target').textContent = data.labels[cam.target];
        models.hidden = names.length < 2;
        const first = names.find(name => cam.maps[name]);
        get('cam-export').hidden = !first;

        function select(name) {
            model = name;
            const map = cam.maps[name];
            for (const button of models.children) {
                button.setAttribute('aria-pressed', String(button.textContent === name));
            }
            get('cam-visuals').hidden = !map;
            message.hidden = Boolean(map);
            if (!map) {
                message.textContent = 'Tidak ada pola aktivasi positif yang dapat ditampilkan untuk ' + name + ' pada kelas ini.';
                return;
            }
            images.forEach(button => {
                const key = button.dataset.cam;
                button.querySelector('img').src = pngUrl(key === 'input' ? cam.input : map[key]);
            });
        }
        for (const name of names) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = name;
            button.onclick = () => select(name);
            models.append(button);
        }
        select(first || names[0]);
    }
    return { render, reset };
}

export async function appendGradcamPage(pdf, data, { bold, regular, ink, teal }) {
    const page = pdf.addPage([595, 842]);
    const { input, maps, target } = data.gradcam;
    const line = (text, y, size = 12, font = regular, color = ink, x = 48) =>
        page.drawText(text, { x, y, size, font, color });
    line('HistoVision AI', 780, 23, bold, teal);
    line('Grad-CAM · ' + data.mode, 745, 17, bold);
    line('Kelas prediksi: ' + data.labels[target], 717);
    const original = await pdf.embedPng(input);
    let y = 665;
    for (const [name, map] of Object.entries(maps)) {
        line(name, y, 14, bold, teal);
        if (map) {
            const pictures = [original, await pdf.embedPng(map.heatmap), await pdf.embedPng(map.overlay)];
            pictures.forEach((picture, index) => {
                const x = 48 + index * 170;
                page.drawImage(picture, { x, y: y - 174, width: 156, height: 156 });
                line(['Citra input', 'Peta panas', 'Gabungan'][index], y - 192, 11, regular, ink, x);
            });
        } else {
            line('Tidak ada pola aktivasi positif yang dapat ditampilkan.', y - 36);
        }
        y -= 245;
    }
    line('Warna hangat menunjukkan kontribusi positif yang lebih kuat untuk kelas prediksi.', 152, 11);
    line('Skala relatif pada setiap peta. Grad-CAM tidak menentukan batas kelainan.', 135, 11);
    line('Hanya untuk penelitian dan edukasi.', 85, 11, bold);
    line('Hasil klasifikasi tidak menggantikan diagnosis tenaga medis profesional.', 66, 11);
}
