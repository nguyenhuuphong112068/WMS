<?php

/*
|--------------------------------------------------------------------------
| MÁY IN NHÃN ZEBRA QUA MẠNG
|--------------------------------------------------------------------------
| Server WMS gửi lệnh in thẳng tới IP máy in (TCP 9100) - tablet / máy tính không cần
| nhìn thấy máy in, không cần cài Zebra Browser Print. Xem App\Support\LabelPrinter.
|
| Thêm máy: thêm một dòng. Khoá (vd. 'zd421_01') được trình duyệt nhớ theo từng thiết bị
| nên đặt rồi thì đừng đổi. 'departments' = id phòng ban được thấy máy này, [] = mọi phòng.
| Server có config:cache thì chạy lại php artisan config:cache sau khi sửa.
*/

return [

    'printers' => [
        // S/N D6J243100409 - MAC 60:95:32:56:9A:03
        'zd421_01' => [
            'name' => 'Zebra ZD421 (21.128)',
            'host' => '192.168.21.128',
            'port' => 9100,
            'dpi' => 300,
            'departments' => [],
        ],
    ],

    // Giây chờ kết nối / chờ máy in trả lời
    'timeout' => 4,
];
