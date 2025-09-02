<?php
declare (strict_types = 1);

namespace app\admin\middleware;

use app\admin\api\Auth;
use app\admin\logic\AdminUserRoleLogic;
use think\Request;

/**
 * 权限处理
 * @package app\admin\middleware
 * @author GaryLee<321539047@qq.com>
 * @create 2024/5/31 14:56
 */
class Access
{

    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return Response
     */
    public function handle(Request $request, \Closure $next){
        $controller = $request->controller();
        $action = $request->action();
        $code = 0;
        $msg = '';
        if (!Auth::canAccess($controller, $action, $code, $msg)) {
            if ($request->isAjax() && $request->isJson()) {
                $response = json(['code' => $code, 'msg' => $msg, 'data' => []]);
            } else {
                if ($code === 401) {
                    //$response = admin_error_401_script();
                    //$response = response('401',401)->r;
                    $response = redirect((string)url('admin/index/login'));
                } else {
                    $response = view('public/403',[],403);
                }
            }

        } else {
            $response = $request->method() == 'OPTIONS' ? response('') : $next($request);
        }

        return $response;
    }

}
