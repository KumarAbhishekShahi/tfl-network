---
description: Run the full test suite (Docker if running, else native) and summarise
---
Run the tests and report results:
- If `docker compose ps --status running` shows the `app` service: run `docker compose exec -T app tests/run-all.sh`.
- Otherwise: run `tests/run-all.sh --quick`, and if a dev server is reachable at $BASE (default http://127.0.0.1:8080) also the full `tests/run-all.sh`.
Summarise passed/failed per layer (lint, unit, smoke, flows). For failures, show the failing check, the likely cause from the code, and a proposed fix — don't change code unless I ask.
