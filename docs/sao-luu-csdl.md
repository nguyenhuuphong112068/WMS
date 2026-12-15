# Sao lưu CSDL MySQL tự động hằng ngày (trong server)

Cách làm giống PMS: cron của Ubuntu gọi [`backup_mysql.php`](../backup_mysql.php) mỗi ngày một lần.
Script dump CSDL ra file `.sql`, ghi log, rồi xoá các bản cũ hơn 7 ngày.

- Thông tin kết nối đọc từ `.env` của dự án (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
  `DB_PASSWORD`). Không ghi mật khẩu trong script. Server NM1 (`wms_nm1`) và NM2 (`wms`) dùng
  chung một file.
- Dump bằng `--single-transaction`: lấy được ảnh chụp nhất quán mà không khoá bảng, người dùng
  vẫn làm việc bình thường trong lúc sao lưu. Bộ ký tự `utf8mb4` để giữ tiếng Việt.
- Dump ra file `.part` trước, thành công mới đổi tên thành `.sql`. Lần chạy lỗi không để lại
  file dở dang.
- Chỉ xoá file của đúng CSDL này (`<DB>_*.sql`), không đụng bản sao lưu của phần mềm khác
  nằm chung thư mục.

## 1. Tuỳ chọn trong `.env` (không bắt buộc)

```ini
BACKUP_DIR=/var/backups/mysql/wms     # mặc định
BACKUP_KEEP_DAYS=7                    # mặc định
MYSQLDUMP_PATH=/usr/bin/mysqldump     # mặc định tự dò
```

## 2. Cài cron

Chạy bằng `root`, vì thư mục `/var/backups` chỉ root ghi được:

```bash
sudo crontab -e
```

Thêm một dòng, chạy lúc 02:00 hằng ngày (sửa đường dẫn source cho khớp server):

```cron
0 2 * * * /usr/bin/php /var/www/wms/backup_mysql.php >> /dev/null 2>&1
```

Chạy thử ngay một lần:

```bash
sudo /usr/bin/php /var/www/wms/backup_mysql.php
```

Mong đợi:

```
2026-12-07 02:00:03 - OK /var/backups/mysql/wms/wms_2026-12-07_02-00-01.sql (30.3 MB, 2.0s)
```

## 3. Kiểm tra sao lưu còn chạy

```bash
tail -20 /var/backups/mysql/wms/backup.log
ls -lh /var/backups/mysql/wms/
```

Mỗi ngày phải có một dòng `OK` mới. **Không có dòng của hôm nay ⇒ cron không chạy:**

```bash
sudo crontab -l                       # dòng backup_mysql.php còn không?
systemctl status cron                 # dịch vụ cron còn chạy không?
grep CRON /var/log/syslog | tail -20  # cron có gọi lệnh không?
```

Dòng `LỖI ...` trong log ghi kèm thông báo của mysqldump (sai mật khẩu, hết dung lượng đĩa...).

## 4. Khôi phục từ bản sao lưu

Luôn sao lưu hiện trạng trước khi khôi phục:

```bash
sudo /usr/bin/php /var/www/wms/backup_mysql.php
mysql -u root -p wms < /var/backups/mysql/wms/wms_2026-12-06_02-00-01.sql
```

## 5. Lưu ý

Bản sao lưu nằm cùng máy với CSDL nên không chống được hỏng ổ đĩa. Nên chép định kỳ thư mục
`/var/backups/mysql/wms` sang ổ mạng / máy khác. File đính kèm (`storage/app`) không nằm trong
bản dump CSDL, cần sao lưu riêng.
