"""Export the two HistoVision Keras 3 networks to TF.js Layers format."""
import hashlib
import json
from pathlib import Path

from matplotlib import colormaps

from .app import LAST_CONV, META, MODELS, SIZE, load_model

OUTPUT = Path(__file__).resolve().parents[1] / "public" / "tfjs"
SHARD = 4 * 1024 * 1024
SUPPORTED = {"InputLayer", "ZeroPadding2D", "Conv2D", "DepthwiseConv2D",
             "BatchNormalization", "MaxPooling2D", "Activation", "Add", "ReLU",
             "GlobalAveragePooling2D", "Dense"}


def layer_config(layer, sources):
    # TF.js expects the Keras 2 functional graph (inbound nodes and input shape).
    kind = type(layer).__name__
    if kind not in SUPPORTED:
        raise ValueError(f"Unsupported layer: {kind}")
    config = layer.get_config()
    if kind == "InputLayer":
        config["batch_input_shape"] = config.pop("batch_shape")
    if config.get("groups", 1) != 1 or config.get("negative_slope", 0) or config.get("threshold", 0):
        raise ValueError(f"Unsupported convolution or activation: {layer.name}")
    for key in list(config):
        if key.endswith(("_initializer", "_regularizer", "_constraint")) or key in (
                "synchronized", "optional", "groups", "quantization_config", "negative_slope", "threshold"):
            del config[key]
    config.update(dtype="float32", trainable=False)
    nodes = [[[name, 0, 0, {}] for name in sources]] if sources else []
    return dict(name=layer.name, class_name=kind, config=config, inbound_nodes=nodes)


def export(name):
    model = load_model(MODELS / f"{name}.keras")
    backbone = model.get_layer("backbone")
    gap, head = model.get_layer("gap"), model.get_layer("out")
    if (backbone.layers[-1].name != LAST_CONV[name] or head.activation.__name__ != "softmax"
            or head.units != len(META["classes"]) or model.input_shape[1:] != (SIZE, SIZE, 3)):
        raise ValueError(f"Unexpected classifier: {name}")
    layers, weights, data = [], [], bytearray()
    for layer in [*backbone.layers, gap, head]:
        if layer in (gap, head):
            sources = [layers[-1]["name"]]  # Omit training-only dropout.
        elif layer is backbone.layers[0]:
            sources = []
        else:
            inputs = layer.input if isinstance(layer.input, list) else [layer.input]
            sources = [tensor._keras_history.operation.name for tensor in inputs]
        layers.append(layer_config(layer, sources))
        for var in layer.weights:
            key = var.name
            if type(layer).__name__ == "DepthwiseConv2D" and key == "kernel":
                key = "depthwise_kernel"
            weights.append(dict(name=f"{layer.name}/{key}", shape=list(var.shape), dtype="float32"))
            data.extend(var.numpy().astype("<f4", copy=False).tobytes())

    folder = OUTPUT / name
    folder.mkdir(parents=True, exist_ok=True)
    paths = []
    for start in range(0, len(data), SHARD):
        chunk = data[start:start + SHARD]
        path = hashlib.sha256(chunk).hexdigest()[:20] + ".bin"
        (folder / path).write_bytes(chunk)
        paths.append(path)
    config = dict(name=name, layers=layers, input_layers=[[layers[0]["name"], 0, 0]],
                  output_layers=[[LAST_CONV[name], 0, 0], [head.name, 0, 0]])
    manifest = dict(format="layers-model", modelTopology=dict(class_name="Model", config=config),
                    weightsManifest=[dict(paths=paths, weights=weights)])
    (folder / "model.json").write_text(json.dumps(manifest, separators=(",", ":")), encoding="utf-8")
    print(f"{name}: {len(weights)} tensors, {len(data):,} bytes", flush=True)
    return len(data)


if __name__ == "__main__":
    sizes = {name: export(name) for name in LAST_CONV}
    colors = colormaps["jet"](range(256), bytes=True)[:, :3].tolist()
    meta = dict(size=SIZE, classes=META["classes"], labels=META["class_names_id"], sizes=sizes, jet=colors)
    (OUTPUT / "metadata.json").write_text(json.dumps(meta), encoding="utf-8")
