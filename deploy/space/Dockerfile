FROM python:3.11-slim

ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1 REQUIRE_API_KEY=1 \
    HOME=/home/user MPLCONFIGDIR=/tmp/matplotlib TF_CPP_MIN_LOG_LEVEL=2
RUN apt-get update && apt-get install -y --no-install-recommends libgomp1 \
    && rm -rf /var/lib/apt/lists/* && useradd -m -u 1000 user
WORKDIR /app/histovision
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY models/ /app/models/
COPY fetch_models.py /app/fetch_models.py
RUN python /app/fetch_models.py
COPY histovision/inference/ ./inference/
USER user
EXPOSE 7860
CMD ["python", "-m", "uvicorn", "inference.app:app", "--host", "0.0.0.0", "--port", "7860", "--workers", "1", "--no-access-log"]
