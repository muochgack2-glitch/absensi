"""
Matcher — cosine similarity menggunakan scikit-learn.

Ganti FAISS karena untuk skala <5000 siswa, numpy/scikit-learn
jauh lebih ringan, mudah debug, dan performa setara.
"""

import logging
import numpy as np

logger = logging.getLogger(__name__)


class FaceMatcher:
    """
    Hitung similarity antara dua embedding dan tentukan apakah cocok.
    Stateless — tidak menyimpan index, cukup compare on-the-fly.
    """

    def __init__(self, threshold: float = 0.55):
        """
        Args:
            threshold: Batas minimum similarity untuk dianggap cocok.
                       Default 0.55 — tuning di Fase 4 berdasarkan data nyata.
        """
        self.threshold = threshold

    def similarity(self, embedding_a: list[float], embedding_b: list[float]) -> float:
        """
        Hitung cosine similarity antara dua embedding.

        Karena InsightFace sudah menghasilkan normed_embedding (L2-normalized),
        cosine similarity = dot product saja.

        Returns:
            float: 0.0 – 1.0 (1.0 = identik)
        """
        try:
            a = np.array(embedding_a, dtype=np.float32)
            b = np.array(embedding_b, dtype=np.float32)

            # Pastikan sudah ternormalisasi (jaga-jaga)
            a_norm = np.linalg.norm(a)
            b_norm = np.linalg.norm(b)

            if a_norm == 0 or b_norm == 0:
                return 0.0

            a = a / a_norm
            b = b / b_norm

            score = float(np.dot(a, b))

            # Clamp ke [0, 1] — dot product bisa sedikit negatif karena float precision
            return max(0.0, min(1.0, score))

        except Exception as e:
            logger.error(f"Error menghitung similarity: {e}")
            return 0.0

    def is_match(self, embedding_a: list[float], embedding_b: list[float]) -> tuple[bool, float]:
        """
        Bandingkan dua embedding dan return (cocok?, skor).

        Returns:
            (match: bool, similarity: float)
        """
        score = self.similarity(embedding_a, embedding_b)
        return score >= self.threshold, score
