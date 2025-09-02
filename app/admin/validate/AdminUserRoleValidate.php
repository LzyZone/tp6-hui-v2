<?php
namespace app\admin\validate;

use app\admin\model\AdminRoleModel;
use think\Validate;

class AdminUserRoleValidate extends Validate{

    protected $rule = [
        'role_name'  =>  'require|checkName'
    ];

    protected $message = [
        'role_name.require' => '请输入角色名称',
        'role_name.checkName' => '该角色名称已存在'
    ];

    protected $scene = [
        'add' => ['password']
    ];

    protected function checkName($value,$rule,$data=[]){
        $model = new AdminRoleModel();
        if(empty($data['id'])){
            $user = $model->where('is_delete','=','0')->where('role_name','=',$value)->find();
        }else{
            $user = $model->where('is_delete','=','0')->where('role_name','=',$value)->where('id','<>',$data['id'])->find();
        }
        return $user ? false : true;
    }
}
