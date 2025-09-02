<?php

namespace app\admin\model;

use app\model\AdminModel;

class AdminMenuModel extends AdminModel {
    protected $name = 'menu';

    public function per()
    {
        return $this->hasOne(AdminRolePerModel::class,'menu_id','id')->joinType('RIGHT');
    }

    public function leftMenu(){
        $this->field('id,name,m,c,a,icon')
            ->where('is_valid','=',1)->where('is_display','=',1)
            ->order('sort desc,id asc')->select();
    }
}
