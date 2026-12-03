#!/usr/bin/env bash
# Control Toxiproxy for the "smtp" proxy (Mailpit behind it). Usage:
#   toxics.sh latency [ms] [jitter_ms]   default 125 / 75  => 50-200 ms per SMTP read/write
#   toxics.sh reset [toxicity]           default 0.05      => ~5% of connections get a TCP RST
#   toxics.sh slow [bytes_per_s]         default 2000      => bandwidth cap
#   toxics.sh off                        remove all toxics
#   toxics.sh status
set -euo pipefail
API="${TOXIPROXY_API:-http://127.0.0.1:8474}"
P="$API/proxies/smtp/toxics"

add() { # add <name> <type> <json attributes> [toxicity]
  curl -fsS -X DELETE "$P/$1" >/dev/null 2>&1 || true
  curl -fsS -X POST "$P" -H 'Content-Type: application/json' \
    -d "{\"name\":\"$1\",\"type\":\"$2\",\"stream\":\"downstream\",\"toxicity\":${4:-1.0},\"attributes\":$3}"
  echo
}

case "${1:-status}" in
  latency) add latency latency "{\"latency\":${2:-125},\"jitter\":${3:-75}}" ;;
  reset)   add reset reset_peer '{"timeout":0}' "${2:-0.05}" ;;
  slow)    add slow bandwidth "{\"rate\":$(( ${2:-2000} / 1000 > 0 ? ${2:-2000} / 1000 : 1 ))}" ;;
  off)     for t in latency reset slow; do curl -fsS -X DELETE "$P/$t" >/dev/null 2>&1 || true; done; echo "toxics removed" ;;
  status)  curl -fsS "$P"; echo ;;
  *) sed -n 2,9p "$0"; exit 1 ;;
esac
