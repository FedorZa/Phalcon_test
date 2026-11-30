#!/usr/bin/env bash
# End-to-end CRUD tests for /api/v1/products and /api/v1/presets.
set -euo pipefail

if ! command -v jq >/dev/null 2>&1; then
  echo "ERROR: jq is required to run this test script"
  exit 1
fi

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

TMP_BODY="$(mktemp)"
HTTP_CODE=""
PASSED=0
FAILED=0

CREATED_PRESET_IDS=()
CREATED_PRODUCT_IDS=()

cleanup() {
  for id in "${CREATED_PRESET_IDS[@]:-}"; do
    [[ -n "$id" ]] && curl -s -o /dev/null -X DELETE \
      -H "Authorization: Bearer ${TOKEN}" \
      "${BASE_URL}/api/v1/presets/${id}" || true
  done
  for id in "${CREATED_PRODUCT_IDS[@]:-}"; do
    [[ -n "$id" ]] && curl -s -o /dev/null -X DELETE \
      -H "Authorization: Bearer ${TOKEN}" \
      "${BASE_URL}/api/v1/products/${id}" || true
  done
  rm -f "$TMP_BODY"
}
trap cleanup EXIT

request() {
  local method="$1"
  local path="$2"
  local body="${3:-}"
  local auth_header="${4:-Bearer ${TOKEN}}"

  local args=(-s -o "$TMP_BODY" -w "%{http_code}" -X "$method" -H "Accept: application/json")
  if [[ -n "$auth_header" ]]; then
    args+=(-H "Authorization: ${auth_header}")
  fi
  if [[ -n "$body" ]]; then
    args+=(-H "Content-Type: application/json" -d "$body")
  fi

  HTTP_CODE="$(curl "${args[@]}" "${BASE_URL}${path}")"
}

pass() {
  PASSED=$((PASSED + 1))
  echo "PASS: $1"
}

fail() {
  FAILED=$((FAILED + 1))
  echo "FAIL: $1"
  echo "  HTTP ${HTTP_CODE}: $(cat "$TMP_BODY")"
}

assert_status() {
  local expected="$1"
  local label="$2"
  if [[ "$HTTP_CODE" == "$expected" ]]; then
    pass "$label (HTTP $HTTP_CODE)"
  else
    fail "$label (expected HTTP $expected, got $HTTP_CODE)"
  fi
}

assert_jq() {
  local expr="$1"
  local label="$2"
  if jq -e "$expr" "$TMP_BODY" >/dev/null 2>&1; then
    pass "$label"
  else
    fail "$label (jq check failed: $expr)"
  fi
}

echo "Running CRUD API tests against ${BASE_URL}"
echo "-----------------------------------------"

# 1. Auth checks
request GET "/api/v1/presets" "" "x"
assert_status 401 "GET /presets without token returns 401"

request GET "/api/v1/presets" "" "Bearer invalid-token"
assert_status 401 "GET /presets with invalid token returns 401"

# 2. Products CRUD
request POST "/api/v1/products" '{"name":"","sale_price":-10}'
assert_status 422 "POST /products rejects invalid payload"

request POST "/api/v1/products" '{"name":"CRUD Test Chair","sale_price":1500.5}'
assert_status 201 "POST /products creates product 1"
PRODUCT1_ID="$(jq -r '.id // empty' "$TMP_BODY")"
CREATED_PRODUCT_IDS+=("$PRODUCT1_ID")
assert_jq '.name == "CRUD Test Chair" and ((.sale_price | tonumber) == 1500.5) and .preset_id == null' \
  "POST /products returns created product 1 fields"

request POST "/api/v1/products" '{"name":"CRUD Test Lamp","sale_price":500}'
assert_status 201 "POST /products creates product 2"
PRODUCT2_ID="$(jq -r '.id // empty' "$TMP_BODY")"
CREATED_PRODUCT_IDS+=("$PRODUCT2_ID")

request GET "/api/v1/products/${PRODUCT1_ID}"
assert_status 200 "GET /products/{id} returns product 1"
assert_jq ".id == ${PRODUCT1_ID} and .name == \"CRUD Test Chair\"" "GET /products/{id} payload matches"

request GET "/api/v1/products?page=1&per_page=10&unassigned=1"
assert_status 200 "GET /products?unassigned=1 lists unassigned products"
assert_jq '(.data | type == "array") and (.meta.page == 1) and (.meta.per_page == 10)' \
  "GET /products returns data and meta"

request PUT "/api/v1/products/${PRODUCT1_ID}" '{"name":"CRUD Test Chair Pro","sale_price":2000}'
assert_status 200 "PUT /products/{id} updates product 1"
assert_jq '.name == "CRUD Test Chair Pro" and ((.sale_price | tonumber) == 2000)' \
  "PUT /products/{id} returns updated values"

# 3. Presets CRUD
request POST "/api/v1/presets" '{"name":"CRUD Empty Preset","price":999,"products":[]}'
assert_status 201 "POST /presets allows empty products list"
EMPTY_PRESET_ID="$(jq -r '.id // empty' "$TMP_BODY")"
CREATED_PRESET_IDS+=("$EMPTY_PRESET_ID")
assert_jq '(.products_count | tonumber) == 0 and (.products_total_price | tonumber) == 0 and .status == "available"' \
  "Empty preset has 0 count, 0 total price, available status"

request POST "/api/v1/presets" '{"name":"Bad Preset","price":-5,"products":["abc"]}'
assert_status 422 "POST /presets rejects invalid payload"

request POST "/api/v1/presets" "{\"name\":\"CRUD Full Preset\",\"price\":2200,\"products\":[${PRODUCT2_ID},${PRODUCT1_ID}]}"
assert_status 201 "POST /presets creates preset with 2 products"
PRESET_ID="$(jq -r '.id // empty' "$TMP_BODY")"
CREATED_PRESET_IDS+=("$PRESET_ID")
assert_jq '(.products_count | tonumber) == 2 and (.products_total_price | tonumber) == 2500 and (.products | length) == 2' \
  "Preset aggregates equal count=2 and total_price=2500"

request POST "/api/v1/presets" "{\"name\":\"Conflict Preset\",\"price\":1000,\"products\":[${PRODUCT1_ID}]}"
assert_status 409 "POST /presets rejects already assigned product with 409"

request GET "/api/v1/presets/${PRESET_ID}"
assert_status 200 "GET /presets/{id} returns preset details"
assert_jq ".id == ${PRESET_ID} and (.products | length) == 2" "GET /presets/{id} includes products"

request GET "/api/v1/presets?status=available&sort=products_total_price&order=asc&page=1&per_page=10"
assert_status 200 "GET /presets with filter and sort succeeds"
assert_jq '(.data | type == "array") and (.meta.page == 1) and (.meta.per_page == 10)' \
  "GET /presets returns data and meta"

# 4. Aggregate recalculation when product price changes
request PUT "/api/v1/products/${PRODUCT1_ID}" '{"name":"CRUD Test Chair Pro","sale_price":3000}'
assert_status 200 "PUT /products/{id} updates price of assigned product"

request GET "/api/v1/presets/${PRESET_ID}"
assert_status 200 "GET /presets/{id} after product price change"
assert_jq '(.products_total_price | tonumber) == 3500' \
  "Preset products_total_price recalculated to 3500"

# 5. Update preset composition (detach product 2)
request PUT "/api/v1/presets/${PRESET_ID}" "{\"name\":\"CRUD Preset Updated\",\"price\":2800,\"products\":[${PRODUCT1_ID}]}"
assert_status 200 "PUT /presets/{id} updates preset composition"
assert_jq '.name == "CRUD Preset Updated" and (.products_count | tonumber) == 1 and (.products_total_price | tonumber) == 3000' \
  "Updated preset has count=1 and total_price=3000"

request GET "/api/v1/products/${PRODUCT2_ID}"
assert_status 200 "GET /products/{id} for detached product 2"
assert_jq '.preset_id == null' "Product 2 was detached from preset"

# 6. Booking and booked-preset protection
request POST "/api/v1/presets/${PRESET_ID}/book"
assert_status 200 "POST /presets/{id}/book books preset"
assert_jq '.status == "booked"' "Preset status changed to booked"

request POST "/api/v1/presets/${PRESET_ID}/book"
assert_status 409 "Second POST /presets/{id}/book returns 409"

request DELETE "/api/v1/products/${PRODUCT1_ID}"
assert_status 409 "DELETE /products/{id} from booked preset returns 409"

# 7. Delete presets and products
request DELETE "/api/v1/presets/${PRESET_ID}"
assert_status 204 "DELETE /presets/{id} deletes preset"

request GET "/api/v1/presets/${PRESET_ID}"
assert_status 404 "GET deleted preset returns 404"

request GET "/api/v1/products/${PRODUCT1_ID}"
assert_status 200 "Product 1 still exists after preset deletion"
assert_jq '.preset_id == null' "Product 1 preset_id reset to null"

request DELETE "/api/v1/presets/${EMPTY_PRESET_ID}"
assert_status 204 "DELETE /presets/{id} deletes empty preset"

request DELETE "/api/v1/products/${PRODUCT1_ID}"
assert_status 204 "DELETE /products/{id} deletes product 1"

request DELETE "/api/v1/products/${PRODUCT2_ID}"
assert_status 204 "DELETE /products/{id} deletes product 2"

request GET "/api/v1/products/${PRODUCT1_ID}"
assert_status 404 "GET deleted product returns 404"

echo "-----------------------------------------"
echo "Passed: ${PASSED}, Failed: ${FAILED}"

if [[ "$FAILED" -gt 0 ]]; then
  exit 1
fi
