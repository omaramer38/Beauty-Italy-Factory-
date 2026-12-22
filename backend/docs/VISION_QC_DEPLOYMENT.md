# Cosmetics Vision QC AI (YOLO11 + AnomalyCLIP) — Deployment Guide

## 1. Architecture (Hostinger Unlimited Friendly)

```text
ERP Browser (Stage 5 Quality / 5B AI Vision QC)
   └──► Hostinger Unlimited (Laravel API + MySQL `qc_samples` / `qc_test_results`)
            └──► Separate Hugging Face Space (Docker, 2 vCPU / 16GB RAM Free)
                     └──► YOLO11 (`best.pt`) + AnomalyCLIP (`epoch_15.pth` / ViT-L/14@336px)
```

Keep this model in a **separate Hugging Face Space** from `FactoMind-Sales-AI` because ViT-L/14 CPU inference takes ~5–20s per image and requires ~4–6 GB RAM.

## 2. Ready `Dockerfile` for `hannahh22/anomaly-detection-model`

Add this `Dockerfile` to the root of the Vision QC repo (next to `api.py`, `best.pt`, `epoch_15.pth`, and `AnomalyCLIP-main/`):

```dockerfile
FROM python:3.11-slim

ENV PYTHONDONTWRITEBYTECODE=1
ENV PYTHONUNBUFFERED=1
ENV PORT=7860

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
    libgl1 libglib2.0-0 libgomp1 git \
    && rm -rf /var/lib/apt/lists/*

RUN pip install --no-cache-dir --extra-index-url https://download.pytorch.org/whl/cpu \
    torch torchvision

COPY api_requirements.txt .
RUN pip install --no-cache-dir -r api_requirements.txt \
    open_clip_torch ftfy regex tqdm matplotlib scikit-image tabulate

COPY . .

EXPOSE 7860

CMD ["uvicorn", "api:app", "--host", "0.0.0.0", "--port", "7860"]
```

> **Note:** Hugging Face Docker Spaces expose port `7860` by default.

## 3. Recommended Security Patch for `api.py`

Before exposing the Space publicly, add `X-API-Key` verification and an **8MB upload cap**:

```python
import hmac
import os
from fastapi import Request
from fastapi.responses import JSONResponse

VISION_QC_API_KEY = os.getenv("VISION_QC_API_KEY", "").strip()
MAX_UPLOAD_BYTES = 8 * 1024 * 1024  # 8 MB

@app.middleware("http")
async def verify_api_key(request: Request, call_next):
    if request.url.path in ("/", "/health", "/docs", "/openapi.json"):
        return await call_next(request)
    if VISION_QC_API_KEY:
        provided = request.headers.get("X-API-Key", "")
        if not hmac.compare_digest(provided, VISION_QC_API_KEY):
            return JSONResponse(status_code=401, content={"detail": "Unauthorized"})
    return await call_next(request)
```

And inside `inspect_image(file: UploadFile = File(...))`:

```python
raw = await file.read(MAX_UPLOAD_BYTES + 1)
if len(raw) > MAX_UPLOAD_BYTES:
    raise HTTPException(status_code=413, detail="Image too large (max 8 MB).")
```

## 4. Hostinger Unlimited `.env` Configuration

```env
VISION_QC_ENABLED=true
VISION_QC_API_URL=https://your-username-vision-qc.hf.space
VISION_QC_API_KEY=your_long_random_secret_here
VISION_QC_TIMEOUT=60
VISION_QC_CONNECT_TIMEOUT=5
VISION_QC_MAX_UPLOAD_KB=8192
```

After updating `.env` on Hostinger, run:
```bash
php artisan config:clear
```

## 5. ERP Endpoints

| Method | Path | Purpose | Throttle |
|---|---|---|---|
| `GET` | `/api/v1/ai/vision/status` | Cached (45s) health check (`?refresh=1` forces re-check) | `erp-api` |
| `GET` | `/api/v1/ai/vision/samples` | List recent `qc_samples` for cycle linking | `erp-api` |
| `POST` | `/api/v1/ai/vision/inspect` | Multipart image upload + optional auto-save to `qc_test_results` | `10/min` |

## 6. Updating or Retraining the Models Later

- **New `best.pt` or `epoch_15.pth`:** Replace the files in the Hugging Face Space. **No ERP code changes needed.**
- **Change threshold (`0.85`):** Update `ANOMALY_THRESHOLD` in `api.py`. The ERP automatically reads `anomaly_threshold` from the API response.
- **New Space URL or key:** Update `VISION_QC_API_URL` / `VISION_QC_API_KEY` in `backend/.env` and run `php artisan config:clear`.
- **Temporarily disable:** Set `VISION_QC_ENABLED=false` in `backend/.env`.
