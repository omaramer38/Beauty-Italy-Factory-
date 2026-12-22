# RAG Technical Assistant (`RAG-SYSTEM1`) — Zero-Limit Deployment Guide

## 1. Architecture (0 EGP · Zero Quotas Forever)

```text
ERP Browser (`8. RAG Assistant`)
   └──► Hostinger Unlimited (`beauty-italy-erp.store`, Laravel Proxy + Auth + Audit Log)
            └──► Free Cloudflare Tunnel (HTTPS, e.g. https://rag.beauty-italy-erp.store)
                     └──► Factory PC / Server (FastAPI + ChromaDB + BM25 + Reranker + Ollama `qwen3:4b-instruct`)
```

Running on a factory PC/server gives you:
- **0 EGP/month**
- **Zero daily limits, zero token quotas, zero sleep**
- **100% private factory manuals** (never sent to external LLM APIs)

## 2. Running the Service on Your Factory PC

1. Install & start **Ollama** with `qwen3:4b-instruct`.
2. Start the FastAPI RAG server inside `RAG-SYSTEM1`:
   ```bash
   uvicorn rag_module.backend.app:app --host 127.0.0.1 --port 8000
   ```
3. Expose port `8000` over HTTPS with **Cloudflare Tunnel** (`cloudflared`):
   ```bash
   # Quick test URL (temporary):
   cloudflared tunnel --url http://127.0.0.1:8000

   # Production permanent subdomain (free with your Cloudflare account):
   # Point rag.beauty-italy-erp.store -> http://127.0.0.1:8000
   ```

## 3. Recommended Security Patch for `rag_module/backend/app.py`

Add `X-API-Key` validation so only your ERP can call the tunnel URL:

```python
import hmac
import os
from fastapi import Request
from fastapi.responses import JSONResponse

RAG_API_KEY = os.getenv("RAG_API_KEY", "").strip()

@app.middleware("http")
async def verify_api_key(request: Request, call_next):
    if request.url.path in ("/", "/api/v1/health", "/docs", "/openapi.json"):
        return await call_next(request)
    if RAG_API_KEY:
        provided = request.headers.get("X-API-Key", "")
        if not hmac.compare_digest(provided, RAG_API_KEY):
            return JSONResponse(status_code=401, content={"detail": "Unauthorized"})
    return await call_next(request)
```

## 4. Hostinger Unlimited `.env` Configuration

```env
RAG_ENABLED=true
RAG_API_URL=https://rag.beauty-italy-erp.store
RAG_API_KEY=your_long_random_secret_here
RAG_TIMEOUT=45
RAG_CONNECT_TIMEOUT=5
RAG_MAX_UPLOAD_KB=20480
```

Then run in Hostinger SSH:
```bash
cd ~/domains/beauty-italy-erp.store/public_html/backend && php artisan config:clear && php artisan config:cache
```

## 5. ERP Endpoints

| Method | Path | Role Access | Throttle |
|---|---|---|---|
| `GET` | `/api/v1/ai/assistant/status` | All authenticated users | `erp-api` |
| `GET` | `/api/v1/ai/assistant/machines` | All authenticated users | `erp-api` |
| `GET` | `/api/v1/ai/assistant/documents` | All authenticated users | `erp-api` |
| `POST` | `/api/v1/ai/assistant/chat` | All authenticated users | `20/min` |
| `POST` | `/api/v1/ai/assistant/documents/upload` | `Admin`, `QA Manager`, `R&D Chemist` | `10/min` |
| `DELETE` | `/api/v1/ai/assistant/documents/{docId}` | `Admin`, `QA Manager`, `R&D Chemist` | `10/min` |
