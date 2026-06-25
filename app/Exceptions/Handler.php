<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * سجل الاستثناءات.
     */
    protected $dontReport = [
        //
    ];

    /**
     * حقول ما يتم عرضها عند حدوث خطأ (زي الباسوورد).
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * سجل أي استثناء جديد أو عدل طريقة معالجته.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            // هنا تقدر تضيف لوجيك مخصص للتبليغ عن الأخطاء
        });
    }
}
