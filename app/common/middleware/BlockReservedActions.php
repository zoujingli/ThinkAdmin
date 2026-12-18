<?php

declare(strict_types=1);

namespace app\common\middleware;

use Closure;
use think\exception\HttpException;
use think\Request;
use think\Response;

/**
 * 安全加固：禁止通过 URL 直接调用基类 think\admin\Controller 的保留 public 方法。
 *
 * 背景：ThinkAdmin 的控制器继承自 think\admin\Controller，其 public 方法会被
 * ThinkPHP 当作可访问的动作。其中 fetch(string $tpl) 会按请求参数绑定 $tpl 并
 * 执行 view($tpl)，攻击者可用 `?tpl=/path/to/.env` 读取任意文件 / 模板注入
 * （例如 GET /admin/login/Fetch?tpl=...）；redirect() 则可造成开放重定向；
 * callback() 对传入的 name 做 is_callable 检查后直接 call_user_func，
 * 未登录即可调用任意可调用函数。这些方法都不是正常后台动作，统一在入口处
 * 拦截，返回 404。
 *
 * 说明：仅拦截经 URL 分发的调用；控制器内部 $this->fetch() 的正常渲染不受影响。
 * 本项目 app_express=true 且 domain_bind 为空（按路径多应用：app/controller/action），
 * 同时全项目无同名自定义动作，故按动作名拦截无误伤。
 */
class BlockReservedActions
{
    /** 基类保留方法，绝不应作为可访问动作 */
    private const DENY = ['fetch', 'assign', 'callback', 'redirect', 'success', 'error'];

    public function handle(Request $request, Closure $next): Response
    {
        $path = trim((string) $request->pathinfo(), '/');
        if ($path !== '') {
            // 去掉 .html 等后缀后按 / 拆分，过滤空段（兼容 //admin/... 这类多余斜杠）
            $clean = preg_replace('/\.[A-Za-z0-9]+$/', '', $path);
            $parts = array_values(array_filter(explode('/', $clean), static fn($s) => $s !== ''));

            // 多应用：app/controller/action；默认应用省略 app 时：controller/action。
            // 两种位置都检查，命中保留方法名即拦截。
            foreach ([$parts[2] ?? '', $parts[1] ?? ''] as $segment) {
                if ($segment !== '' && in_array(strtolower($segment), self::DENY, true)) {
                    throw new HttpException(404, 'Not Found');
                }
            }
        }

        return $next($request);
    }
}
