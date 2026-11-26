"""
Fine-tunes DistilBERT for intent classification (Section 5.3.4).

    pip install -r classifier/requirements.txt
    python classifier/train.py

Hyperparameters: distilbert-base-uncased, learning rate 2e-5, batch size 16,
4 epochs, max length 64 tokens, seed 42. The epoch with the best validation
macro-F1 is kept. Results on the held-out test split are printed and saved to
model/test_report.json for Table 5.7.
"""
import json
from pathlib import Path

import numpy as np
import torch
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix, f1_score
from transformers import (
    AutoModelForSequenceClassification,
    AutoTokenizer,
    DataCollatorWithPadding,
    Trainer,
    TrainingArguments,
    set_seed,
)

from prepare_data import DATA, load, main as prepare

HERE = Path(__file__).resolve().parent
MODEL_DIR = HERE / "model"
CHECKPOINT = "distilbert-base-uncased"
INTENTS = [
    "check_availability", "get_price", "how_to_book", "cancel_booking",
    "opening_hours", "location", "greeting", "out_of_scope",
]
CONFIDENCE_THRESHOLD = 0.60  # same value as config/turfz.php
SEED = 42


class IntentDataset(torch.utils.data.Dataset):
    def __init__(self, rows, tokenizer):
        self.enc = tokenizer([r["text"] for r in rows], truncation=True, max_length=64)
        self.labels = [INTENTS.index(r["intent"]) for r in rows]

    def __len__(self):
        return len(self.labels)

    def __getitem__(self, i):
        item = {k: torch.tensor(v[i]) for k, v in self.enc.items()}
        item["labels"] = torch.tensor(self.labels[i])
        return item


def metrics(pred):
    y_true = pred.label_ids
    y_pred = pred.predictions.argmax(-1)
    return {"accuracy": accuracy_score(y_true, y_pred), "macro_f1": f1_score(y_true, y_pred, average="macro")}


def main():
    set_seed(SEED)
    prepare()  # (re)create train/val/test splits
    train_rows, val_rows, test_rows = (load(DATA / f"{n}.csv") for n in ("train", "val", "test"))

    tokenizer = AutoTokenizer.from_pretrained(CHECKPOINT)
    model = AutoModelForSequenceClassification.from_pretrained(
        CHECKPOINT,
        num_labels=len(INTENTS),
        id2label=dict(enumerate(INTENTS)),
        label2id={l: i for i, l in enumerate(INTENTS)},
    )

    args = TrainingArguments(
        output_dir=str(HERE / "runs"),
        learning_rate=2e-5,
        per_device_train_batch_size=16,
        per_device_eval_batch_size=32,
        num_train_epochs=4,
        eval_strategy="epoch",
        save_strategy="epoch",
        load_best_model_at_end=True,
        metric_for_best_model="macro_f1",
        greater_is_better=True,
        save_total_limit=1,
        seed=SEED,
        logging_steps=10,
        report_to=[],
    )
    trainer = Trainer(
        model=model,
        args=args,
        train_dataset=IntentDataset(train_rows, tokenizer),
        eval_dataset=IntentDataset(val_rows, tokenizer),
        data_collator=DataCollatorWithPadding(tokenizer),
        compute_metrics=metrics,
    )
    trainer.train()

    # Held-out test evaluation, including the effect of the confidence threshold.
    out = trainer.predict(IntentDataset(test_rows, tokenizer))
    probs = torch.softmax(torch.tensor(out.predictions), dim=-1).numpy()
    y_true = out.label_ids
    y_pred = probs.argmax(-1)
    oos = INTENTS.index("out_of_scope")
    y_thresh = np.where(probs.max(-1) < CONFIDENCE_THRESHOLD, oos, y_pred)

    report = {
        "test_examples": int(len(y_true)),
        "accuracy": float(accuracy_score(y_true, y_pred)),
        "macro_f1": float(f1_score(y_true, y_pred, average="macro")),
        "accuracy_with_threshold": float(accuracy_score(y_true, y_thresh)),
        "macro_f1_with_threshold": float(f1_score(y_true, y_thresh, average="macro")),
        "labels": INTENTS,
        "confusion_matrix": confusion_matrix(y_true, y_pred, labels=range(len(INTENTS))).tolist(),
        "per_intent": classification_report(
            y_true, y_pred, labels=range(len(INTENTS)), target_names=INTENTS, output_dict=True, zero_division=0
        ),
    }

    MODEL_DIR.mkdir(exist_ok=True)
    trainer.save_model(str(MODEL_DIR))
    tokenizer.save_pretrained(str(MODEL_DIR))
    (MODEL_DIR / "test_report.json").write_text(json.dumps(report, indent=2))

    print(classification_report(y_true, y_pred, labels=range(len(INTENTS)), target_names=INTENTS, zero_division=0))
    print(f"Accuracy {report['accuracy']:.3f} | macro-F1 {report['macro_f1']:.3f} | "
          f"with 0.60 threshold: accuracy {report['accuracy_with_threshold']:.3f}")
    print(f"Model saved to {MODEL_DIR}")


if __name__ == "__main__":
    main()
