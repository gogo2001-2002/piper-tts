"""Allowlisted multi-voice HTTP service for Piper's Python runtime."""
import io
import json
import logging
import os
from pathlib import Path
import shutil
import threading
import urllib.request
import wave

from flask import Flask, Response, jsonify, request
from piper import PiperVoice
try:
    from waitress import serve
except ImportError:
    from werkzeug.serving import run_simple

    def serve(app, host, port, threads, **kwargs):
        run_simple(host, port, app, threaded=True, use_reloader=False)

app = Flask(__name__)
log = logging.getLogger("piper-multivoice")
logging.basicConfig(level=logging.INFO)

VOICES = {
    "thorsten": ("Thorsten Medium", "de/de_DE/thorsten/medium/de_DE-thorsten-medium.onnx"),
    "eva_k": ("Eva K X Low", "de/de_DE/eva_k/x_low/de_DE-eva_k-x_low.onnx"),
}
BASE = "https://huggingface.co/rhasspy/piper-voices/resolve/main/"
ROOT = Path(os.environ.get("PIPER_MODELS_DIR", "/app/models"))
LOCK = threading.Lock()
loaded_id = None
loaded_voice = None


def download(url, target):
    temporary = target.with_suffix(target.suffix + ".part")
    try:
        with urllib.request.urlopen(url, timeout=120) as source, temporary.open("wb") as dest:
            shutil.copyfileobj(source, dest)
        if temporary.stat().st_size == 0:
            raise RuntimeError("Empty model download")
        temporary.replace(target)
    finally:
        temporary.unlink(missing_ok=True)


def get_voice(voice_id):
    # Caller holds LOCK during download, model loading and synthesis.
    global loaded_id, loaded_voice
    if loaded_id == voice_id and loaded_voice is not None:
        return loaded_voice
    label, relative = VOICES[voice_id]
    directory = ROOT / voice_id
    directory.mkdir(parents=True, exist_ok=True)
    model = directory / "model.onnx"
    config = directory / "model.onnx.json"
    if not model.is_file() or not config.is_file():
        log.info("Downloading voice %s", voice_id)
        download(BASE + relative + "?download=true", model)
        download(BASE + relative + ".json?download=true", config)
    with config.open(encoding="utf-8") as f:
        json.load(f)
    loaded_voice = None
    loaded_id = None
    loaded_voice = PiperVoice.load(str(model))
    loaded_id = voice_id
    return loaded_voice


@app.get("/voices")
def voices():
    return jsonify([{"id": key, "name": item[0]} for key, item in VOICES.items()])


@app.post("/prepare")
def prepare():
    voice_id = request.args.get("voice", "thorsten")
    if voice_id not in VOICES:
        return jsonify(error="Unknown voice"), 400
    try:
        with LOCK:
            get_voice(voice_id)
        return jsonify(ready=True, voice=voice_id)
    except Exception:
        log.exception("Voice preparation failed")
        return jsonify(error="Voice preparation failed; see container logs"), 503


@app.route("/", methods=["GET", "POST"])
def synthesize():
    voice_id = request.args.get("voice", "thorsten")
    if voice_id not in VOICES:
        return jsonify(error="Unknown voice"), 400
    text = (request.args.get("text", "") if request.method == "GET"
            else request.get_data(as_text=True)).strip()
    if not text or len(text.encode("utf-8")) > 6000:
        return jsonify(error="Text must contain 1–6000 bytes"), 400
    try:
        with LOCK:
            voice = get_voice(voice_id)
            output = io.BytesIO()
            with wave.open(output, "wb") as wav:
                voice.synthesize(text, wav, speaker_id=0)
            audio = output.getvalue()
        return Response(audio, mimetype="audio/wav", headers={"X-Piper-Voice": voice_id})
    except Exception:
        log.exception("Synthesis failed")
        return jsonify(error="Synthesis failed; see container logs"), 503


if __name__ == "__main__":
    ROOT.mkdir(parents=True, exist_ok=True)
    serve(app, host="0.0.0.0", port=5000, threads=4, max_request_body_size=8192)
