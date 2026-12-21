"""In-memory inference using the evaluation pipeline from notebook §4.4."""
import base64
import json
import logging
import os
import secrets
import zipfile
from contextlib import asynccontextmanager
from io import BytesIO
from pathlib import Path
from threading import Lock
from time import perf_counter
from typing import Literal

import numpy as np
import tensorflow as tf
from fastapi import FastAPI, HTTPException, Request
from matplotlib import colormaps
from PIL import Image
from starlette.concurrency import run_in_threadpool

MODELS = Path(__file__).resolve().parents[2] / "models"
META = json.loads((MODELS / "class_names.json").read_text(encoding="utf-8"))
SIZE = META["img_size"]
CLASSES = META["classes"]
LAST_CONV = {"ResNet50": "conv5_block3_out", "MobileNetV2": "out_relu"}
LIMIT = 5 * 1024 * 1024
lock = Lock()


@tf.keras.utils.register_keras_serializable(package="uap")
class ResNetPreprocess(tf.keras.layers.Layer):
    def call(self, x):
        return tf.keras.applications.resnet50.preprocess_input(x)


def load_model(path):
    try:
        return tf.keras.models.load_model(path, compile=False)
    except TypeError as error:
        # Keras 3.12 (Python 3.10) cannot read this unused 3.13 Dense option.
        if "quantization_config" not in str(error):
            raise
        with zipfile.ZipFile(path) as archive:
            config = json.loads(archive.read("config.json"))
        dense = config["config"]["layers"][-1]
        if dense["class_name"] != "Dense" or dense["config"].get("quantization_config") is not None:
            raise
        del dense["config"]["quantization_config"]
        config.pop("compile_config", None)
        model = tf.keras.models.model_from_json(json.dumps(config))
        model.load_weights(path)
        return model


@asynccontextmanager
async def lifespan(app: FastAPI):
    app.state.api_key = os.getenv("INFERENCE_API_KEY", "")
    hosted = os.getenv("REQUIRE_API_KEY") == "1" or os.getenv("SPACE_ID")
    if hosted and len(app.state.api_key) < 32:
        raise RuntimeError("Set the INFERENCE_API_KEY secret before starting the Space.")
    app.state.models = {}
    for name in LAST_CONV:
        try:
            model = load_model(MODELS / f"{name}.keras")
            if (model.input_shape != (None, SIZE, SIZE, 3)
                    or model.output_shape != (None, len(CLASSES)) or model.name != name):
                raise ValueError("Model tidak sesuai dengan metadata")
            if model.get_layer("backbone").layers[-1].name != LAST_CONV[name]:
                raise ValueError("Lapisan keluaran backbone tidak sesuai dengan notebook")
            app.state.models[name] = model
        except Exception:
            logging.exception("Gagal memuat %s", name)
    if hosted and len(app.state.models) != len(LAST_CONV):
        raise RuntimeError("Both .keras models must be available in the Space.")
    yield
    app.state.models.clear()


app = FastAPI(lifespan=lifespan, docs_url=None, redoc_url=None)


@app.get("/")
@app.get("/health")
def health():
    return {"models": list(app.state.models), "gradcam": True}


def preprocess(raw):
    try:
        with Image.open(BytesIO(raw), formats=("JPEG", "PNG")) as image:
            if max(image.size) > 4096 or getattr(image, "is_animated", False):
                raise ValueError
            image.verify()
        image = tf.image.decode_image(raw, channels=3, expand_animations=False)
        # Both .keras files already include their own preprocessing layer.
        return tf.image.resize(image, (SIZE, SIZE))[None]
    except (ValueError, OSError, SyntaxError, Image.DecompressionBombError,
            tf.errors.InvalidArgumentError) as error:
        raise HTTPException(422, "Citra tidak valid.") from error


def png(pixels):
    encoded = tf.io.encode_png(tf.convert_to_tensor(pixels, dtype=tf.uint8)).numpy()
    return base64.b64encode(encoded).decode("ascii")


def heatmap_images(features, gradients, image):
    """Notebook §10: Grad-CAM, jet colors scaled per map, and 40% overlay."""
    if gradients is None:
        return None
    weights = tf.reduce_mean(gradients, axis=(0, 1, 2))
    cam = tf.nn.relu(tf.reduce_sum(features[0] * weights, axis=-1))
    cam = cam / (tf.reduce_max(cam) + 1e-8)
    cam = tf.image.resize(cam[..., None], (SIZE, SIZE)).numpy()[..., 0]
    # Match imshow's per-image range. A constant field cannot localize features.
    if not np.isfinite(cam).all() or cam.max() == cam.min():
        return None
    normalized = (cam - cam.min()) / np.ptp(cam)
    heatmap = colormaps["jet"](normalized, bytes=True)[..., :3]
    overlay = np.rint(0.6 * image + 0.4 * heatmap).astype(np.uint8)
    return {"heatmap": png(heatmap), "overlay": png(overlay)}


def predict_with_gradcam(batch, names):
    start = perf_counter()
    models = [app.state.models[name] for name in names]
    # Both backbones end at the activation used in the notebook. Only the
    # classifier heads need to be recorded, without a second CNN forward pass.
    features = [m.get_layer("backbone")(m.get_layer("prep")(batch), training=False)
                for m in models]
    with tf.GradientTape(watch_accessed_variables=False) as tape:
        tape.watch(features)
        outputs = [m.get_layer("out")(m.get_layer("gap")(f))[0]
                   for m, f in zip(models, features)]
        scores = tf.reduce_mean(tf.stack(outputs), axis=0)
        target = tf.argmax(scores)
        selected = scores[target]
    probabilities = scores.numpy()
    elapsed = (perf_counter() - start) * 1000
    if (not np.isfinite(probabilities).all() or (probabilities < 0).any()
            or not np.isclose(probabilities.sum(), 1.0)):
        raise HTTPException(502, "Keluaran model tidak valid.")

    try:
        # For soft voting, explain the same winning class through both branches.
        gradients = tape.gradient(selected, features)
        image = batch[0].numpy().astype(np.uint8)
        maps = {name: heatmap_images(f, g, image)
                for name, f, g in zip(names, features, gradients)}
        gradcam = {"target": CLASSES[int(target)], "input": png(image), "maps": maps}
    except (ValueError, RuntimeError, tf.errors.OpError):
        logging.exception("Gagal menghitung Grad-CAM")
        gradcam = None
    return probabilities, elapsed, gradcam


def classify(raw, mode):
    names = tuple(LAST_CONV) if mode == "Ensemble" else (mode,)
    if any(name not in app.state.models for name in names):
        raise HTTPException(503, "Model belum tersedia.")
    with lock:
        batch = preprocess(raw)
        probabilities, elapsed, gradcam = predict_with_gradcam(batch, names)
    return {"model": mode, "ms": elapsed, "gradcam": gradcam,
            "probabilities": dict(zip(CLASSES, probabilities.tolist()))}


@app.post("/predict/{mode}")
async def predict(mode: Literal["ResNet50", "MobileNetV2", "Ensemble"], request: Request):
    if app.state.api_key and not secrets.compare_digest(
        request.headers.get("x-inference-key", "").encode(), app.state.api_key.encode()
    ):
        raise HTTPException(401, "Akses ditolak.")
    # Raw body avoids another temporary multipart file on the inference server.
    data = bytearray()
    async for chunk in request.stream():
        if len(data) + len(chunk) > LIMIT:
            raise HTTPException(413, "Ukuran berkas melebihi 5 MB.")
        data.extend(chunk)
    return await run_in_threadpool(classify, bytes(data), mode)
