"""Generate images through the local ComfyUI API (Z-Image Turbo). Usage: python3 comfy_gen.py jobs.json out_dir"""
import json
import sys
import time
import urllib.request
import uuid

API = "http://127.0.0.1:8188"


def workflow(prompt: str, width: int, height: int, seed: int) -> dict:
    return {
        "1": {"class_type": "UNETLoader", "inputs": {"unet_name": "z_image_turbo_nvfp4.safetensors", "weight_dtype": "default"}},
        "2": {"class_type": "CLIPLoader", "inputs": {"clip_name": "qwen_3_4b_fp8_mixed.safetensors", "type": "lumina2"}},
        "3": {"class_type": "VAELoader", "inputs": {"vae_name": "ae.safetensors"}},
        "4": {"class_type": "ModelSamplingAuraFlow", "inputs": {"model": ["1", 0], "shift": 3.0}},
        "5": {"class_type": "CLIPTextEncode", "inputs": {"clip": ["2", 0], "text": prompt}},
        "6": {"class_type": "CLIPTextEncode", "inputs": {"clip": ["2", 0], "text": "text, letters, watermark, logo, blurry, low quality, distorted"}},
        "7": {"class_type": "EmptySD3LatentImage", "inputs": {"width": width, "height": height, "batch_size": 1}},
        "8": {"class_type": "KSampler", "inputs": {
            "model": ["4", 0], "positive": ["5", 0], "negative": ["6", 0], "latent_image": ["7", 0],
            "seed": seed, "steps": 9, "cfg": 1.0, "sampler_name": "euler", "scheduler": "simple", "denoise": 1.0}},
        "9": {"class_type": "VAEDecode", "inputs": {"samples": ["8", 0], "vae": ["3", 0]}},
        "10": {"class_type": "SaveImage", "inputs": {"images": ["9", 0], "filename_prefix": "nawy"}},
    }


def post(path: str, payload: dict) -> dict:
    req = urllib.request.Request(API + path, data=json.dumps(payload).encode(), headers={"Content-Type": "application/json"})
    return json.loads(urllib.request.urlopen(req, timeout=60).read())


def run(job: dict, out_dir: str) -> str:
    client = str(uuid.uuid4())
    prompt_id = post("/prompt", {"prompt": workflow(job["prompt"], job["w"], job["h"], job.get("seed", 42)), "client_id": client})["prompt_id"]
    for _ in range(600):
        hist = json.loads(urllib.request.urlopen(f"{API}/history/{prompt_id}", timeout=30).read())
        if prompt_id in hist:
            entry = hist[prompt_id]
            if entry.get("status", {}).get("status_str") == "error":
                raise RuntimeError(json.dumps(entry["status"])[:500])
            img = entry["outputs"]["10"]["images"][0]
            url = f"{API}/view?filename={img['filename']}&subfolder={img['subfolder']}&type={img['type']}"
            target = f"{out_dir}/{job['name']}.png"
            urllib.request.urlretrieve(url, target)
            return target
        time.sleep(1)
    raise TimeoutError(job["name"])


if __name__ == "__main__":
    jobs = json.load(open(sys.argv[1]))
    for job in jobs:
        started = time.time()
        print(job["name"], "->", run(job, sys.argv[2]), f"{time.time() - started:.0f}s", flush=True)
