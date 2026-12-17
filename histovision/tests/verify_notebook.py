"""Compare real Laravel multipart requests against the saved test predictions."""
import base64
import csv
import hashlib
import json
import os
import re
from http.cookiejar import CookieJar
from io import BytesIO
from pathlib import Path
from urllib.request import build_opener, HTTPCookieProcessor, Request
from uuid import uuid4

import numpy as np
from PIL import Image

APP = Path(__file__).resolve().parents[1]
ROOT = APP.parent
URL = os.environ.get("APP_URL", "http://127.0.0.1:8000") + "/klasifikasi"
MODES = ("ResNet50", "MobileNetV2", "Ensemble")
classes = json.loads((ROOT / "models/class_names.json").read_text())["classes"]
opener = build_opener(HTTPCookieProcessor(CookieJar()))
html = opener.open(URL).read().decode()
token = re.search(r'name="_token" value="([^"]+)"', html).group(1)


def request(img, mode):
    boundary = uuid4().hex
    body = (
        f'--{boundary}\r\nContent-Disposition: form-data; name="model"\r\n\r\n{mode}\r\n'
        f'--{boundary}\r\nContent-Disposition: form-data; name="image"; filename="test.jpeg"\r\n'
        'Content-Type: image/jpeg\r\n\r\n'
    ).encode() + img + f'\r\n--{boundary}--\r\n'.encode()
    headers = {"Content-Type": f"multipart/form-data; boundary={boundary}",
               "Accept": "application/json", "X-CSRF-TOKEN": token}
    return json.load(opener.open(Request(URL, data=body, headers=headers), timeout=60))


def read_rows(path):
    with path.open(encoding="utf-8") as handle:
        return list(csv.DictReader(handle))


def decode_png(encoded):
    with Image.open(BytesIO(base64.b64decode(encoded, validate=True))) as image:
        assert image.format == "PNG" and image.mode == "RGB" and image.size == (224, 224)
        return np.asarray(image)


def verify_cam(result):
    cam = result["gradcam"]
    assert cam["target"] == result["winner"]
    names = MODES[:2] if result["mode"] == "Ensemble" else (result["mode"],)
    assert tuple(cam["maps"]) == names
    original = decode_png(cam["input"])
    for name in names:
        images = cam["maps"][name]
        heatmap = decode_png(images["heatmap"])
        assert np.ptp(heatmap, axis=(0, 1)).max() > 0
        overlay = decode_png(images["overlay"])
        np.testing.assert_allclose(overlay, original * 0.6 + heatmap * 0.4, atol=0.51)


reports = {mode: {r["path"]: r for r in read_rows(ROOT / f"reports/predictions_{mode}.csv")}
           for mode in MODES}
rows = read_rows(ROOT / "data/split_test.csv")
# Preprocessing example, five Grad-CAM examples and a misclassified image.
samples = [rows[0]]
for label in classes:
    group = [row for row in rows if row["label"] == label]
    index = np.random.RandomState(42).choice(len(group), 1, replace=False)[0]
    sample = group[index]
    preview = APP / "public/samples" / Path(sample["path"]).name
    assert hashlib.md5(preview.read_bytes()).hexdigest() == sample["md5"]
    samples.append(sample)
samples.append(next(r for r in rows if reports["Ensemble"][r["path"]]["pred"] != r["y"]))

errors = []
for sample in samples:
    path = sample["path"]
    image = ROOT / "data" / sample["label"] / Path(path).name
    raw = image.read_bytes()
    assert hashlib.md5(raw).hexdigest() == sample["md5"]
    scores = []
    for mode in MODES:
        result = request(raw, mode)
        expected = reports[mode][path]
        assert result["mode"] == mode and list(result["scores"]) == classes
        assert result["winner"] == classes[int(expected["pred"])], (image, mode, result)
        verify_cam(result)
        scores.append(list(result["scores"].values()))
        delta = abs(max(scores[-1]) - float(expected["confidence"]))
        print(image.name, mode, result["winner"], "delta =", delta, flush=True)
        assert delta < 1e-4
        errors.append(delta)
    np.testing.assert_allclose(scores[2], np.mean(scores[:2], axis=0), atol=1e-6)
print(len(errors), "predictions matched. Max absolute difference:", max(errors))
