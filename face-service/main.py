"""
Face Recognition Service — FastAPI
===================================
Entry point utama. Jalankan via:
    uvicorn main:app --host 127.0.0.1 --port 8001 --workers 2

Endpoints:
    GET  /health    — cek status service & model
    POST /enroll    — enrollment wajah siswa (1–5 foto)
    POST /seed      — batch enrollment (dipanggil Artisan command)
    POST /verify    — verifikasi wajah live vs embedding DB
"""

import logging
import os
from contextlib import asynccontextmanager

from dotenv import load_dotenv
from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

from models.schemas import HealthResponse
from routers import enroll as enroll_router
from routers import verify as verify_router
from services.face_detector import FaceDetector
from services.matcher import FaceMatcher

# ──────────────────────────────────────────────
# Config
# ──────────────────────────────────────────────

load_dotenv()

VERSION             = "1.0.0"
INTERNAL_API_KEY    = os.getenv("FACE_SERVICE_API_KEY", "")
MODEL_NAME          = os.getenv("INSIGHTFACE_MODEL", "buffalo_l")
SIMILARITY_THRESHOLD = float(os.getenv("SIMILARITY_THRESHOLD", "0.55"))

logging.basicConfig(
    level   = logging.INFO,
    format  = "%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    datefmt = "%Y-%m-%d %H:%M:%S",
)
logger = logging.getLogger(__name__)


# ──────────────────────────────────────────────
# Lifespan — load model saat startup
# ──────────────────────────────────────────────

@asynccontextmanager
async def lifespan(app: FastAPI):
    """Load InsightFace model saat startup, cleanup saat shutdown."""
    logger.info("=== Face Service Starting ===")
    logger.info(f"Model     : {MODEL_NAME}")
    logger.info(f"Threshold : {SIMILARITY_THRESHOLD}")
    logger.info(f"Version   : {VERSION}")

    # Singleton — satu instance per worker process
    app.state.detector = FaceDetector(model_name=MODEL_NAME)
    app.state.matcher  = FaceMatcher(threshold=SIMILARITY_THRESHOLD)

    if app.state.detector.model_loaded:
        logger.info("=== Face Service Ready ===")
    else:
        logger.warning("=== Face Service Ready (STUB/NO MODEL) ===")

    yield

    logger.info("=== Face Service Shutting Down ===")


# ──────────────────────────────────────────────
# App
# ──────────────────────────────────────────────

app = FastAPI(
    title       = "Face Recognition Service",
    description = "Internal service untuk face enrollment & verification. Hanya diakses dari localhost.",
    version     = VERSION,
    lifespan    = lifespan,
    docs_url    = "/docs",   # Bisa diakses di http://127.0.0.1:8001/docs
    redoc_url   = None,
)

# CORS — tidak perlu karena hanya diakses dari Laravel (server yang sama)
# Dibiarkan ketat: hanya localhost
app.add_middleware(
    CORSMiddleware,
    allow_origins  = ["http://127.0.0.1", "http://localhost"],
    allow_methods  = ["GET", "POST"],
    allow_headers  = ["*"],
)


# ──────────────────────────────────────────────
# Auth Middleware
# ──────────────────────────────────────────────

@app.middleware("http")
async def validate_api_key(request: Request, call_next):
    """
    Validasi header X-Internal-Key untuk semua endpoint kecuali /health dan /docs.
    """
    public_paths = {"/health", "/docs", "/openapi.json"}

    if request.url.path not in public_paths:
        key = request.headers.get("X-Internal-Key", "")

        if not INTERNAL_API_KEY:
            logger.warning("FACE_SERVICE_API_KEY belum diset di .env — auth dinonaktifkan sementara")
        elif key != INTERNAL_API_KEY:
            logger.warning(f"Auth gagal: path={request.url.path}, ip={request.client.host}")
            return JSONResponse(
                status_code = 401,
                content     = {
                    "error"  : "Unauthorized",
                    "message": "Missing or invalid API key",
                },
            )

    return await call_next(request)


# ──────────────────────────────────────────────
# Routes
# ──────────────────────────────────────────────

@app.get("/health", response_model=HealthResponse, tags=["System"])
async def health(request: Request):
    """Cek apakah service berjalan dan model sudah ter-load."""
    detector = request.app.state.detector
    status   = "ok" if detector.model_loaded else "loading"

    return HealthResponse(
        status       = status,
        model_loaded = detector.model_loaded,
        model_name   = detector.model_name,
        version      = VERSION,
    )

app.include_router(enroll_router.router, tags=["Enrollment"])
app.include_router(verify_router.router, tags=["Verification"])


# ──────────────────────────────────────────────
# Dev runner (python main.py)
# ──────────────────────────────────────────────

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(
        "main:app",
        host    = "127.0.0.1",
        port    = int(os.getenv("PORT", 8001)),
        reload  = True,   # dev only — matikan di produksi
        workers = 1,      # dev only — gunakan --workers 2 via Supervisor
    )
