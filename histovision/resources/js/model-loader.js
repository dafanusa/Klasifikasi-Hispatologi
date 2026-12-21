import { loadLayersModel } from '@tensorflow/tfjs-layers';

const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

export class ModelLoadError extends Error {}

async function request(url, description, read, progress) {
    let reason;
    for (let attempt = 1; attempt <= 3; attempt++) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(url, {
                signal: controller.signal,
                cache: attempt === 1 ? 'default' : 'reload',
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return await read(response);
        } catch (error) {
            reason = controller.signal.aborted ? 'waktu tunggu habis' : error.message;
            if (attempt < 3) {
                progress(`Mengulangi unduhan ${description} (${attempt + 1}/3)…`);
                await wait(1000 * attempt);
            }
        } finally {
            clearTimeout(timeout);
        }
    }
    throw new ModelLoadError(`Gagal memuat ${description} (${reason}). Tekan Analisis Citra untuk mencoba lagi.`);
}

export function readMetadata(base, progress) {
    return request(base + '/metadata.json', 'metadata model', res => res.json(), progress);
}

async function readShard(url, path, description, cache, progress) {
    // Exported filenames contain the first 20 hex digits of the SHA-256 digest.
    async function checked(response) {
        const bytes = await response.arrayBuffer();
        if (!bytes.byteLength) throw new Error('file kosong');
        if (self.crypto?.subtle) {
            const hash = await crypto.subtle.digest('SHA-256', bytes);
            const prefix = Array.from(new Uint8Array(hash, 0, 10), b => b.toString(16).padStart(2, '0')).join('');
            if (prefix + '.bin' !== path) throw new Error('isi file tidak sesuai');
        }
        return bytes;
    }
    if (cache) {
        try {
            const hit = await cache.match(url);
            if (hit) return await checked(hit);
        } catch {
            // An unavailable or corrupted cache must not block a fresh download.
        }
    }
    const bytes = await request(url, description, checked, progress);
    if (cache) await cache.put(url, new Response(bytes)).catch(() => {});
    return bytes;
}

export async function loadModel(base, name, size, progress) {
    const directory = base + '/' + name + '/';
    progress(`Membuka ${name}…`);
    const manifest = await request(directory + 'model.json', name, res => res.json(), progress);
    const [{ paths, weights }] = manifest.weightsManifest;
    let cache;
    try {
        cache = await caches.open('histovision-weights-v1');
    } catch {
        // Cache Storage is optional in private browsing and on insecure origins.
    }
    const buffers = [];
    let next = 0, loaded = 0;
    async function download() {
        while (next < paths.length) {
            const index = next++;
            const path = paths[index];
            const description = `${name} bagian ${index + 1}/${paths.length}`;
            buffers[index] = await readShard(directory + path, path, description, cache, progress);
            loaded += buffers[index].byteLength;
            progress(`Memuat ${name} · ${(loaded / 1e6).toFixed(1)} dari ${(size / 1e6).toFixed(1)} MB`);
        }
    }
    // Consume each response immediately instead of awaiting all 23 headers first.
    await Promise.all([download(), download()]);
    if (loaded !== size) throw new ModelLoadError(`Ukuran berkas ${name} tidak sesuai. Muat ulang halaman.`);
    progress(`Menyiapkan ${name}…`);
    return loadLayersModel({ load: async () => ({
        modelTopology: manifest.modelTopology, weightSpecs: weights, weightData: buffers,
    }) });
}
