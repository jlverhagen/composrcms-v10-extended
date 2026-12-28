"""Offline catalogue fixture planner. No CMS bootstrap, connection or apply mode."""
import argparse
import hashlib
import json
import re
import sys

MAX_INPUT = 65536
MAX_TARGET = 1000
MAX_FIELDS = 32
MAX_BATCH = 50


def require(condition, reason):
    if not condition:
        raise ValueError(reason)


def unique_object(pairs):
    result = dict(pairs)
    require(len(result) == len(pairs), "duplicate JSON key")
    return result


def identifier(value):
    require(type(value) is int and 1 <= value <= 2147483647, "bad database ID")
    return value


def label(value):
    require(type(value) is str and re.fullmatch(r"[A-Za-z0-9_-]{1,40}", value), "bad label")
    return value


def canonical(value):
    return json.dumps(value, sort_keys=True, separators=(",", ":")).encode("ascii")


def discover(snapshot):
    require(type(snapshot) is dict and set(snapshot) == {
        "instance", "disposable", "catalogues_installed", "category", "fields"
    }, "expected a minimal snapshot")
    require(snapshot["disposable"] is True and snapshot["catalogues_installed"] is True,
            "requires disposable catalogue snapshot")
    category = snapshot["category"]
    require(type(category) is dict and set(category) == {"id", "c_name"}, "bad category")
    catalogue = label(category["c_name"])
    fields = snapshot["fields"]
    require(type(fields) is list and 1 <= len(fields) <= MAX_FIELDS, "bad field count")
    types = {}
    for field in fields:
        require(type(field) is dict and set(field) == {"id", "c_name", "cf_type", "cf_options"},
                "bad field metadata")
        require(field["c_name"] == catalogue, "mixed catalogues")
        key = identifier(field["id"])
        require(key not in types, "duplicate field ID")
        require(field["cf_type"] in ("short_text", "long_text") and field["cf_options"] == "",
                "unsupported field type or options")
        types[key] = field["cf_type"]
    return {"instance": label(snapshot["instance"]), "category": identifier(category["id"]),
            "catalogue": catalogue, "types": types}


def plan(snapshot, seed, target, offset=0, resume=None):
    require(type(target) is int and 0 <= target <= MAX_TARGET, "bad target")
    require(type(offset) is int and 0 <= offset <= target, "bad offset")
    schema = discover(snapshot)
    identity = {"version": 1, "schema": schema, "seed": label(seed), "target": target}
    run = hashlib.sha256(canonical(identity)).hexdigest()
    require(resume == run if offset else resume is None, "resume identity mismatch")
    end = min(offset + MAX_BATCH, target)
    entries = []
    for ordinal in range(offset, end):
        key = f"fixture-{run}-{ordinal}"
        entries.append({"key": key, "category": schema["category"], "validated": 0,
                        "map": {str(i): f"{key}-field-{i}" for i in sorted(schema["types"])}})
    return {"mode": "plan-only", "run": run, "target": target, "offset": offset,
            "next": end if end < target else None, "entries": entries}


def main():
    parser = argparse.ArgumentParser(description=__doc__, allow_abbrev=False)
    parser.add_argument("--ack-disposable", action="store_true", required=True)
    parser.add_argument("--seed", required=True)
    parser.add_argument("--target", type=int, required=True)
    parser.add_argument("--offset", type=int, default=0)
    parser.add_argument("--resume")
    args = parser.parse_args()
    try:
        data = sys.stdin.buffer.read(MAX_INPUT + 1)
        require(len(data) <= MAX_INPUT, "snapshot too large")
        snapshot = json.loads(data.decode("utf-8"), object_pairs_hook=unique_object)
        result = plan(snapshot, args.seed, args.target, args.offset, args.resume)
    except (ValueError, RecursionError):
        parser.error("invalid snapshot, target, seed or resume identity")
    print(canonical(result).decode("ascii"))


if __name__ == "__main__":
    main()
