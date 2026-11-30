#!/usr/bin/env bash
# Concurrent booking race check: exactly one of N parallel requests must succeed.
set -euo pipefail

CLI_BASE_URL="${BASE_URL:-}"
CLI_API_TOKEN="${API_TOKEN:-}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${SCRIPT_DIR}/../.env"

if [[ -f "$ENV_FILE" ]]; then
  set -a
  # shellcheck disable=SC1090
  source "$ENV_FILE"
  set +a
fi

BASE_URL="${CLI_BASE_URL:-${BASE_URL:-https://test-phoenix.ddev.site}}"
TOKEN="${CLI_API_TOKEN:-${API_TOKEN:-dev-secret-token}}"
PRESET_ID="${PRESET_ID:-1}"
PARALLEL="${PARALLEL:-20}"
TMP_DIR="$(mktemp -d)"

cleanup() {
  rm -rf "$TMP_DIR"
}
trap cleanup EXIT

echo "Booking preset #${PRESET_ID} with ${PARALLEL} parallel requests against ${BASE_URL}"

for i in $(seq 1 "$PARALLEL"); do
  (
    code=$(curl -s -o "$TMP_DIR/body_$i.json" -w "%{http_code}" \
      -X POST \
      -H "Authorization: Bearer ${TOKEN}" \
      -H "Accept: application/json" \
      "${BASE_URL}/api/v1/presets/${PRESET_ID}/book")
    echo "$code" > "$TMP_DIR/code_$i.txt"
  ) &
done
wait

ok=0
conflict=0
other=0
for i in $(seq 1 "$PARALLEL"); do
  code=$(cat "$TMP_DIR/code_$i.txt")
  case "$code" in
    200) ok=$((ok + 1)) ;;
    409) conflict=$((conflict + 1)) ;;
    *) other=$((other + 1)); echo "Unexpected HTTP $code for worker $i:"; cat "$TMP_DIR/body_$i.json"; echo ;;
  esac
done

echo "OK(200)=${ok} CONFLICT(409)=${conflict} OTHER=${other}"

if [[ "$ok" -eq 1 && "$other" -eq 0 ]]; then
  echo "PASS: exactly one booking succeeded"
  exit 0
fi

echo "FAIL: expected exactly one 200 and the rest 409"
exit 1
