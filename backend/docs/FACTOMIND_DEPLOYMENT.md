# FactoMind Sales AI — Deployment & Integration Guide

## 1. Architecture (Hostinger Unlimited Friendly)

```text
ERP Browser (React/Blade)
   └──► Hostinger Unlimited (Laravel API + MySQL)
            └──► External FastAPI Docker Service (Hugging Face Spaces / Render)
                     └──► LightGBM Models (sales_occurrence.joblib, sales_quantity.joblib)
```

- All requests from the browser go strictly through Laravel (`/api/v1/ai/sales/*`), protected by `auth:sanctum`, `erp.role`, and per-user rate limiting.
- The external AI service URL and API key stay server-side in `backend/.env`.

## 2. Securing `FactoMind-Sales-AI/api/main.py` with `X-API-Key`

Add this middleware to `api/main.py` before deploying to Hugging Face Spaces so only your ERP can call `/predict` and `/predict/batch`:

```python
import hmac
import os
from fastapi import Request
from fastapi.responses import JSONResponse

FACTOMIND_API_KEY = os.getenv("FACTOMIND_API_KEY", "").strip()

@app.middleware("http")
async def verify_api_key(request: Request, call_next):
    if request.url.path in ("/", "/health", "/docs", "/openapi.json"):
        return await call_next(request)
    if FACTOMIND_API_KEY:
        provided = request.headers.get("X-API-Key", "")
        if not hmac.compare_digest(provided, FACTOMIND_API_KEY):
            return JSONResponse(status_code=401, content={"detail": "Unauthorized"})
    return await call_next(request)
```

Set `FACTOMIND_API_KEY` as a **Repository Secret** in Hugging Face Spaces, and put the exact same value in `backend/.env` on Hostinger.

## 3. Hostinger Unlimited `.env` Configuration

```env
FACTOMIND_ENABLED=true
FACTOMIND_API_URL=https://your-username-factomind.hf.space
FACTOMIND_API_KEY=your_long_random_secret_here
FACTOMIND_TIMEOUT=25
FACTOMIND_CONNECT_TIMEOUT=5
FACTOMIND_DEFAULT_STORE_ID=BEAUTY_ITALY_MAIN
```

After editing `.env` on Hostinger, run:
```bash
php artisan config:clear
```

## 4. ERP Endpoints

| Method | Path | Purpose | Throttle |
|---|---|---|---|
| `GET` | `/api/v1/ai/sales/status` | Cached (45s) health check (`?refresh=1` forces re-check) | `erp-api` |
| `GET` | `/api/v1/ai/sales/products` | List products with approved stock & order counts | `erp-api` |
| `GET` | `/api/v1/ai/sales/history/{itemId}` | Preview consecutive weekly history from `sales_orders` | `erp-api` |
| `POST` | `/api/v1/ai/sales/predict` | Single-product forecast + SHAP explanations | `20/min` |
| `POST` | `/api/v1/ai/sales/predict/batch` | Bulk-queried batch forecast (max 100 items) | `5/min` |

## 5. Updating or Retraining the Model Later

- **New weights (`.joblib`) only:** Push the updated files to the Hugging Face Space. No ERP changes needed.
- **New hosting URL or key:** Update `FACTOMIND_API_URL` / `FACTOMIND_API_KEY` in `backend/.env` and run `php artisan config:clear`.
- **Changed request/response schema:** Update only `backend/app/Services/SalesForecastService.php`.
- **Temporarily disable:** Set `FACTOMIND_ENABLED=false` in `backend/.env`.
