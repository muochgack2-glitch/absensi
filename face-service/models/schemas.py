"""
Pydantic schemas — request & response models untuk semua endpoint.
"""

from pydantic import BaseModel, Field
from typing import Optional


# ──────────────────────────────────────────────
# /enroll
# ──────────────────────────────────────────────

class EnrollRequest(BaseModel):
    images: list[str] = Field(..., min_length=1, max_length=5,
                              description="1–5 foto base64 (JPEG/PNG)")

class EnrollResponse(BaseModel):
    success: bool
    embedding: Optional[list[float]]
    embedding_size: int
    quality_score: float
    faces_detected: int
    faces_used: int
    message: str


# ──────────────────────────────────────────────
# /verify
# ──────────────────────────────────────────────

class VerifyRequest(BaseModel):
    embedding_db: list[float] = Field(...,
                                      description="512 float dari kolom face_embedding DB")
    image: str = Field(..., description="Foto live base64 (JPEG/PNG)")

class VerifyResponse(BaseModel):
    match: bool
    similarity: float
    status: str          # match | mismatch | no_face | not_enrolled
    threshold_used: float
    message: str


# ──────────────────────────────────────────────
# /seed  (batch enrollment)
# ──────────────────────────────────────────────

class SeedStudent(BaseModel):
    student_id: int
    image: str           # base64 foto profil

class SeedRequest(BaseModel):
    students: list[SeedStudent] = Field(..., min_length=1)

class SeedResult(BaseModel):
    student_id: int
    success: bool
    embedding: Optional[list[float]]
    quality_score: float
    message: str

class SeedResponse(BaseModel):
    success: bool
    total: int
    enrolled: int
    failed: int
    results: list[SeedResult]


# ──────────────────────────────────────────────
# /health
# ──────────────────────────────────────────────

class HealthResponse(BaseModel):
    status: str           # ok | loading | error
    model_loaded: bool
    model_name: str
    version: str
