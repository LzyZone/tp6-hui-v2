<?php
declare (strict_types = 1);

namespace app\admin\logic;

use app\admin\middleware\Auth;
use app\admin\model\AdminRoleModel;
use app\admin\model\AdminRolePerModel;
use app\admin\model\AdminRolePrivModel;
use app\admin\model\AdminUserModel;
use think\facade\App;
use think\facade\Config;
use think\facade\Request;

class AdminUserRoleLogic{
    private $model;
    public function __construct()
    {
        $this->model = new AdminRoleModel();
    }

    public function isAdmin($role_id){
        if(in_array($role_id,[1]))
            return true;
        else
            return false;
    }

    public function getValidRole($role_id){
        $model = $this->model->field('id,role_name')->where('is_valid','=',1);
        if(!$this->isAdmin($role_id)){
            $model->where('id','>',1);
        }
        return $model->select();
    }

    public function asyncPrivUpdate($menu_id,$m,$c,$a){
        $model = new AdminRolePrivModel();
        return $model->where('menu_id','=',$menu_id)->save([
            'm' => $m,
            'c' => $c,
            'a' => $a,
        ]);
    }

    public static function checkAccess($role_id,$c,$a,$m=null){
        $model = new AdminRolePrivModel();
        $where = [
            ['role_id','=',$role_id],
            ['c','=',$c],
            ['a','=',$a],
        ];
        return $model->where($where)->find();
    }
}
