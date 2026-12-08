#!/bin/bash
# Uji stabilitas & beban Dapodik 2027
ROOT="$( cd "$( dirname "${BASH_SOURCE[0]}" )/.." &> /dev/null && pwd )"
WEBROOT="$ROOT/app/dataweb/apps/web"
BASE="${BASE:-http://localhost:5774}"
PASS=0; FAIL=0
declare -a BAD

note() { echo "--- $1"; }

# ---------- A. Load sekuensial ----------
note "A. 300 request sekuensial"
fail=0; codes=""
for i in $(seq 1 300); do
  c=$(curl -s -o /dev/null -w "%{http_code}" --max-time 20 "$BASE/" 2>/dev/null)
  [[ "$c" != "200" ]] && { fail=$((fail+1)); codes="$codes $c"; }
done
echo "    gagal: $fail/300  (kode aneh:$codes)"
[[ $fail -eq 0 ]] && PASS=$((PASS+1)) || { FAIL=$((FAIL+1)); BAD+=("Load sekuensial: $fail gagal"); }

# ---------- B. Beban bersamaan ----------
note "B. 20 koneksi x 15 request bersamaan"
for round in $(seq 1 15); do
  for j in $(seq 1 20); do
    curl -s -o /dev/null -w "%{http_code}\n" --max-time 25 "$BASE/" 2>/dev/null &
  done
  wait
done > /tmp/opencode/concurrent_codes.txt
tot=$(wc -l < /tmp/opencode/concurrent_codes.txt)
ok=$(grep -c "^200$" /tmp/opencode/concurrent_codes.txt)
echo "    total: $tot   200: $ok   gagal: $((tot-ok))"
if [[ $ok -eq $tot ]]; then PASS=$((PASS+1)); else FAIL=$((FAIL+1)); BAD+=("Beban bersamaan: $((tot-ok)) gagal dari $tot"); fi

# ---------- C. Aset statis saat beban ----------
note "C. 100 request aset statis"
fail=0
for i in $(seq 1 100); do
  c=$(curl -s -o /dev/null -w "%{http_code}" --max-time 15 "$BASE/resources/images/logo_dapodik_circle.png" 2>/dev/null)
  [[ "$c" != "200" ]] && fail=$((fail+1))
done
echo "    gagal: $fail/100"
[[ $fail -eq 0 ]] && PASS=$((PASS+1)) || { FAIL=$((FAIL+1)); BAD+=("Aset statis: $fail gagal"); }

# ---------- D. Endpoint API bersamaan ----------
note "D. API bersamaan (38 endpoint x 5)"
eps=$(grep -rao "customrest/[a-zA-Z0-9_/-]*" $WEBROOT/ 2>/dev/null \
      | sed 's/.*://' | sed 's#/$##' | sort -u)
tot=0; ok=0
for ep in $eps; do
  for j in $(seq 1 5); do
    c=$(curl -s -o /dev/null -w "%{http_code}" --max-time 20 "$BASE/$ep" 2>/dev/null)
    tot=$((tot+1))
    [[ "$c" =~ ^(200|400|401|403|404|405|422)$ ]] && ok=$((ok+1))
  done
done
echo "    total: $tot   sesuai harapan: $ok   tak terduga: $((tot-ok))"
[[ $ok -eq $tot ]] && PASS=$((PASS+1)) || { FAIL=$((FAIL+1)); BAD+=("API bersamaan: $((tot-ok)) tak terduga"); }

# ---------- E. Input berbahaya lintas endpoint ----------
note "E. Input berbahaya lintas endpoint"
payloads=("'" "%00" "../../etc/passwd" "<script>alert(1)</script>" \
          "x')%20OR%20('1'%3D'1" "%27%20OR%201%3D1--" "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa")
tot=0; crashes=0
for ep in ceksekolah ptk pesertaDidikList getKonfirmSync getLastPesan; do
  for p in "${payloads[@]}"; do
    c=$(curl -s -o /dev/null -w "%{http_code}" --max-time 20 -X POST -d "username=$p" "$BASE/customrest/$ep" 2>/dev/null)
    tot=$((tot+1))
    # HTTP 500 / 000 dianggap crash
    if [[ "$c" == "500" || "$c" == "000" ]]; then crashes=$((crashes+1)); fi
  done
done
echo "    total: $tot   crash (500/000): $crashes"
# 500 pada input kutip memang diketahui (SQL injection bawaan aplikasi) - dilaporkan terpisah
if [[ $crashes -eq 0 ]]; then PASS=$((PASS+1)); else FAIL=$((FAIL+1)); BAD+=("Input berbahaya: $crashes dari $tot memicu 500/000"); fi

# ---------- F. Ketahanan setelah beban ----------
note "F. Pemeriksaan setelah beban"
c=$(curl -s -o /dev/null -w "%{http_code}" --max-time 20 "$BASE/")
echo "    GET / -> $c"
[[ "$c" == "200" ]] && PASS=$((PASS+1)) || { FAIL=$((FAIL+1)); BAD+=("Setelah beban: HTTP $c"); }

echo ""
echo "=============================================="
echo " RINGKASAN STABILITAS"
echo " LULUS: $PASS   GAGAL: $FAIL"
echo "=============================================="
if [[ ${#BAD[@]} -gt 0 ]]; then
  echo "DETAIL:"
  for b in "${BAD[@]}"; do echo "  - $b"; done
fi
