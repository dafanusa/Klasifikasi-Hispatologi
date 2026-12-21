"""Fetch the pinned public HistoVision weights once during the Space build."""
from hashlib import sha256
from pathlib import Path
from urllib.request import urlopen

REVISION = "1887ebfb001f5c32bc876422313d1afa5371c9ab"
BASE = f"https://huggingface.co/Rizqullah22/Histovision_Models/resolve/{REVISION}"
WEIGHTS = {
    "MobileNetV2.keras": "324f5f3e839fa20aa5777557cd4f5d0c345aca3295152b10ab9c8581a9bdd078",
    "ResNet50.keras": "ba627db61f85f950a0b4f0b98f70c23cffb0d21948ce6c0536890c444b796ecb",
}


def fetch(folder):
    for name, expected in WEIGHTS.items():
        target = folder / name
        if target.is_file():
            continue  # Full deployment archives already contain local weights.
        print(f"Downloading {name} from HistoVision Models", flush=True)
        temp = target.with_suffix(".part")
        digest = sha256()
        try:
            with urlopen(f"{BASE}/{name}", timeout=120) as source, temp.open("wb") as output:
                while chunk := source.read(1024 * 1024):
                    digest.update(chunk)
                    output.write(chunk)
            if digest.hexdigest() != expected:
                raise ValueError(f"SHA-256 mismatch for {name}")
            temp.replace(target)
        finally:
            temp.unlink(missing_ok=True)


if __name__ == "__main__":
    fetch(Path(__file__).resolve().parent / "models")
