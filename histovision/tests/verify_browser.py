"""Exercise the built site in Chrome with no inference server or network uploads."""
import csv
from io import BytesIO
import json
import os
from pathlib import Path
import socket
import subprocess
import time
from urllib.request import urlopen

from playwright.sync_api import sync_playwright
from PIL import Image

APP = Path(__file__).resolve().parents[1]
PUBLIC = Path(os.environ.get("HISTOVISION_PUBLIC", APP / "public")).resolve()
META = json.loads((PUBLIC / "tfjs/metadata.json").read_text())
MODES = ("MobileNetV2", "ResNet50", "Ensemble")


def predictions(mode):
    with (APP.parent / f"reports/predictions_{mode}.csv").open() as handle:
        return {Path(row["path"]).name: row for row in csv.DictReader(handle)}


def verify(page, url):
    requests, errors, differences = [], [], []
    page.on("pageerror", lambda err: errors.append(str(err)))
    page.on("console", lambda msg: print(msg.text[:500], flush=True) if msg.type == "error" else None)
    page.on("request", lambda req: requests.append((req.method, req.url)))
    page.goto(url + "/klasifikasi")
    page.wait_for_selector("[data-model-base]")
    assert not any("/tfjs/" in path for _, path in requests)
    reports = {mode: predictions(mode) for mode in MODES}
    samples = page.locator("[data-sample]").all()
    assert len(samples) == 5
    for sample in samples:
        name = sample.get_attribute("title")
        sample.click()
        page.locator("#selection").wait_for()
        for mode in MODES:
            page.select_option("#model", mode)
            page.click("#analysis [type=submit]")
            page.wait_for_selector("#result:visible, #error:visible", timeout=120000)
            assert not page.is_visible("#error"), (page.inner_text("#error"), errors)
            row = reports[mode][name]
            label = META["labels"][META["classes"][int(row["pred"])]]
            values = page.locator("#bars progress").evaluate_all("bars => bars.map(b => b.value)")
            assert len(values) == 5 and abs(sum(values) - 1) < 1e-4
            assert label == page.inner_text("#winner"), (name, mode, values)
            delta = abs(max(values) - float(row["confidence"]))
            differences.append(delta)
            print(name, mode, "delta", delta, flush=True)
            if mode == "Ensemble":
                assert page.locator("#cam-models button").count() == 2
                page.locator("#cam-models button").last.click()
            page.wait_for_function("""() => [...document.querySelectorAll('[data-cam] img')]
                .every(img => img.naturalWidth === 224 && img.naturalHeight === 224)""")
    assert max(differences) < 0.01, differences
    page.set_input_files("#image", dict(name="bad.jpeg", mimeType="image/jpeg", buffer=b"invalid"))
    page.locator("#error").wait_for()
    assert page.is_disabled("#analysis [type=submit]")
    png = BytesIO()
    with Image.open(PUBLIC / "samples/lungn1922.jpeg") as image:
        image.save(png, format="PNG")
    page.set_input_files("#image", dict(name="test.png", mimeType="image/png", buffer=png.getvalue()))
    page.locator("#selection").wait_for()
    page.click("#analysis [type=submit]")
    page.locator("#result").wait_for()
    assert page.inner_text("#winner") == META["labels"]["lung_n"]
    page.click("#repeat")
    page.locator("#result").wait_for()
    page.check("#include-cam")
    with page.expect_download() as event:
        page.click("#pdf")
    assert event.value.path().read_bytes().startswith(b"%PDF")
    assert all(method == "GET" and (path.startswith(url + "/") or path.startswith(("blob:", "data:")))
               for method, path in requests)
    shards = [path for _, path in requests if path.endswith(".bin")]
    assert len(shards) == len(set(shards)) == 26
    page.reload()
    page.click('[title="lungscc1267.jpeg"]')
    page.select_option("#model", "ResNet50")
    page.click("#analysis [type=submit]")
    page.locator("#result").wait_for()
    assert page.inner_text("#winner") == META["labels"]["lung_scc"]
    assert [path for _, path in requests if path.endswith(".bin")] == shards
    assert not errors, errors
    print("Browser OK. Max delta", max(differences), "unique shards", len(shards))


def verify_retries(page, url):
    attempts = {}

    def interrupt(route):
        path = route.request.url
        attempts[path] = attempts.get(path, 0) + 1
        if len(attempts) == 1 and attempts[path] == 1:
            route.fulfill(status=503)
        elif len(attempts) == 2 and attempts[path] == 1:
            route.fulfill(status=200, body=b"invalid")
        else:
            route.continue_()

    page.context.route("**/*.bin", interrupt)
    page.goto(url + "/klasifikasi")
    page.click('[title="lungn1922.jpeg"]')
    page.select_option("#model", "MobileNetV2")
    page.click("#analysis [type=submit]")
    page.locator("#result").wait_for()
    assert page.inner_text("#winner") == META["labels"]["lung_n"]
    assert sorted(attempts.values()) == [1, 2, 2], attempts
    print("Recovered from a 503 and corrupted weights")


if __name__ == "__main__":
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        address = f"127.0.0.1:{sock.getsockname()[1]}"
    base = "http://" + address
    env = {**os.environ, "APP_URL": base, "SESSION_SECURE_COOKIE": "false"}
    router = APP / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
    with subprocess.Popen(["php", "-S", address, str(router)], cwd=PUBLIC, env=env,
                          stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as server:
        try:
            for _ in range(50):
                try:
                    urlopen(base + "/klasifikasi", timeout=30).close()
                    break
                except OSError:
                    time.sleep(0.1)
            with sync_playwright() as playwright:
                browser = playwright.chromium.launch(channel="chrome", headless=True)
                verify(browser.new_page(), base)
                verify_retries(browser.new_page(), base)
                browser.close()
        finally:
            server.terminate()
