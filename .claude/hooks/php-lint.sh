#!/usr/bin/env bash
# PostToolUse hook: lint any PHP file Claude just edited/wrote. Blocks (exit 2) with the error so Claude fixes it.
f=$(php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j["tool_input"]["file_path"] ?? "";' 2>/dev/null)
[[ "$f" == *.php ]] || exit 0
out=$(php -l "$f" 2>&1) || { echo "$out" >&2; exit 2; }
exit 0
