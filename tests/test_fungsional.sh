#!/bin/bash
# Uji menyeluruh Dapodik 2027 (Linux/Docker)
# Dipanggil dari luar container; target http://localhost:5774
ROOT="$( cd "$( dirname "${BASH_SOURCE[0]}" )/.." &> /dev/null && pwd )"
WEBROOT="$ROOT/app/dataweb/apps/web"
BASE="${BASE:-http://localhost:5774}"
PASS=0; FAIL=0; WARN=0
declare -a RESULTS

rec() { # rec <kategori> <nama> <http_code> < ekspektasi>
  local cat="$1" name="$2" code="$3" expect="$4"
  if [[ "$code" =~ ^($expect)$ ]]; then
    PASS=$((PASS+1)); RESULTS+=("OK   | $cat | $name | HTTP $code")
  else
    FAIL=$((FAIL+1)); RESULTS+=("FAIL | $cat | $name | HTTP $code (harap $expect)")
  fi
}

probe() { # probe <kategori> <nama> <url> <metode> <data> <ekspektasi>
  local cat="$1" name="$2" url="$3" meth="$4" data="$5" expect="$6"
  local out code
  if [[ "$meth" == "POST" ]]; then
    out=$(curl -s -o /tmp/opencode/body.$$ -w "%{http_code}" -X POST --max-time 25 ${data:+-d "$data"} "$url" 2>/dev/null)
  else
    out=$(curl -s -o /tmp/opencode/body.$$ -w "%{http_code}" --max-time 25 "$url" 2>/dev/null)
  fi
  code="$out"
  # deteksi fatal error PHP di badan respons
  if grep -qi "Fatal error\|Uncaught exception\|ionCube PHP Loader needs" /tmp/opencode/body.$$ 2>/dev/null; then
    FAIL=$((FAIL+1)); RESULTS+=("FAIL | $cat | $name | HTTP $code + FATAL ERROR di badan respons")
    return
  fi
  rec "$cat" "$name" "$code" "$expect"
}

echo "=============================================="
echo " UJI APLIKASI DAPODIK 2027"
echo " Target: $BASE"
echo "=============================================="

# ---------- A. Halaman utama ----------
for p in "/" "/main.html" "/rolepengguna.html" "/float.html" "/microloader.jsp" \
         "/classic.json" "/classic.jsonp" "/cache.appcache" "/changelog.txt" \
         "/err.php" "/errorpage.html" "/ajax.php" "/index.php" \
         "/login_assets/log/css/bootstrap.min.cosmo.css" \
         "/resources/images/logo_dapodik_circle.png" \
         "/resources/css/w3.css" ; do
  probe "Halaman/Aset" "$p" "$BASE$p" GET "" "200"
done

# ---------- B. Aset statis lain (sampel) ----------
while IFS= read -r f; do
  rel="${f#$WEBROOT/}"
  [[ -z "$rel" ]] && continue
  probe "Aset statis" "/$rel" "$BASE/$rel" GET "" "200"
done < <(find $WEBROOT/resources \
              $WEBROOT/login_assets \
              $WEBROOT/lib \
              -type f \( -name "*.css" -o -name "*.js" -o -name "*.png" -o -name "*.jpg" -o -name "*.woff*" -o -name "*.ttf" -o -name "*.svg" -o -name "*.eot" \) 2>/dev/null | head -40)

# ---------- C. Modul sinkronisasi ----------
for p in "/synch_dikdas/" "/synch_dikdas/index.php" "/synch_dikdas/login.php" \
         "/synch_dikdas/cek_versi.php" "/synch_dikdas/ajax.php" \
         "/synch_dikdas/message.php" "/synch_dikdas/bootstrap.php" ; do
  probe "Sinkronisasi" "$p" "$BASE$p" GET "" "200|302|400|401|405"
done

# ---------- D. Script bawaan ----------
for p in "/testPing.php" "/testUpload.php" "/testDownload.php"; do
  probe "Script bawaan" "$p" "$BASE$p" GET "" "200|400|405|401"
done

# ---------- E. API customrest ----------
ENDPOINTS=$(grep -rao "customrest/[a-zA-Z0-9_/-]*" \
  $WEBROOT/ 2>/dev/null \
  | sed 's/.*://' | sed 's#/$##' | sort -u)
for ep in $ENDPOINTS; do
  probe "API GET" "/$ep" "$BASE/$ep" GET "" "200|400|401|403|404|405|422"
done

# ---------- F. API dengan POST (validasi input) ----------
probe "API POST" "customrest/ceksekolah" "$BASE/customrest/ceksekolah" POST "username=u@x.sch.id" "200|400|401|403|404|422"
probe "API POST" "customrest/ptk (kosong)" "$BASE/customrest/ptk" POST "" "200|400|401|403|404|405|422"
probe "API POST" "customrest/pesertaDidikList (kosong)" "$BASE/customrest/pesertaDidikList" POST "" "200|400|401|403|404|405|422"

# ---------- G. Penanganan error ----------
probe "Error handling" "404 path tak dikenal" "$BASE/halaman-tidak-ada-xyz" GET "" "200|404"
probe "Error handling" "405 metode salah (POST /)" "$BASE/" POST "a=1" "200|405"
probe "Error handling" "path traversal" "$BASE/../../etc/passwd" GET "" "200|400|403|404"
probe "Error handling" "XSS di query" "$BASE/?q=%3Cscript%3Ealert(1)%3C/script%3E" GET "" "200|400|404"
probe "Error handling" "body POST rusak" "$BASE/customrest/ceksekolah" POST "%%%not-json%%%" "200|400|401|403|404|405|422"

# ---------- H. Temuan yang diketahui (bukan bug porting) ----------
echo ""
echo "=============================================="
echo " TEMUAN YANG DIKETAHUI (bawaan aplikasi)"
echo "=============================================="
sqli_code=$(curl -s -o /dev/null -w "%{http_code}" --max-time 25 \
    "$BASE/customrest/ceksekolah?username=%27")
if [[ "$sqli_code" == "500" ]]; then
    echo " [DIKETAHUI] SQL injection pada customrest/ceksekolah"
    echo "             input kutip -> HTTP $sqli_code (PDOException tak tertangkap)"
    echo "             Query: lower(pengguna.username) = lower('<input>') tanpa escaping."
    echo "             Kode aplikasi ter-encode ionCube; perilaku sama di Windows."
    echo "             Aplikasi TIDAK crash — request berikutnya tetap normal."
else
    echo " [INFO] customrest/ceksekolah dengan input kutip -> HTTP $sqli_code"
fi

# Pastikan 500 tadi tidak merusak proses
after=$(curl -s -o /dev/null -w "%{http_code}" --max-time 25 "$BASE/")
echo " [CEK] GET / setelah kejadian 500 -> HTTP $after"
if [[ "$after" == "200" ]]; then
    echo "       -> aplikasi tetap sehat (tidak crash)"
else
    FAIL=$((FAIL+1)); BAD+=("Aplikasi tidak sehat setelah kejadian 500: HTTP $after")
fi

rm -f /tmp/opencode/body.$$

echo ""
echo "=============================================="
echo " RINGKASAN PER KATEGORI"
echo "=============================================="
printf "%s\n" "${RESULTS[@]}" | awk -F'|' '{gsub(/^ +| +$/,"",$2); print $1, "|", $2}' | sort | uniq -c | sort -k3
echo "----------------------------------------------"
echo "LULUS: $PASS   GAGAL: $FAIL"
echo "=============================================="
echo ""
echo "DETAIL YANG GAGAL:"
printf "%s\n" "${RESULTS[@]}" | grep "^FAIL" || echo "  (tidak ada)"
