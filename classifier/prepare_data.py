"""
Splits data/intents.csv into train / validation / test sets (70/15/15).

* Stratified by intent, so rare intents appear in every split.
* Paraphrases of the same question share a `group` and are kept in the same
  split, so the test set never contains a reworded copy of a training example.

Pure Python (no third-party packages), so it runs anywhere:
    python classifier/prepare_data.py
"""
import csv
import random
from collections import defaultdict
from pathlib import Path

HERE = Path(__file__).resolve().parent
DATA = HERE / "data"
SEED = 42
RATIOS = {"train": 0.70, "val": 0.15, "test": 0.15}


def load(path: Path) -> list[dict]:
    with path.open(encoding="utf-8") as f:
        return [r for r in csv.DictReader(f) if r["text"].strip()]


def split(rows: list[dict], seed: int = SEED) -> dict[str, list[dict]]:
    rng = random.Random(seed)
    by_intent: dict[str, dict[str, list[dict]]] = defaultdict(lambda: defaultdict(list))
    for r in rows:
        by_intent[r["intent"]][r.get("group") or r["text"]].append(r)

    out = {name: [] for name in RATIOS}
    for intent in sorted(by_intent):
        groups = list(by_intent[intent].values())
        rng.shuffle(groups)
        total = sum(len(g) for g in groups)
        targets = {"test": round(total * RATIOS["test"]), "val": round(total * RATIOS["val"])}
        counts = {"test": 0, "val": 0}
        for g in groups:
            # Fill test, then validation, then everything else goes to training.
            if counts["test"] < max(1, targets["test"]) and len(groups) >= 3:
                out["test"].extend(g)
                counts["test"] += len(g)
            elif counts["val"] < max(1, targets["val"]) and len(groups) >= 3:
                out["val"].extend(g)
                counts["val"] += len(g)
            else:
                out["train"].extend(g)
    return out


def write(rows: list[dict], path: Path) -> None:
    with path.open("w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=["text", "intent", "group"])
        w.writeheader()
        for r in rows:
            w.writerow({"text": r["text"], "intent": r["intent"], "group": r.get("group", "")})


def main() -> None:
    rows = load(DATA / "intents.csv")
    parts = split(rows)
    for name, part in parts.items():
        write(part, DATA / f"{name}.csv")
        print(f"{name:5s}: {len(part):4d} examples")
    leaked = {r["group"] for r in parts["test"]} & {r["group"] for r in parts["train"]}
    assert not leaked, f"paraphrase groups leaked between train and test: {leaked}"


if __name__ == "__main__":
    main()
