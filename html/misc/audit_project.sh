#!/usr/bin/env sh
# audit_project.sh — Project inventory, internal links and forms mapper
# POSIX sh compatible; requires: find, grep, sed, awk, sort, uniq, xargs, zip/tar, date, head, cut
# Optional (auto-detected): php (for artisan)

set -eu

PROJECT_ROOT="${1:-$(pwd)}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
OUT_DIR="project_audit_${TIMESTAMP}"
OUT_PATH="$(pwd)/${OUT_DIR}"
ARCHIVE="${OUT_DIR}.tar.gz"

# Exclusion patterns
EXCLUDE_DIRS="vendor|node_modules|.git|storage/logs|storage/framework|cache|tmp|.idea|.vscode|dist|build"
MAX_DEPTH_TREE=3

echo "==> Project root: ${PROJECT_ROOT}"
echo "==> Output dir: ${OUT_PATH}"
mkdir -p "${OUT_PATH}"

# Helper: safe copy with secrets redaction
safe_copy_redact() {
  SRC="$1"; DST="$2"
  mkdir -p "$(dirname "$DST")"
  # redact common secret patterns
  sed -E '
    s/(password\s*=\s*).*/\1********/Ig;
    s/(PASSWORD\s*=\s*).*/\1********/Ig;
    s/(DB_PASSWORD\s*=\s*).*/\1********/Ig;
    s/(secret\s*=\s*).*/\1********/Ig;
    s/(SECRET\s*=\s*).*/\1********/Ig;
    s/(APP_KEY\s*=\s*).*/\1********/Ig;
    s/(JWT_SECRET\s*=\s*).*/\1********/Ig;
    s/(API[_-]?KEY\s*=\s*).*/\1********/Ig;
    s/(token\s*=\s*).*/\1********/Ig;
    s/(TOKEN\s*=\s*).*/\1********/Ig;
  ' "$SRC" > "$DST" || true
}

# 1) Basic metadata
{
  echo "Project root: ${PROJECT_ROOT}"
  echo "Generated at: ${TIMESTAMP}"
  echo
  echo "Top-level items:"
  find "${PROJECT_ROOT}" -maxdepth 1 -mindepth 1 -printf "%f\n" | sort
} > "${OUT_PATH}/00_overview.txt"

# 2) File tree (condensed)
# Prefer 'tree' if available, fallback to find
if command -v tree >/dev/null 2>&1; then
  tree -L "${MAX_DEPTH_TREE}" -I "${EXCLUDE_DIRS}" "${PROJECT_ROOT}" > "${OUT_PATH}/01_tree.txt" || true
else
  echo "(tree not found; using find)" > "${OUT_PATH}/01_tree.txt"
  find "${PROJECT_ROOT}" -maxdepth "${MAX_DEPTH_TREE}" -regextype posix-extended -regex ".*" \
    | sed "s#${PROJECT_ROOT}##" \
    | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
    | sort >> "${OUT_PATH}/01_tree.txt" || true
fi

# 3) Detect framework
FRAMEWORK="plain-php"
[ -f "${PROJECT_ROOT}/artisan" ] && FRAMEWORK="laravel"
[ -f "${PROJECT_ROOT}/application/config/config.php" ] && FRAMEWORK="codeigniter-3"
[ -f "${PROJECT_ROOT}/app/Config/Routes.php" ] && FRAMEWORK="codeigniter-4"

{
  echo "Framework: ${FRAMEWORK}"
  echo "PHP present: $(command -v php >/dev/null 2>&1 && echo yes || echo no)"
  echo
  echo "Key markers:"
  [ -f "${PROJECT_ROOT}/composer.json" ] && echo "- composer.json"
  [ -f "${PROJECT_ROOT}/package.json" ] && echo "- package.json"
  [ -f "${PROJECT_ROOT}/.env" ] && echo "- .env"
  [ -d "${PROJECT_ROOT}/routes" ] && echo "- routes/"
  [ -d "${PROJECT_ROOT}/app/Http/Controllers" ] && echo "- app/Http/Controllers/"
  [ -d "${PROJECT_ROOT}/resources/views" ] && echo "- resources/views/"
  [ -d "${PROJECT_ROOT}/public" ] && echo "- public/"
} > "${OUT_PATH}/02_detection.txt"

# 4) Copy key configs (sanitized)
for f in ".env" "config.php" "config/database.php" "application/config/config.php" "application/config/database.php" \
         "app/Config/App.php" "app/Config/Database.php" "config/app.php" "config/database.php"; do
  SRC="${PROJECT_ROOT}/${f}"
  if [ -f "$SRC" ]; then
    DST="${OUT_PATH}/config/${f}"
    safe_copy_redact "$SRC" "$DST"
  fi
done
[ -f "${PROJECT_ROOT}/composer.json" ] && safe_copy_redact "${PROJECT_ROOT}/composer.json" "${OUT_PATH}/config/composer.json"
[ -f "${PROJECT_ROOT}/package.json" ] && safe_copy_redact "${PROJECT_ROOT}/config/package.json" "${OUT_PATH}/config/package.json"

# 5) Route listing (framework-specific)
ROUTES_FILE="${OUT_PATH}/03_routes_detected.txt"
touch "${ROUTES_FILE}"

if [ "${FRAMEWORK}" = "laravel" ] && command -v php >/dev/null 2>&1; then
  (
    cd "${PROJECT_ROOT}" || exit 0
    echo "== Laravel php artisan route:list" >> "${ROUTES_FILE}"
    php artisan route:list --json 2>/dev/null | sed 's/\"middleware\":

\[[^]]*\]

/"middleware":[...]/' >> "${ROUTES_FILE}" || true
  )
fi

# Generic grep for route definitions
find "${PROJECT_ROOT}" -type f -regextype posix-extended \
  -regex ".*\.(php|blade\.php|html|js)$" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE "Route::(get|post|put|patch|delete)|\$routes->(get|post|add)|\$route

\['|router\." \
  > "${OUT_PATH}/03_routes_grep.txt" || true

# 6) Internal links and endpoints
ALL_LINKS_FILE="${OUT_PATH}/04_internal_links_raw.txt"
ALL_ENDPOINTS_FILE="${OUT_PATH}/05_endpoints_summary.txt"
FORMS_FILE="${OUT_PATH}/06_forms_summary.txt"
REDIRECTS_FILE="${OUT_PATH}/07_redirects.txt"

# Extract from href/src/action
find "${PROJECT_ROOT}" -type f -regextype posix-extended \
  -regex ".*\.(php|blade\.php|html)$" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE 'href=|src=|action=' \
  | sed -E 's/.*(href|src|action)=["'\'']([^"'\'']+)["'\''].*/\2/' \
  | grep -E '^[^#].*' \
  | sed -E 's/\?.*$//' \
  | sort -u > "${ALL_LINKS_FILE}" || true

# Normalize and pick likely internal endpoints (relative or same host)
grep -E '^(\/|\.\/|\.\.\/|index\.php|[A-Za-z0-9_\-\/]+\.(php|html))' "${ALL_LINKS_FILE}" \
  | sort -u > "${OUT_PATH}/04_internal_links.txt" || true

# Forms: method/action and inputs
find "${PROJECT_ROOT}" -type f -regextype posix-extended \
  -regex ".*\.(php|blade\.php|html)$" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r awk '
    BEGIN{IGNORECASE=1}
    /<form/{
      inForm=1; method="GET"; action=""; gsub(/\r/,"")
      m = match($0, /method=["'\'']([a-zA-Z]+)["'\'']/, a); if (m) method=a[1]
      m = match($0, /action=["'\'']([^"'\'']+)["'\'']/, b); if (m) action=b[1]
    }
    inForm && /<\/form>/{
      print FILENAME ":" NR ": FORM method=" method " action=" action
      inForm=0
    }
    inForm && /<input/{
      n = match($0, /name=["'\'']([^"'\'']+)["'\'']/, c); if (n) print FILENAME ":" NR ":   input=" c[1]
    }
    inForm && /<select/{
      n = match($0, /name=["'\'']([^"'\'']+)["'\'']/, d); if (n) print FILENAME ":" NR ":   select=" d[1]
    }
    inForm && /<textarea/{
      n = match($0, /name=["'\'']([^"'\'']+)["'\'']/, e); if (n) print FILENAME ":" NR ":   textarea=" e[1]
    }
  ' > "${FORMS_FILE}" || true

# Redirects
find "${PROJECT_ROOT}" -type f -name "*.php" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE "header\s*\(\s*['\"]Location:" \
  > "${REDIRECTS_FILE}" || true

# GET/POST usage
GETPOST_FILE="${OUT_PATH}/08_request_vars.txt"
find "${PROJECT_ROOT}" -type f -name "*.php" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE "\$_(GET|POST|REQUEST)

\[" \
  > "${GETPOST_FILE}" || true

# Summarize endpoints (heuristic from links + forms + routes grep)
{
  echo "== Internal links (unique):"
  cat "${OUT_PATH}/04_internal_links.txt" 2>/dev/null || true
  echo
  echo "== Form actions (unique):"
  awk -F'action=' '/FORM/{split($2,a," "); print a[1]}' "${FORMS_FILE}" 2>/dev/null | sed 's/"//g' | sort -u || true
  echo
  echo "== Route definitions (grepped):"
  cut -d: -f3- "${OUT_PATH}/03_routes_grep.txt" 2>/dev/null | sort -u || true
} > "${ALL_ENDPOINTS_FILE}"

# 7) Includes/requires map
INCLUDES_FILE="${OUT_PATH}/09_includes_requires.txt"
find "${PROJECT_ROOT}" -type f -name "*.php" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE "include(_once)?|require(_once)?" \
  > "${INCLUDES_FILE}" || true

# 8) SQL queries and DB touchpoints
SQL_FILE="${OUT_PATH}/10_sql_queries.txt"
find "${PROJECT_ROOT}" -type f -regextype posix-extended -regex ".*\.(php|sql)$" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE "(SELECT|INSERT|UPDATE|DELETE)\s" \
  > "${SQL_FILE}" || true

# Tables fingerprint (from code)
TABLES_FILE="${OUT_PATH}/11_tables_detected.txt"
cut -d: -f3- "${SQL_FILE}" 2>/dev/null \
  | tr '`' ' ' \
  | sed -nE 's/.*FROM\s+([a-zA-Z0-9_]+).*/\1/p; s/.*JOIN\s+([a-zA-Z0-9_]+).*/\1/p; s/.*INTO\s+([a-zA-Z0-9_]+).*/\1/p; s/.*UPDATE\s+([a-zA-Z0-9_]+).*/\1/p' \
  | sort -u > "${TABLES_FILE}" || true

# 9) RADIUS integration hints
RADIUS_FILE="${OUT_PATH}/12_radius_integration.txt"
find "${PROJECT_ROOT}" -type f -name "*.php" -o -name "*.sh" -o -name "*.conf" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r grep -RInE "freeradius|radius|radacct|radcheck|radreply|radpostauth|radusergroup" \
  > "${RADIUS_FILE}" || true

# 10) Recently modified top files (to spot hot areas)
RECENT_FILE="${OUT_PATH}/13_recent_top200.txt"
find "${PROJECT_ROOT}" -type f -regextype posix-extended -regex ".*\.(php|blade\.php|html|js|css)$" \
  | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
  | xargs -r -I {} sh -c 'printf "%s %s\n" "$(date -r "{}" +%Y-%m-%d_%H:%M)" "{}"' \
  | sort -r | head -n 200 > "${RECENT_FILE}" || true

# 11) File size and LOC snapshot
STATS_FILE="${OUT_PATH}/14_size_loc_stats.txt"
{
  echo "== Sizes (top 100 by bytes)"
  find "${PROJECT_ROOT}" -type f -regextype posix-extended -regex ".*\.(php|blade\.php|html|js|css)$" \
    | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
    | xargs -r -I {} sh -c 'printf "%10s %s\n" "$(wc -c < "{}")" "{}"' \
    | sort -rn | head -n 100
  echo
  echo "== Lines of code (top 100 by lines)"
  find "${PROJECT_ROOT}" -type f -regextype posix-extended -regex ".*\.(php|blade\.php|html|js|css)$" \
    | grep -Ev "/(${EXCLUDE_DIRS})(/|$)" \
    | xargs -r -I {} sh -c 'printf "%10s %s\n" "$(wc -l < "{}")" "{}"' \
    | sort -rn | head -n 100
} > "${STATS_FILE}" || true

# 12) Summary README
SUMMARY="${OUT_PATH}/README.txt"
{
  echo "Project audit summary"
  echo "Generated: ${TIMESTAMP}"
  echo "Root: ${PROJECT_ROOT}"
  echo "Framework: ${FRAMEWORK}"
  echo
  echo "- See 01_tree.txt for structure"
  echo "- See 03_routes_detected.txt and 03_routes_grep.txt for routes"
  echo "- See 04_internal_links.txt for internal links"
  echo "- See 05_endpoints_summary.txt for endpoints summary"
  echo "- See 06_forms_summary.txt for forms and inputs"
  echo "- See 07_redirects.txt for redirects"
  echo "- See 08_request_vars.txt for GET/POST usage"
  echo "- See 09_includes_requires.txt for include/require graph"
  echo "- See 10_sql_queries.txt for SQL touchpoints"
  echo "- See 11_tables_detected.txt for tables referenced in code"
  echo "- See 12_radius_integration.txt for RADIUS references"
  echo "- See 13_recent_top200.txt for recently modified files"
  echo "- See 14_size_loc_stats.txt for size/LOC stats"
  echo "- See config/ for sanitized configs"
} > "${SUMMARY}"

# 13) Archive
echo "==> Creating archive: ${ARCHIVE}"
tar -czf "${ARCHIVE}" "${OUT_DIR}"

echo "==> Done."
echo "Send me the archive file: ${ARCHIVE}"

