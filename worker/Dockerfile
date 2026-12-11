# Kanzlist – Worker (WhisperX + pyannote)
# Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.

FROM python:3.11-slim

ENV PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1 \
    HF_HOME=/models/huggingface \
    TORCH_HOME=/models/torch \
    NLTK_DATA=/models/nltk

RUN apt-get update \
 && apt-get install -y --no-install-recommends ffmpeg libsndfile1 \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY requirements.txt .
RUN pip install -r requirements.txt

# faster-whisper/ctranslate2 braucht cuDNN 9 + cuBLAS 12 -> die kommen als pip-Pakete mit torch mit
ENV LD_LIBRARY_PATH=/usr/local/lib/python3.11/site-packages/nvidia/cudnn/lib:/usr/local/lib/python3.11/site-packages/nvidia/cublas/lib

COPY worker.py .
CMD ["python", "worker.py"]
