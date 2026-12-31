"""Machine-check the K06 item-level table and OpenAPI trace; structural coverage only."""
import json
import re
from pathlib import Path

model = json.loads(Path("contracts/physical-model-v0.2.json").read_text(encoding="utf-8"))
spec = json.loads(Path("contracts/openapi-v1.json").read_text(encoding="utf-8"))
trace = Path("contracts/06-I02-SEMANTIC-TRACE.md").read_text(encoding="utf-8")

def section(start, end):
    a = trace.index(start) + len(start)
    b = trace.index(end, a)
    return trace[a:b]

table_section = section("## Table-by-table", "## Candidate model decisions")
trace_tables = re.findall(r"^\| ([a-z][a-z0-9_]*) \|", table_section, re.M)
model_tables = set(model["tables"])
if len(trace_tables) != len(set(trace_tables)):
    raise AssertionError("duplicate table rows in I02 trace")
if set(trace_tables) != model_tables:
    raise AssertionError({
        "missing_trace_rows": sorted(model_tables - set(trace_tables)),
        "unknown_trace_rows": sorted(set(trace_tables) - model_tables),
    })

operation_section = section("## Operation-by-operation", "## v0.2.8 additions")
trace_ops = re.findall(
    r"^\| (GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS|TRACE) (\S+) \| ([A-Za-z0-9_]+) \|",
    operation_section,
    re.M,
)
if len(trace_ops) != len(set(trace_ops)):
    raise AssertionError("duplicate method/path/operationId rows in I02 trace")

spec_ops = set()
for path, item in spec["paths"].items():
    for method, operation in item.items():
        if method.lower() in {"get", "post", "put", "patch", "delete", "head", "options", "trace"}:
            spec_ops.add((method.upper(), path, operation["operationId"]))
if set(trace_ops) != spec_ops:
    raise AssertionError({
        "missing_trace_operations": sorted(spec_ops - set(trace_ops)),
        "unknown_trace_operations": sorted(set(trace_ops) - spec_ops),
    })

if len(trace_tables) != len(model_tables):
    raise AssertionError("table trace count mismatch")
if len(trace_ops) != len(spec_ops):
    raise AssertionError("operation trace count mismatch")
print(f"PASS I02 semantic inventory: {len(trace_tables)} physical tables and {len(trace_ops)} OpenAPI operations match exact names and routes.")
print("Structural trace coverage only; domain semantic acceptance and runtime implementation remain separate gates.")
