<?php
namespace app\admin\validate;

use app\admin\model\AdminUserModel;
use think\Validate;

class AdminUserValidate extends Validate{

    protected $rule = [
        'username' => 'require',
        'account'  =>  'require|checkAccount',
        'role_id'  =>  'require'
    ];

    protected $message = [
        'username.require' => '请输入用户名',
        'account.require' => '请输入账号',
        'account.checkAccount' => '账号已存在',
        'role_id.require' => '请选择所属角色',
        'password.require' => '请输入密码',
        'password.min' => '密码长度必须大于6个字符',
        'password.confirm' => '两次密码输入不正确',
    ];

    protected function checkAccount($value,$rule,$data=[]){
        $model = new AdminUserModel();
        if(empty($data['id'])){
            $user = $model->where('account','=',$value)->find();
        }else{
            $user = $model->where('account','=',$value)->where('id','<>',$data['id'])->find();
        }
        return $user ? false : true;
    }
}
