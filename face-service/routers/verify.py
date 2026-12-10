"""
Router /verify — verifikasi wajah live vs embedding dari DB.
"""

import logging
from fastapi import APIRouter, Request

from models.schemas import VerifyRequest, VerifyResponse

logger = logging.getLogger(__name__)
router = APIRouter()


@router.post("/verify", response_model=VerifyResponse)
async def verify(request: Request, body: VerifyRequest):
    """
    Verifikasi apakah wajah di foto live cocok dengan embedding DB.

    Status yang mungkin:
    - match       : wajah cocok (similarity >= threshold)
    - mismatch    : wajah tidak cocok
    - no_face     : wajah tidak terdeteksi di foto live
    - not_enrolled: embedding_db kosong (siswa belum enrollment)
    """
    detector = request.app.state.detector
    matcher  = request.app.state.matcher

    # Siswa belum enrollment
    if not body.embedding_db:
        return VerifyResponse(
            match          = False,
            similarity     = 0.0,
            status         = "not_enrolled",
            threshold_used = matcher.threshold,
            message        = "Siswa belum enrollment wajah",
        )

    # Ekstrak embedding dari foto live
    live_embedding, quality = detector.extract_embedding(body.image)

    if live_embedding is None:
        logger.debug("Verifikasi: wajah tidak terdeteksi di foto live")
        return VerifyResponse(
            match          = False,
            similarity     = 0.0,
            status         = "no_face",
            threshold_used = matcher.threshold,
            message        = "Wajah tidak terdeteksi di foto",
        )

    # Bandingkan dengan embedding DB
    is_match, score = matcher.is_match(body.embedding_db, live_embedding)

    status  = "match" if is_match else "mismatch"
    message = "Wajah cocok" if is_match else "Wajah tidak cocok"

    logger.info(f"Verify: status={status}, similarity={score:.4f}, threshold={matcher.threshold}")

    return VerifyResponse(
        match          = is_match,
        similarity     = round(score, 4),
        status         = status,
        threshold_used = matcher.threshold,
        message        = message,
    )
