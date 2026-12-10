"""
Router /enroll — mendaftarkan wajah siswa dari 1–5 foto.
"""

import logging
from fastapi import APIRouter, Request

from models.schemas import EnrollRequest, EnrollResponse, SeedRequest, SeedResponse, SeedResult

logger = logging.getLogger(__name__)
router = APIRouter()


@router.post("/enroll", response_model=EnrollResponse)
async def enroll(request: Request, body: EnrollRequest):
    """
    Enrollment wajah dari 1–5 foto.
    Mengembalikan embedding rata-rata siap simpan ke DB.
    """
    detector = request.app.state.detector

    embeddings   = []
    quality_sum  = 0.0
    detected     = 0

    for img_b64 in body.images:
        embedding, quality = detector.extract_embedding(img_b64)

        if embedding is None:
            logger.debug("Satu foto tidak terdeteksi wajah, dilewati")
            continue

        detected    += 1
        quality_sum += quality
        embeddings.append(embedding)

    if not embeddings:
        return EnrollResponse(
            success        = False,
            embedding      = None,
            embedding_size = 0,
            quality_score  = 0.0,
            faces_detected = detected,
            faces_used     = 0,
            message        = "Tidak ada wajah terdeteksi di semua foto",
        )

    final_embedding = detector.average_embeddings(embeddings)
    avg_quality     = round(quality_sum / detected, 4)

    logger.info(f"Enrollment berhasil: {detected}/{len(body.images)} foto, quality={avg_quality}")

    return EnrollResponse(
        success        = True,
        embedding      = final_embedding,
        embedding_size = len(final_embedding),
        quality_score  = avg_quality,
        faces_detected = detected,
        faces_used     = detected,
        message        = f"Enrollment berhasil dari {detected} foto",
    )


@router.post("/seed", response_model=SeedResponse)
async def seed(request: Request, body: SeedRequest):
    """
    Batch enrollment dari banyak siswa sekaligus.
    Dipanggil oleh Artisan command face:seed-embeddings.
    """
    detector = request.app.state.detector
    results  = []
    enrolled = 0
    failed   = 0

    for student in body.students:
        embedding, quality = detector.extract_embedding(student.image)

        if embedding is None:
            failed += 1
            results.append(SeedResult(
                student_id    = student.student_id,
                success       = False,
                embedding     = None,
                quality_score = 0.0,
                message       = "Tidak ada wajah terdeteksi",
            ))
            logger.warning(f"Seed gagal: student_id={student.student_id}")
        else:
            enrolled += 1
            results.append(SeedResult(
                student_id    = student.student_id,
                success       = True,
                embedding     = embedding,
                quality_score = round(quality, 4),
                message       = "OK",
            ))
            logger.info(f"Seed OK: student_id={student.student_id}, quality={quality:.3f}")

    return SeedResponse(
        success  = True,
        total    = len(body.students),
        enrolled = enrolled,
        failed   = failed,
        results  = results,
    )
