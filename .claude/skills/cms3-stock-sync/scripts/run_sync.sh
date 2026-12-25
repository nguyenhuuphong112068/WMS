#!/usr/bin/env bash
# Cập nhật tồn đầu hoá chất = tồn CMS 3.0 (Access) tại thời điểm chạy.
#   bash .claude/skills/cms3-stock-sync/scripts/run_sync.sh <NM2|NM1|ALL> [--apply-local] [--no-export <thư mục JSON có sẵn>] [--nm1-ok]
# Ra (mỗi nhà máy): Z:\16. Phần Mềm\10. CMS\04. WMS_db_backups\TonDauHC_CMS3\<yyyymmdd-hhmm>\
#   CapNhat_TonDau_HC_<NMx>_<stamp>.sql      - chạy trên server (và local) để cập nhật tồn đầu
#   SoSanh_Ton_HC_Web_Access_<NMx>_<stamp>.xlsx - so sánh web (trước / sau) với Access, sheet theo bộ phận
# SQL luôn được chạy thử trên bản sao DB local (DB tạm, xoá ngay sau đó). --apply-local: backup rồi chạy SQL trên DB local.
set -euo pipefail

PLANT_ARG="${1:?NM2 | NM1 | ALL}"; shift || true
APPLY=0; EXPORT_DIR=""; NM1_OK=0
while [ $# -gt 0 ]; do
  case "$1" in
    --apply-local) APPLY=1 ;;
    --no-export) EXPORT_DIR="$2"; shift ;;
    --nm1-ok) NM1_OK=1 ;;
  esac
  shift
done

ROOT="$(cd "$(dirname "$0")/../../../.." && pwd)"
SK="$ROOT/.claude/skills/cms3-stock-sync/scripts"
MYSQL=/c/xampp/mysql/bin/mysql.exe
DUMP=/c/xampp/mysql/bin/mysqldump.exe
STAMP="$(date +%Y%m%d-%H%M)"
WORK="$(cygpath -m "${TEMP:-/tmp}")/cms3_stock_sync/$STAMP"
OUT_Z="/z/16. Phần Mềm/10. CMS/04. WMS_db_backups/TonDauHC_CMS3/$STAMP"
BK_Z="/z/16. Phần Mềm/10. CMS/04. WMS_db_backups"
# NM1 chưa có danh mục HC chính thức (người dùng chốt 25/12/2026) -> ALL = chỉ NM2; NM1 phải gọi riêng kèm --nm1-ok
case "$PLANT_ARG" in
  ALL) PLANTS="NM2" ;;
  NM2) PLANTS="NM2" ;;
  NM1) if [ $NM1_OK = 1 ]; then PLANTS="NM1"; else echo "NM1 chưa có danh mục HC chính thức - chưa cập nhật tồn đầu (thêm --nm1-ok khi người dùng xác nhận đã có)"; exit 1; fi ;;
  *) echo "Nhà máy phải là NM1, NM2 hoặc ALL"; exit 1 ;;
esac
mkdir -p "$WORK" "$OUT_Z"

# 1. Xuất Access (1 lần cho cả 4 bộ phận)
if [ -z "$EXPORT_DIR" ]; then
  EXPORT_DIR="$WORK/access"
  echo "== Xuất CMS 3.0 (Access) -> $EXPORT_DIR"
  powershell -NoProfile -ExecutionPolicy Bypass -File "$ROOT/.claude/skills/cms3-access-import/scripts/export_access.ps1" \
    -Source 'Z:\CMS_3.0_L.accdb' -OutDir "$EXPORT_DIR" -Departments "QC1,QC2,AD,QC" | tail -7
  rm -f "$EXPORT_DIR/CMS_copy.accdb"
fi

for P in $PLANTS; do
  if [ "$P" = NM2 ]; then DB=wms; else DB=wms_nm1; fi
  TMP="${DB}_sync_tmp"
  SQL="CapNhat_TonDau_HC_${P}_${STAMP}.sql"
  XLSX="SoSanh_Ton_HC_Web_Access_${P}_${STAMP}.xlsx"
  echo "== $P (DB $DB)"
  DB_DATABASE=$DB php "$SK/state.php" "$P" "$WORK/${P}_before.json"
  DB_DATABASE=$DB php "$SK/build_sync.php" "$EXPORT_DIR" "$P" "$WORK/$SQL" "$WORK/${P}_access.json"

  echo "-- Chạy thử SQL trên bản sao $TMP"
  "$MYSQL" -uroot -e "DROP DATABASE IF EXISTS $TMP; CREATE DATABASE $TMP CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  "$DUMP" -uroot --default-character-set=utf8mb4 --single-transaction "$DB" | "$MYSQL" -uroot --default-character-set=utf8mb4 "$TMP"
  if ! "$MYSQL" -uroot --default-character-set=utf8mb4 "$TMP" < "$WORK/$SQL"; then
    "$MYSQL" -uroot -e "DROP DATABASE IF EXISTS $TMP;"
    echo "!! SQL bị dừng khi chạy thử trên bản sao $DB - KHÔNG ghi gì. Đọc thông báo lỗi ở trên."; exit 2
  fi
  DB_DATABASE=$TMP php "$SK/state.php" "$P" "$WORK/${P}_after.json"
  "$MYSQL" -uroot -e "DROP DATABASE IF EXISTS $TMP;"

  python "$SK/build_compare.py" "$WORK/${P}_access.json" "$WORK/${P}_before.json" "$WORK/${P}_after.json" "$WORK/$XLSX"
  cp "$WORK/$SQL" "$WORK/$XLSX" "$OUT_Z/"

  if [ $APPLY = 1 ]; then
    BK="$BK_Z/${DB}_truoc_cap_nhat_ton_dau_hc_${STAMP}.sql"
    echo "-- Backup $DB -> $BK"
    "$DUMP" -uroot --default-character-set=utf8mb4 --single-transaction "$DB" > "$BK"
    "$MYSQL" -uroot --default-character-set=utf8mb4 "$DB" < "$WORK/$SQL"
    echo "-- Đã chạy SQL trên DB local $DB"
  fi
done
echo "== XONG. File ở: Z:\\16. Phần Mềm\\10. CMS\\04. WMS_db_backups\\TonDauHC_CMS3\\$STAMP"
echo "   Dữ liệu tạm: $WORK"
