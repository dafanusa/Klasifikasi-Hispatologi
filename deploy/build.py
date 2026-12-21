"""Build deployment artifacts without copying the development .env or dataset."""
import base64
import json
import os
from pathlib import Path
import secrets
import shutil
import subprocess
import sys
from argparse import ArgumentParser
from tempfile import TemporaryDirectory
from zipfile import ZIP_DEFLATED, ZipFile

HERE = Path(__file__).resolve().parent
ROOT = HERE.parent
WEB = ROOT / "histovision"
DIST = ROOT / "dist"


def copy(source, target):
    target.parent.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(source, target)


def archive(folder, name):
    output = DIST / (name + ".zip")
    with ZipFile(output.with_suffix(".tmp"), "w", ZIP_DEFLATED, compresslevel=3) as z:
        for item in sorted(folder.rglob("*")):
            path = item.relative_to(folder).as_posix()
            if item.name.startswith(".env") or item.is_symlink():
                raise ValueError(f"Unexpected file in package: {path}")
            z.write(item, path)
    output.with_suffix(".tmp").replace(output)
    print(f"{output.name} ({output.stat().st_size / 1e6:.1f} MB)")


def space(folder):
    for name in ("Dockerfile", "README.md", "fetch_models.py"):
        copy(HERE / "space" / name, folder / name)
    copy(WEB / "requirements.txt", folder / "requirements.txt")
    copy(WEB / "inference/app.py", folder / "histovision/inference/app.py")
    copy(ROOT / "models/class_names.json", folder / "models/class_names.json")
    archive(folder, "histovision-space")
    for name in ("ResNet50.keras", "MobileNetV2.keras"):
        source = ROOT / "models" / name
        with ZipFile(source) as model:
            if "model.weights.h5" not in model.namelist():
                raise ValueError(f"Missing model weights in {name}")
        copy(source, folder / "models" / name)
    archive(folder, "histovision-api")


def browser_models(public):
    source = WEB / "public/tfjs"
    copy(source / "metadata.json", public / "tfjs/metadata.json")
    for name in ("ResNet50", "MobileNetV2"):
        manifest = source / name / "model.json"
        copy(manifest, public / "tfjs" / name / manifest.name)
        for group in json.loads(manifest.read_text())["weightsManifest"]:
            for shard in group["paths"]:
                copy(manifest.parent / shard, public / "tfjs" / name / shard)


def hostinger(folder):
    private = folder / "histovision"
    app = private / "laravel"
    public = folder / "public_html"
    for directory in ("app", "config", "routes", "resources/views"):
        shutil.copytree(WEB / directory, app / directory)
    for name in ("artisan", "composer.json", "composer.lock", "bootstrap/app.php", "bootstrap/providers.php"):
        copy(WEB / name, app / name)
    for directory in ("bootstrap/cache", "storage/framework/cache/data", "storage/framework/sessions",
                      "storage/framework/views", "storage/logs", "storage/app/private", "storage/app/public"):
        (app / directory).mkdir(parents=True, exist_ok=True)
    for name in ("ringkasan.json", "classification_report_ResNet50.csv",
                 "classification_report_MobileNetV2.csv", "classification_report_Ensemble.csv"):
        copy(ROOT / "reports" / name, private / "reports" / name)
    copy(ROOT / "models/class_names.json", private / "models/class_names.json")
    for name in (".htaccess", "robots.txt", "microscope.svg", "favicon.ico"):
        copy(WEB / "public" / name, public / name)
    for directory in ("samples", "build"):
        shutil.copytree(WEB / "public" / directory, public / directory)
    browser_models(public)
    copy(HERE / "index.php", public / "index.php")

    # Reuse installed packages offline. Composer prunes dev packages only in this copy.
    if (WEB / "vendor/composer/installed.json").is_file():
        shutil.copytree(WEB / "vendor", app / "vendor")
    subprocess.run([shutil.which("composer"), "install", "--no-dev", "--no-interaction",
                    "--no-plugins", "--no-scripts", "--optimize-autoloader", "--no-progress"],
                   cwd=app, check=True, env={**os.environ, "COMPOSER_VENDOR_DIR": str(app / "vendor")})
    installed = json.loads((app / "vendor/composer/installed.json").read_text(encoding="utf-8"))
    if installed["dev"] or not (public / "build/manifest.json").is_file():
        raise RuntimeError("Check the production dependencies and Vite manifest.")
    archive(folder, "hostinger-premium")


def browser_patch(folder):
    for name in ("routes/web.php", "routes/console.php", "config/inference.php",
                 "app/Http/Controllers/ResearchController.php", "app/Http/Controllers/AnalysisController.php",
                 "resources/views/about.blade.php", "resources/views/classification.blade.php"):
        copy(WEB / name, folder / "histovision/laravel" / name)
    public = folder / "public_html"
    browser_models(public)
    for directory in ("build/assets", "samples"):
        shutil.copytree(WEB / "public" / directory, public / directory)
    copy(WEB / "public/build/manifest.json", public / "build/manifest.json")
    archive(folder, "hostinger-tfjs")


def configuration():
    # Keep fresh secrets outside both archives, and preserve them on rebuild.
    destination = DIST / "hostinger.env"
    if destination.exists():
        return
    values = {
        "APP_ENV": "production",
        "APP_KEY": "base64:" + base64.b64encode(secrets.token_bytes(32)).decode(),
        "APP_URL": "https://domain-kamu.example",
        "APP_DEBUG": "false",
        "SESSION_SECURE_COOKIE": "true",
        "INFERENCE_URL": "",
        "INFERENCE_AUTOSTART": "false",
        "INFERENCE_API_KEY": secrets.token_hex(32),
        "HF_TOKEN": "",
    }
    template = (WEB / ".env.example").read_text(encoding="utf-8").splitlines()
    lines = []
    for line in template:
        key = line.partition("=")[0]
        lines.append(f"{key}={values.pop(key)}" if key in values else line)
    lines.extend(f"{key}={value}" for key, value in values.items())
    with destination.open("x", encoding="utf-8") as f:
        f.write("\n".join(lines) + "\n")


if __name__ == "__main__":
    parser = ArgumentParser()
    parser.add_argument("--browser-only", action="store_true", help="Update an existing Hostinger installation")
    args = parser.parse_args()
    DIST.mkdir(exist_ok=True)
    subprocess.run([sys.executable, "-m", "inference.export_tfjs"], cwd=WEB, check=True)
    subprocess.run([shutil.which("npm.cmd" if os.name == "nt" else "npm"), "run", "build"],
                   cwd=WEB, check=True)
    with TemporaryDirectory(prefix="hv-") as temp:
        browser_patch(Path(temp) / "patch")
        if not args.browser_only:
            hostinger(Path(temp) / "web")
            space(Path(temp) / "api")
            configuration()
