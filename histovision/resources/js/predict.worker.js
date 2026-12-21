import * as tf from '@tensorflow/tfjs-core';
import { loadModel, ModelLoadError, readMetadata } from './model-loader';
import '@tensorflow/tfjs-backend-cpu';
import { setWasmPaths } from '@tensorflow/tfjs-backend-wasm';
import wasm from '@tensorflow/tfjs-backend-wasm/dist/tfjs-backend-wasm.wasm?url';
import simd from '@tensorflow/tfjs-backend-wasm/dist/tfjs-backend-wasm-simd.wasm?url';
import threaded from '@tensorflow/tfjs-backend-wasm/dist/tfjs-backend-wasm-threaded-simd.wasm?url';

setWasmPaths({
    'tfjs-backend-wasm.wasm': wasm,
    'tfjs-backend-wasm-simd.wasm': simd,
    'tfjs-backend-wasm-threaded-simd.wasm': threaded,
});

const models = new Map();
let metadata;
const progress = text => postMessage({ progress: text });

async function prepare(base, names) {
    if (!metadata) {
        if (!await tf.setBackend('wasm')) await tf.setBackend('cpu');
        metadata = await readMetadata(base, progress);
    }
    for (const name of names) {
        if (models.has(name)) continue;
        const model = await loadModel(base, name, metadata.sizes[name], progress);
        models.set(name, model);
    }
}

// Half-pixel bilinear sampling like tf.image.resize, without a full-size float tensor.
function resize({ data, width, height }, size) {
    const rgb = new Float32Array(size * size * 3);
    for (let y = 0; y < size; y++) {
        const sy = Math.max(0, (y + 0.5) * height / size - 0.5);
        const row = Math.floor(sy), dy = sy - row;
        for (let x = 0; x < size; x++) {
            const sx = Math.max(0, (x + 0.5) * width / size - 0.5);
            const col = Math.floor(sx), dx = sx - col;
            const left = (row * width + col) * 4;
            const right = left + (col + 1 < width ? 4 : 0);
            const next = row + 1 < height ? 4 * width : 0;
            for (let c = 0; c < 3; c++) {
                const top = data[left+c] * (1-dx) + data[right+c] * dx;
                const bottom = data[left+next+c] * (1-dx) + data[right+next+c] * dx;
                rgb[(y * size + x) * 3 + c] = top * (1-dy) + bottom * dy;
            }
        }
    }
    return rgb;
}

function predict(name, batch) {
    const input = name === 'ResNet50'
        ? tf.sub(tf.reverse(batch, [3]), [103.939, 116.779, 123.68])
        : tf.sub(tf.mul(batch, 1 / 127.5), 1);
    const model = models.get(name);
    const [features, scores] = model.predict(input);
    const kernel = model.getLayer('out').getWeights()[0];
    return { name, features, kernel, probabilities: Array.from(scores.dataSync()) };
}

function gradcam({ features, kernel, probabilities }, target, count, rgb) {
    // Exact gradient of GAP → Dense → softmax. Sum differences to avoid
    // cancellation when p(target) rounds to 1. Ensemble averages both outputs.
    const [, height, width, channels] = features.shape;
    const p = probabilities, weights = kernel.dataSync();
    const gradient = new Float32Array(channels);
    for (let k = 0; k < channels; k++) {
        const offset = k * p.length;
        let sum = 0;
        for (let j = 0; j < p.length; j++) {
            sum += p[j] * (weights[offset + target] - weights[offset + j]);
        }
        gradient[k] = p[target] * sum / (height * width * count);
    }
    const cam = tf.relu(tf.sum(tf.mul(features, gradient), 3, true));
    const { size, jet } = metadata;
    const map = tf.image.resizeBilinear(cam, [size, size], false, true);
    const low = tf.min(map).dataSync()[0], high = tf.max(map).dataSync()[0];
    if (!(high > low)) return null;
    const values = map.dataSync();
    const heatmap = new Uint8Array(rgb.length), overlay = new Uint8Array(rgb.length);
    for (let i = 0; i < values.length; i++) {
        const color = jet[Math.min(255, Math.floor(256 * (values[i] - low) / (high - low)))];
        for (let c = 0; c < 3; c++) {
            const j = 3 * i + c;
            heatmap[j] = color[c];
            overlay[j] = Math.round(0.6 * rgb[j] + 0.4 * color[c]);
        }
    }
    return { heatmap, overlay };
}

function classify(pixels, names, mode) {
    const { classes, labels, size } = metadata;
    const rgb = resize(pixels, size);
    const batch = tf.tensor4d(rgb, [1, size, size, 3]);
    const start = performance.now();
    const predictions = names.map(name => predict(name, batch));
    const values = classes.map((_, i) =>
        predictions.reduce((sum, item) => sum + item.probabilities[i], 0) / predictions.length);
    const ms = performance.now() - start;
    if (!values.every(Number.isFinite) || Math.abs(values.reduce((a, b) => a + b, 0) - 1) > 0.0001) {
        throw new Error('Invalid probabilities');
    }
    const index = values.indexOf(Math.max(...values)), winner = classes[index];
    const scores = Object.fromEntries(classes.map((key, i) => [key, values[i]]));
    const maps = Object.fromEntries(predictions.map(item =>
        [item.name, gradcam(item, index, names.length, rgb)]));
    return { labels, scores, winner, ms, mode, gradcam: { target: winner, size, input: new Uint8Array(rgb), maps } };
}

self.onmessage = async ({ data: { pixels, mode, base } }) => {
    const names = mode === 'Ensemble' ? ['ResNet50', 'MobileNetV2'] : [mode];
    let stage = 'menyiapkan model';
    try {
        await prepare(base, names);
        stage = 'menghitung prediksi dan Grad-CAM';
        progress('Menghitung prediksi dan Grad-CAM…');
        postMessage({ result: tf.tidy(() => classify(pixels, names, mode)) });
    } catch (error) {
        console.error(error);
        postMessage({ error: error instanceof ModelLoadError ? error.message
            : `Gagal ${stage} untuk ${mode}. Muat ulang halaman atau coba MobileNetV2.` });
    }
};
