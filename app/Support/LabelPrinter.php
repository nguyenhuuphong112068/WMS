<?php

namespace App\Support;

use RuntimeException;

/**
 * IN NHÃN ZEBRA QUA MẠNG (TCP 9100) - danh sách máy khai ở config/label_printers.php.
 *
 * Trình duyệt chỉ gửi ẢNH nhãn (đen trắng 1 bit, hex), lệnh ZPL do server tự dựng: không
 * nhận ZPL từ ngoài vì lệnh thô đổi được cả cấu hình mạng / mật khẩu của máy in.
 */
class LabelPrinter
{
    /** Giới hạn ảnh nhãn: khoảng 4 x 6 inch ở 300 dpi. */
    private const MAX_WIDTH = 1248;

    private const MAX_HEIGHT = 1800;

    /** Bit lỗi trong trả lời của lệnh ~HQES => câu báo. */
    private const ERRORS = [
        0x00000001 => 'hết tem',
        0x00000002 => 'hết ribbon',
        0x00000004 => 'đang mở nắp',
        0x00000008 => 'lỗi dao cắt',
        0x00000010 => 'đầu in quá nóng',
        0x00000020 => 'mô tơ quá nóng',
        0x00010000 => 'đang tạm dừng',
    ];

    /** Các máy phòng ban này được dùng: [khoá => cấu hình]. */
    public static function forDepartment(?int $departmentId): array
    {
        return array_filter(
            (array) config('label_printers.printers', []),
            fn ($p) => empty($p['departments']) || in_array($departmentId, array_map('intval', $p['departments']), true)
        );
    }

    /** Hỏi trạng thái, ném RuntimeException nếu không kết nối được / máy đang lỗi. */
    public static function assertReady(array $printer): void
    {
        $socket = self::connect($printer);

        try {
            self::checkStatus($socket);
        } finally {
            fclose($socket);
        }
    }

    /** In ảnh nhãn. $image: bytes_per_row, height, hex, media_width, media_height, offset_y (chấm). */
    public static function printImage(string $key, array $printer, array $image, int $copies): void
    {
        $zpl = self::buildZpl($image, $copies);

        // Nhiều người in cùng lúc vào một máy: lần lượt từng lệnh
        $lock = @fopen(storage_path('framework/label-printer-'.md5($key).'.lock'), 'c');

        if (! $lock) {
            throw new RuntimeException('Server không tạo được khoá hàng đợi in.');
        }

        try {
            self::acquire($lock);
            $socket = self::connect($printer);

            try {
                self::checkStatus($socket);
                self::write($socket, $zpl);
            } finally {
                fclose($socket);
            }
        } finally {
            fclose($lock); // đóng file là nhả khoá
        }
    }

    public static function buildZpl(array $image, int $copies): string
    {
        $row = (int) $image['bytes_per_row'];
        $height = (int) $image['height'];
        $width = $row * 8;
        $total = $row * $height;
        $hex = (string) $image['hex'];

        if ($row < 1 || $height < 1 || $width > self::MAX_WIDTH || $height > self::MAX_HEIGHT
            || strlen($hex) !== $total * 2 || ! ctype_xdigit($hex)) {
            throw new RuntimeException('Ảnh nhãn không hợp lệ.');
        }

        // Khung nhãn canh giữa cuộn tem, có offset_y thì theo lề trên đó - cùng cách ZebraPrint.elementToZpl
        $mediaWidth = min(self::MAX_WIDTH, max($width, (int) $image['media_width']));
        $mediaHeight = min(self::MAX_HEIGHT, max($height, (int) $image['media_height']));
        $x = intdiv($mediaWidth - $width + 1, 2);
        $y = min($mediaHeight - $height, (int) ($image['offset_y'] ?? intdiv($mediaHeight - $height + 1, 2)));

        return "^XA^CI28^PW{$mediaWidth}^LL{$mediaHeight}^LH0,0"
            ."^FO{$x},{$y}^GFA,{$total},{$total},{$row},{$hex}^FS"
            ."^PQ{$copies},0,0,Y^XZ\n";
    }

    private static function acquire($lock): void
    {
        $until = microtime(true) + 15;

        while (! flock($lock, LOCK_EX | LOCK_NB)) {
            if (microtime(true) > $until) {
                throw new RuntimeException('Máy in đang bận in lệnh khác, vui lòng thử lại sau.');
            }

            usleep(100000);
        }
    }

    private static function connect(array $printer)
    {
        $timeout = (int) config('label_printers.timeout', 4);
        $socket = @stream_socket_client(
            'tcp://'.$printer['host'].':'.($printer['port'] ?? 9100), $errno, $error, $timeout
        );

        if (! $socket) {
            throw new RuntimeException('Server không kết nối được máy in '.$printer['name'].'.');
        }

        stream_set_timeout($socket, $timeout);

        return $socket;
    }

    private static function checkStatus($socket): void
    {
        self::write($socket, "~HQES\r\n");
        $reply = '';

        while (! preg_match('/WARNINGS:\s+\d\s+[0-9A-F]{8}\s+[0-9A-F]{8}/i', $reply)) {
            $chunk = fread($socket, 1024);

            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('Máy in không trả lời trạng thái.');
            }

            $reply .= $chunk;
        }

        if (! preg_match('/ERRORS:\s+(\d)\s+[0-9A-F]{8}\s+([0-9A-F]{8})/i', $reply, $m)) {
            throw new RuntimeException('Không đọc được trạng thái máy in.');
        }

        if ($m[1] === '0') {
            return;
        }

        $bits = hexdec($m[2]);
        $found = array_filter(self::ERRORS, fn ($bit) => ($bits & $bit) !== 0, ARRAY_FILTER_USE_KEY);

        throw new RuntimeException('Máy in '.($found ? implode(', ', $found) : 'đang báo lỗi (mã '.$m[2].')').'.');
    }

    private static function write($socket, string $data): void
    {
        $length = strlen($data);

        for ($sent = 0; $sent < $length; $sent += $n) {
            $n = @fwrite($socket, substr($data, $sent));

            if ($n === false || $n === 0) {
                throw new RuntimeException('Mất kết nối khi đang gửi lệnh. Kiểm tra tem đã ra chưa trước khi in lại.');
            }
        }
    }
}
