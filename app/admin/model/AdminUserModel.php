<?php

namespace app\admin\model;

use app\model\AdminModel;
use think\facade\Env;

class AdminUserModel extends AdminModel {
    protected $name = 'user';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'add_time';

    public function role(){
        return $this->hasOne(AdminRoleModel::class,'id','role_id')->bind(['role_name']);
    }

    public function setPasswordAttr($value){
        $encrypt = Env::get('app.encrypt');
        return md5($value.$encrypt);
    }

    public function getIsValidTextAttr($value,$data=[])
    {
        if($data['is_valid']){
            return '<span class="label label-primary radius">有效</span>';
        }else{
            return '<span class="label label-default radius">无效</span>';
        }
    }
}
