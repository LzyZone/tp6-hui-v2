<?php

namespace app\admin\model;

use app\model\AdminModel;

class AdminLogModel extends AdminModel {
    protected $name = 'log';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'add_time';

    public function setDataAttr($value){
        return json_encode($value,JSON_UNESCAPED_UNICODE);
    }

    public function user(){
        return $this->hasOne(AdminUserModel::class,'id','user_id');
    }
}
