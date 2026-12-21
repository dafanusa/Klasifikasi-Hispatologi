let worker;

function png(rgb, size) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const ctx = canvas.getContext('2d');
    const image = ctx.createImageData(size, size);
    for (let i = 0, j = 0; i < rgb.length; i += 3, j += 4) {
        image.data[j] = rgb[i];
        image.data[j + 1] = rgb[i + 1];
        image.data[j + 2] = rgb[i + 2];
        image.data[j + 3] = 255;
    }
    ctx.putImageData(image, 0, 0);
    return canvas.toDataURL('image/png').split(',')[1];
}

export function analyze(photo, mode, base, progress) {
    const canvas = document.createElement('canvas');
    canvas.width = photo.naturalWidth;
    canvas.height = photo.naturalHeight;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(photo, 0, 0);
    const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
    canvas.width = canvas.height = 0;
    worker ??= new Worker(new URL('./predict.worker.js', import.meta.url), { type: 'module' });
    return new Promise((resolve, reject) => {
        let timeout;
        function watchProgress() {
            clearTimeout(timeout);
            timeout = setTimeout(() => stop('Waktu tunggu habis. Coba MobileNetV2 atau periksa koneksi.'), 120000);
        }
        watchProgress();
        function stop(message) {
            clearTimeout(timeout);
            worker.terminate();
            worker = null;
            reject(new Error(message));
        }
        worker.onerror = () => stop('TensorFlow.js gagal dimuat. Muat ulang halaman atau coba browser terbaru.');
        worker.onmessage = ({ data }) => {
            if (data.progress) {
                watchProgress();
                return progress(data.progress);
            }
            if (data.error) return stop(data.error);
            clearTimeout(timeout);
            resolve(data.result);
        };
        worker.postMessage({ pixels, mode, base }, [pixels.data.buffer]);
    }).then(result => {
        const cam = result.gradcam;
        cam.input = png(cam.input, cam.size);
        for (const map of Object.values(cam.maps)) {
            if (map) {
                map.heatmap = png(map.heatmap, cam.size);
                map.overlay = png(map.overlay, cam.size);
            }
        }
        return result;
    });
}
