<?php

use App\Support\HttpErrorMessage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        //api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\UpdateUserActivity::class,
            // ?_deferred=1: trả JSON các dòng bảng thay cho trang (App\Support\DeferredRows)
            \App\Http\Middleware\ServeDeferredRows::class,
            // Header X-WMS-Soft: form gửi ngầm, đổi redirect()->back() thành JSON (layout/softSubmit)
            \App\Http\Middleware\SoftSubmit::class,
            // Phòng ban ngoài phạm vi làm việc: chỉ xem, chặn mọi request ghi
            \App\Http\Middleware\ViewOnlyDepartment::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Lỗi trả về dạng JSON (AJAX): thay câu tiếng Anh của framework bằng câu tiếng Việt.
        // Lỗi nhập liệu (422) đã dịch ở lang/vi/validation.php; máy đang bật debug giữ lỗi gốc của mã 5xx.
        $exceptions->respond(function ($response, $e) {
            $status = $response->getStatusCode();

            if (! $response instanceof JsonResponse || $status === 422 || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            $data = $response->getData(true);

            if (is_array($data) && array_key_exists('message', $data)) {
                $data['message'] = HttpErrorMessage::translate($status, $data['message']);
                $response->setData($data);
            }

            return $response;
        });
    })
    ->create();

