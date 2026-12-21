"""Exercise the extracted archives over loopback using disposable credentials."""
from contextlib import contextmanager
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import sys
from tempfile import TemporaryDirectory
import time
from urllib.error import HTTPError, URLError
from urllib.request import ProxyHandler, Request, build_opener
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
client = build_opener(ProxyHandler({}))


def address():
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        return f"127.0.0.1:{sock.getsockname()[1]}"


@contextmanager
def server(command, cwd, settings, url):
    with subprocess.Popen(command, cwd=cwd, env={**os.environ, **settings}) as process:
        try:
            for _ in range(180):
                if process.poll() is not None:
                    raise RuntimeError(f"Startup failed for {url}")
                try:
                    with client.open(url, timeout=90) as response:
                        print(url, response.status, flush=True)
                    break
                except HTTPError:
                    raise
                except URLError:
                    time.sleep(0.5)
            else:
                raise TimeoutError(url)
            yield
        finally:
            process.terminate()
            process.wait(timeout=10)


def verify(folder):
    web, api = folder / "web", folder / "api"
    for name, target in (("hostinger-premium", web), ("histovision-api", api)):
        with ZipFile(DIST / f"{name}.zip") as archive:
            assert all(not Path(p).name.startswith(".env") for p in archive.namelist())
            archive.extractall(target)
    assert not list(web.rglob("*.keras"))
    assert len(list(api.rglob("*.keras"))) == 2
    key = secrets.token_hex(32)
    ai = address()
    url = "http://" + ai
    ai_env = {"REQUIRE_API_KEY": "1", "INFERENCE_API_KEY": key}
    with server([sys.executable, "-m", "uvicorn", "inference.app:app", "--port", ai.split(":")[1],
                 "--host", "127.0.0.1", "--no-access-log"], api / "histovision", ai_env, url + "/health"):
        assert set(json.load(client.open(url + "/health"))["models"]) == {"ResNet50", "MobileNetV2"}
        for headers in ({}, {"X-Inference-Key": "incorrect"}):
            try:
                client.open(Request(url + "/predict/Ensemble", data=b"", headers=headers))
                raise AssertionError("Missing or wrong key accepted")
            except HTTPError as error:
                assert error.code == 401
        php = address()
        base = "http://" + php
        overrides = {"APP_KEY": secrets.token_hex(16), "APP_URL": base, "INFERENCE_URL": url,
                     "INFERENCE_API_KEY": key, "SESSION_SECURE_COOKIE": "false", "HF_TOKEN": ""}
        lines = []
        for line in (DIST / "hostinger.env").read_text(encoding="utf-8").splitlines():
            field = line.partition("=")[0]
            lines.append(f"{field}={overrides.pop(field)}" if field in overrides else line)
        assert not overrides and "APP_ENV=production" in lines and "APP_DEBUG=false" in lines
        (web / "histovision/laravel/.env").write_text("\n".join(lines) + "\n", encoding="utf-8")
        with server(["php", "-d", "max_execution_time=90", "-S", php, "index.php"],
                    web / "public_html", {"INFERENCE_DRIVER": "server"}, base + "/"):
            request = Request(base + "/sampel/lungn1922", headers={"Accept": "image/webp,image/*"})
            with client.open(request) as response:
                assert response.headers.get_content_type() == "image/jpeg"
                assert "no-transform" in response.headers["Cache-Control"]
                assert response.read() == (web / "public_html/samples/lungn1922.jpeg").read_bytes()
            for page in ("klasifikasi", "evaluasi", "model", "tentang", "grafik/cm_Ensemble"):
                with client.open(base + "/" + page) as response:
                    assert response.status == 200
                    if page.startswith("grafik"):
                        assert response.read(8) == b"\x89PNG\r\n\x1a\n"
                    else:
                        assert b"/build/assets/" in response.read()
            subprocess.run([sys.executable, str(ROOT / "histovision/tests/verify_notebook.py")],
                           env={**os.environ, "APP_URL": base, "NO_PROXY": "127.0.0.1"}, check=True)


if __name__ == "__main__":
    with TemporaryDirectory(prefix="hv-test-") as directory:
        verify(Path(directory))
