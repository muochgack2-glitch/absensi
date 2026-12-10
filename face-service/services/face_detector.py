"""
FaceDetector — wrapper InsightFace.

Tanggung jawab:
- Load model InsightFace buffalo_l sekali saat startup
- Decode foto base64 → numpy array
- Detect wajah + ekstrak face embedding (512 float)
"""

import base64
import logging
from io import BytesIO
from typing import Optional

import numpy as np
from PIL import Image

logger = logging.getLogger(__name__)

# InsightFace diimport lazy agar startup tidak crash
# jika library belum terinstall di development
try:
    import insightface
    from insightface.app import FaceAnalysis
    INSIGHTFACE_AVAILABLE = True
except ImportError:
    INSIGHTFACE_AVAILABLE = False
    logger.warning("InsightFace tidak terinstall — running in STUB mode")


class FaceDetector:
    """
    Wrapper InsightFace.
    Di-instantiate sekali di main.py sebagai singleton (app state).
    """

    def __init__(self, model_name: str = "buffalo_l"):
        self.model_name  = model_name
        self.model_loaded = False
        self._app        = None

        if not INSIGHTFACE_AVAILABLE:
            logger.warning("STUB MODE: InsightFace tidak ada. Semua deteksi return dummy data.")
            return

        try:
            logger.info(f"Loading InsightFace model: {model_name} ...")
            self._app = FaceAnalysis(
                name=model_name,
                providers=["CPUExecutionProvider"],  # ganti CUDAExecutionProvider jika ada GPU
            )
            # det_size: ukuran input deteksi — 320x320 lebih cepat, 640x640 lebih akurat
            self._app.prepare(ctx_id=0, det_size=(320, 320))
            self.model_loaded = True
            logger.info("InsightFace model loaded ✓")
        except Exception as e:
            logger.error(f"Gagal load InsightFace model: {e}")
            self.model_loaded = False

    # ──────────────────────────────────────────────
    # Public methods
    # ──────────────────────────────────────────────

    def extract_embedding(self, image_base64: str) -> tuple[Optional[list[float]], float]:
        """
        Decode base64 → detect wajah → return (embedding, quality_score).

        Returns:
            (embedding: list[float] | None, quality_score: float)
            embedding = None jika wajah tidak terdeteksi
        """
        # STUB mode
        if not INSIGHTFACE_AVAILABLE or not self.model_loaded:
            return self._stub_embedding(), 0.99

        try:
            img = self._decode_image(image_base64)
            if img is None:
                return None, 0.0

            faces = self._app.get(img)

            if not faces:
                logger.debug("Tidak ada wajah terdeteksi")
                return None, 0.0

            # Ambil wajah dengan det_score tertinggi
            best_face   = max(faces, key=lambda f: f.det_score)
            embedding   = best_face.normed_embedding.tolist()   # sudah L2-normalized
            quality     = float(best_face.det_score)

            return embedding, quality

        except Exception as e:
            logger.error(f"Error extract_embedding: {e}")
            return None, 0.0

    def average_embeddings(self, embeddings: list[list[float]]) -> list[float]:
        """
        Rata-rata beberapa embedding → 1 embedding final.
        Hasil di-normalize ulang agar tetap unit vector.
        """
        arr  = np.array(embeddings, dtype=np.float32)
        mean = arr.mean(axis=0)
        norm = np.linalg.norm(mean)
        if norm == 0:
            return mean.tolist()
        return (mean / norm).tolist()

    # ──────────────────────────────────────────────
    # Private helpers
    # ──────────────────────────────────────────────

    def _decode_image(self, image_base64: str) -> Optional[np.ndarray]:
        """
        Decode base64 string (dengan atau tanpa data URI prefix) ke numpy BGR array.
        """
        try:
            # Hapus prefix "data:image/jpeg;base64," jika ada
            if "," in image_base64:
                image_base64 = image_base64.split(",", 1)[1]

            img_bytes = base64.b64decode(image_base64)
            img_pil   = Image.open(BytesIO(img_bytes)).convert("RGB")
            img_np    = np.array(img_pil)

            # InsightFace butuh BGR
            return img_np[:, :, ::-1]

        except Exception as e:
            logger.error(f"Gagal decode image base64: {e}")
            return None

    def _stub_embedding(self) -> list[float]:
        """Return embedding acak ternormalisasi untuk STUB mode (testing tanpa InsightFace)."""
        vec  = np.random.randn(512).astype(np.float32)
        norm = np.linalg.norm(vec)
        return (vec / norm).tolist()
