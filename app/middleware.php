<?php

declare(strict_types=1);

// 全局中间件
return [
    // 安全加固：拦截通过 URL 调用基类保留方法（fetch 任意文件读取 / redirect 开放重定向）
    app\common\middleware\BlockReservedActions::class,
];
