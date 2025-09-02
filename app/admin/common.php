<?php
// 这是系统自动生成的公共文件
use app\admin\model\AdminUserModel;
use app\admin\model\AdminRoleModel;

function nav(){
    $app = \think\facade\App::getInstance();
    $c = $app->request->controller();
    $a = $app->request->action();
    $menuModel = new \app\admin\model\AdminMenuModel();
    $menu = $menuModel->where('c','=',$c)->where('a','=',$a)->find();
    $data = [];
    if($menu){
        $data[] = $menu->name;
        $pid = $menu->pid;
        while ($pid){
            $menu = $menuModel->where('id','=',$pid)->find();
            if($menu){
                array_unshift($data,$menu->name);
                $pid = $menu->pid;
            }else{
                break;
            }
        }
    }
    $nav = '<nav class="breadcrumb" style="background-color:#fff;padding: 0 24px">首页';
    if($data){
        foreach ($data as $name) {
            $nav .= "<span class='c - gray en'>/</span>{$name}";
        }
    }

    $nav .= '<a class="btn btn-success radius f-r" style="line-height:1.6em;margin-top:3px" href="javascript:location.replace(location.href);" title="刷新" ><i class="Hui-iconfont">&#xe68f;</i></a></nav>';
    return $nav;
}

function admin_set($data){
    return session('admin',$data);
}

/**
 * 当前管理员id
 * @return integer|null
 */
function admin_id(): ?int
{
    return session('admin.id');
}

/**
 * 当前管理员
 * @param null|array|string $fields
 * @return array|mixed|null
 * @throws Exception
 */
function admin($fields = null)
{
    refresh_admin_session();
    if (!$admin = session('admin')) {
        return null;
    }
    if ($fields === null) {
        return $admin;
    }

    if(strpos($fields,',')){
        $fields = explode(',',$fields);
    }

    if (is_array($fields)) {
        $results = [];
        foreach ($fields as $field) {
            $results[$field] = $admin[$field] ?? null;
        }
        return $results;
    }
    return $admin[$fields] ?? null;
}


/**
 * 刷新当前管理员session
 * @param bool $force
 * @return void
 * @throws Exception
 */
function refresh_admin_session(bool $force = false)
{
    $admin_session = session('admin');
    if (!$admin_session) {
        return null;
    }
    $admin_id = $admin_session['id'] ?? 0;
    if(empty($admin_id)){
        return null;
    }
    $time_now = time();
    // session在2秒内不刷新
    $session_ttl = 2;
    $session_last_update_time = session('admin.session_last_update_time', 0);
    if (!$force && $time_now - $session_last_update_time < $session_ttl) {
        return null;
    }

    $admin = AdminUserModel::find($admin_id);
    if (!$admin) {
        admin_set(null);
        return null;
    }
    $admin = $admin->toArray();
    //用户修改密码或者其它
    if ($admin['token'] != $admin_session['token']) {
        admin_set(null);
        return null;
    }

    // 账户被禁用
    if ($admin['is_valid'] != 1) {
        admin_set(null);
        return;
    }

    $admin_role = AdminRoleModel::where('id','=', $admin['role_id'])->find();
    //角色被删除
    if(!$admin_role){
        admin_set(null);
        return;
    }
    //角色被禁用
    if($admin_role['is_valid'] != 1){
        admin_set(null);
        return;
    }
    $admin_session['session_last_update_time'] = $time_now;
    admin_set($admin);
}

function admin_error_401_script(): Response
{
    return response("<script>top.location.href = '/admin/index/login';</script>");
}
