<?php
declare (strict_types = 1);

namespace app\admin\logic;

use app\admin\model\AdminRoleModel;
use app\admin\model\AdminRolePerModel;
use app\admin\model\AdminRolePrivModel;
use app\admin\model\AdminUserModel;
use think\facade\Config;
use think\facade\Db;
use think\facade\Request;

class AdminUserLogic{
    private $model;
    public function __construct()
    {
        $this->model = new AdminUserModel();
    }

    public function login($account,$password){
        $user = $this->model->where('account','=',$account)->find();

        //用户不存在
        if(!$user){
            throw new \Exception('账号密码错误',-1);
        }

        //账号被禁用
        if(!$user->is_valid){
            throw new \Exception('账号已被禁用,请联系管理员',-2);
        }

        //错误次数上限
        $err_limit = Config::get('app.login_err_limit');
        if($err_limit && $user->login_err_num > $err_limit){
            throw new \Exception('账号已被锁定,请联系管理员',-3);
        }

        $salt = env('app.encrypt');
        $true_pwd = md5($password.$salt);
        if($true_pwd != $user->password) {
            $user->save([
                'login_err_num' => Db::raw('login_err_num+1')
            ]);
            throw new \Exception('密码输入错误',0);
        }

        $uuid = uniqid();
        $user->save([
            'token' => $uuid,
            'login_err_num' => 0,
            'last_login_time' => date('Y-m-d H:i:s'),
            'last_login_ip' => Request::ip()
        ]);

        $user->token = $uuid;
        $roleModel = new AdminRoleModel();
        $role = $roleModel->where('is_valid','=',1)->where('id','=',$user->role_id)->find();
        if(!$role){
            throw new \Exception('账号角色已被禁用，无法登录',-4);
        }
        $user->role_name = $role->role_name;

//        $role_priv = false;
//        //获取角色权限
//        if($user->role_id > 1){
//            $rolePrivModel = new AdminRolePrivModel();
//            $role_priv = $rolePrivModel->where('role_id','=',$user->role_id)->field('concat(m,c,a) mca')->select();
//            $role_priv = $role_priv ? array_column($role_priv->toArray(),'mca') : false;
//        }
//        $user->rolePriv = $role_priv;
        //设置授权
        admin_set($user->toArray());
        return $user;
    }

    public function checkPassword($password,$db_password){
        $salt = Config::get('app.encrypt');
        $true_pwd = md5($password.$salt);
        if($true_pwd != $db_password) {
            return false;
        }
        return true;
    }

    public function getToken($user_id){
        return $this->model->where('id','=',$user_id)->value('token');
    }

    public function getList($is_valid=true){
        $where = [];
        if($is_valid)$where[] = ['is_valid','=',1];
        return $this->model->where($where)->order('id asc')->column('id,username');
    }
}
