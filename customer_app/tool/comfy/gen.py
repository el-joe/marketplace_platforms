#!/usr/bin/env python3
"""Generate an image with the local ComfyUI (Z-Image Turbo).

Usage: gen.py "prompt" out.png [--w 1024] [--h 1024] [--seed 1] [--steps 9] [--rembg]
--rembg also saves a transparent-background copy (out_cut.png) when a removal model exists.
"""
import argparse, json, random, time, urllib.request, urllib.parse, shutil, os

INVERT = os.environ.get("COMFY_INVERT_MASK", "1") == "1"
C = os.environ.get("COMFY_URL", "http://127.0.0.1:8188")

def call(path, data=None):
    req = urllib.request.Request(C + path, data=json.dumps(data).encode() if data else None,
                                 headers={"Content-Type": "application/json"})
    return json.load(urllib.request.urlopen(req, timeout=60))

def rembg_models():
    info = call("/object_info/LoadBackgroundRemovalModel")
    opt = info["LoadBackgroundRemovalModel"]["input"]["required"]["bg_removal_name"]
    vals = opt[0] if isinstance(opt[0], list) else opt[1].get("options", [])
    return vals

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("prompt"); ap.add_argument("out")
    ap.add_argument("--w", type=int, default=1024); ap.add_argument("--h", type=int, default=1024)
    ap.add_argument("--seed", type=int, default=None); ap.add_argument("--steps", type=int, default=9)
    ap.add_argument("--rembg", action="store_true")
    a = ap.parse_args()
    seed = a.seed if a.seed is not None else random.randint(1, 2**31)
    g = {
      "1": {"class_type": "UNETLoader", "inputs": {"unet_name": "z_image_turbo_nvfp4.safetensors", "weight_dtype": "default"}},
      "2": {"class_type": "CLIPLoader", "inputs": {"clip_name": "qwen_3_4b_fp8_mixed.safetensors", "type": "lumina2"}},
      "3": {"class_type": "VAELoader", "inputs": {"vae_name": "ae.safetensors"}},
      "4": {"class_type": "ModelSamplingAuraFlow", "inputs": {"model": ["1", 0], "shift": 3.0}},
      "5": {"class_type": "CLIPTextEncode", "inputs": {"clip": ["2", 0], "text": a.prompt}},
      "6": {"class_type": "ConditioningZeroOut", "inputs": {"conditioning": ["5", 0]}},
      "7": {"class_type": "EmptySD3LatentImage", "inputs": {"width": a.w, "height": a.h, "batch_size": 1}},
      "8": {"class_type": "KSampler", "inputs": {"model": ["4", 0], "seed": seed, "steps": a.steps, "cfg": 1.0,
             "sampler_name": "res_multistep", "scheduler": "simple", "positive": ["5", 0], "negative": ["6", 0],
             "latent_image": ["7", 0], "denoise": 1.0}},
      "9": {"class_type": "VAEDecode", "inputs": {"samples": ["8", 0], "vae": ["3", 0]}},
      "10": {"class_type": "SaveImage", "inputs": {"images": ["9", 0], "filename_prefix": "nawy"}},
    }
    if a.rembg:
        ms = rembg_models()
        if ms:
            g["11"] = {"class_type": "LoadBackgroundRemovalModel", "inputs": {"bg_removal_name": ms[0]}}
            g["12"] = {"class_type": "RemoveBackground", "inputs": {"bg_removal_model": ["11", 0], "image": ["9", 0]}}
            g["13"] = {"class_type": "InvertMask", "inputs": {"mask": ["12", 0]}}
            g["14"] = {"class_type": "JoinImageWithAlpha", "inputs": {"image": ["9", 0], "alpha": ["13" if INVERT else "12", 0]}}
            g["15"] = {"class_type": "SaveImage", "inputs": {"images": ["14", 0], "filename_prefix": "nawy_cut"}}
        else:
            print("no background-removal model installed; skipping --rembg")
    pid = call("/prompt", {"prompt": g})["prompt_id"]
    t0 = time.time()
    while True:
        h = call(f"/history/{pid}")
        if pid in h:
            st = h[pid].get("status", {})
            if st.get("status_str") == "error":
                raise SystemExit("ComfyUI error: " + json.dumps(st.get("messages"))[:2000])
            outs = h[pid]["outputs"]; break
        if time.time() - t0 > 600: raise SystemExit("timeout")
        time.sleep(1.5)
    for node, o in outs.items():
        for im in o.get("images", []):
            q = urllib.parse.urlencode({"filename": im["filename"], "subfolder": im["subfolder"], "type": im["type"]})
            dst = a.out if node == "10" else a.out.replace(".png", "_cut.png")
            with urllib.request.urlopen(f"{C}/view?{q}") as r, open(dst, "wb") as f: shutil.copyfileobj(r, f)
            print("saved", dst)
    print(f"seed={seed} time={time.time()-t0:.1f}s")

if __name__ == "__main__":
    main()
