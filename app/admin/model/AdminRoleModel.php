<?php

namespace app\admin\model;

use app\model\AdminModel;

class AdminRoleModel extends AdminModel {
    protected $name = 'role';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'add_time';
    protected $updateTime = 'update_time';

    public function getIsValidTextAttr($value,$data=[])
    {
        if($data['is_valid']){
            return '<span class="label label-primary radius">有效</span>';
        }else{
            return '<span class="label label-default radius">无效</span>';
        }
    }

    public function getRoleName($id){
        return $this->where('id','=',$id)->value('role_name');
    }

    public function getValidRoles(){
        return $this->where('is_valid','=','1')->field('id,role_name')->select();
    }
}
