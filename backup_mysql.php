<?php

/*
| Sao lưu CSDL MySQL tự động hằng ngày (trong server) - cùng cách làm với PMS:
| cron của hệ điều hành gọi script này 1 lần/ngày, mysqldump ra file .sql, ghi log,
| xoá bản cũ hơn N ngày.
|
| Thông tin kết nối đọc từ .env của dự án (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME,
| DB_PASSWORD) nên server NM1 (DB_DATABASE=wms_nm1) và NM2 (wms) dùng chung một file.
| Tuỳ chọn trong .env:
|   BACKUP_DIR        thư mục chứa bản sao lưu      (mặc định /var/backups/mysql/wms)
|   BACKUP_KEEP_DAYS  số ngày giữ bản sao lưu       (mặc định 7)
|   MYSQLDUMP_PATH    đường dẫn tuyệt đối mysqldump (mặc định tự dò)
|
| Cài cron: xem docs/sao-luu-csdl.md
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

$env = readEnv(__DIR__.'/.env');

$host = $env['DB_HOST'] ?? '127.0.0.1';
$port = $env['DB_PORT'] ?? '3306';
$db   = $env['DB_DATABASE'] ?? '';
$user = $env['DB_USERNAME'] ?? 'root';
$pass = $env['DB_PASSWORD'] ?? '';

$backupDir = rtrim(getenv('BACKUP_DIR') ?: ($env['BACKUP_DIR'] ?? '/var/backups/mysql/wms'), '/\\').DIRECTORY_SEPARATOR;
$keepDays  = max(1, (int) ($env['BACKUP_KEEP_DAYS'] ?? 7));
$mysqldump = $env['MYSQLDUMP_PATH'] ?? findMysqldump();
$logFile   = $backupDir.'backup.log';

if (! is_dir($backupDir) && ! mkdir($backupDir, 0750, true) && ! is_dir($backupDir)) {
    fwrite(STDERR, "Không tạo được thư mục sao lưu: {$backupDir}\n");
    exit(1);
}

if ($db === '' || $mysqldump === null || ! is_file($mysqldump)) {
    writeLog($logFile, 'LỖI cấu hình: '.($db === '' ? 'thiếu DB_DATABASE' : 'không tìm thấy mysqldump ('.($mysqldump ?? 'chưa khai MYSQLDUMP_PATH').')'));
    exit(1);
}

// ==============================
// Dump ra file tạm, xong mới đổi tên -> không bao giờ còn file .sql dở dang
// ==============================
$backupFile = $backupDir.$db.'_'.date('Y-m-d_H-i-s').'.sql';
$tmpFile    = $backupFile.'.part';

$command = implode(' ', [
    escapeshellarg($mysqldump),
    '--host='.escapeshellarg($host),
    '--port='.escapeshellarg($port),
    '--user='.escapeshellarg($user),
    '--single-transaction',      // InnoDB: ảnh chụp nhất quán, không khoá bảng khi web đang chạy
    '--quick',
    '--routines',
    '--triggers',
    '--events',
    '--default-character-set=utf8mb4',
    '--result-file='.escapeshellarg($tmpFile),
    escapeshellarg($db),
    '2>&1',
]);

// Mật khẩu qua biến môi trường MYSQL_PWD, không nằm trên dòng lệnh (ps không thấy)
putenv('MYSQL_PWD='.$pass);
$started = microtime(true);
exec($command, $output, $returnCode);
putenv('MYSQL_PWD');

if ($returnCode === 0 && is_file($tmpFile) && filesize($tmpFile) > 0 && rename($tmpFile, $backupFile)) {
    $sizeMb = number_format(filesize($backupFile) / 1048576, 1);
    $seconds = number_format(microtime(true) - $started, 1);
    writeLog($logFile, "OK {$backupFile} ({$sizeMb} MB, {$seconds}s)");
} else {
    @unlink($tmpFile);
    writeLog($logFile, "LỖI sao lưu {$db} - mã {$returnCode}: ".trim(implode(' | ', $output)));
    exit(1);
}

// ==============================
// Xoá bản sao lưu cũ hơn $keepDays ngày (chỉ file của DB này)
// ==============================
$limit = time() - $keepDays * 86400;

foreach (glob($backupDir.$db.'_*.sql') ?: [] as $file) {
    if (is_file($file) && filemtime($file) < $limit && unlink($file)) {
        writeLog($logFile, 'Xoá bản cũ '.basename($file));
    }
}

exit(0);

// ==============================

function readEnv(string $path): array
{
    $values = [];

    foreach (is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
        $line = trim($line);

        if ($line === '' || $line[0] === '#' || ! str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $quote = $value[0] ?? '';

        if (($quote === '"' || $quote === "'") && str_ends_with($value, $quote) && strlen($value) > 1) {
            $value = substr($value, 1, -1);
        }

        $values[$key] = $value;
    }

    return $values;
}

function findMysqldump(): ?string
{
    foreach (['/usr/bin/mysqldump', '/usr/local/bin/mysqldump', '/usr/local/mysql/bin/mysqldump', 'C:/xampp/mysql/bin/mysqldump.exe'] as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

function writeLog(string $logFile, string $message): void
{
    $line = date('Y-m-d H:i:s').' - '.$message.PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND);
    echo $line;
}
