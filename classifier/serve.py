"""
Intent classifier service for the Turfz chatbot (IR-03).

Bind it to localhost only, so it can be reached by the Laravel app on the same machine:
    uvicorn serve:app --host 127.0.0.1 --port 8001        (run from the classifier/ folder)

POST /classify  {"text": "..."}  ->  {"intent": "get_price", "confidence": 0.93}
GET  /health                     ->  {"status": "ok"}

The service only returns a label and a confidence score. Laravel's
ChatbotService builds the actual answer from live database data.
"""
from functools import lru_cache
from pathlib import Path

from fastapi import FastAPI
from pydantic import BaseModel, Field

MODEL_DIR = Path(__file__).resolve().parent / "model"

app = FastAPI(title="Turfz intent classifier", version="1.0.0")


class Message(BaseModel):
    text: str = Field(..., min_length=1, max_length=500)


class Prediction(BaseModel):
    intent: str
    confidence: float


@lru_cache(maxsize=1)
def classifier():
    from transformers import pipeline  # imported lazily so /health answers quickly

    if not (MODEL_DIR / "config.json").exists():
        raise RuntimeError(f"No trained model in {MODEL_DIR}. Run `python train.py` first.")
    return pipeline("text-classification", model=str(MODEL_DIR), tokenizer=str(MODEL_DIR), top_k=1)


@app.get("/health")
def health():
    return {"status": "ok", "model_ready": (MODEL_DIR / "config.json").exists()}


@app.post("/classify", response_model=Prediction)
def classify(message: Message) -> Prediction:
    result = classifier()(message.text, truncation=True, max_length=64)
    best = result[0][0] if isinstance(result[0], list) else result[0]
    return Prediction(intent=best["label"], confidence=round(float(best["score"]), 4))
