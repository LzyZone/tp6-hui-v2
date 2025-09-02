<?php
namespace app\admin\validate;

use think\Validate;

class OptionValidate extends Validate{

    protected $rule = [
        'id'   => 'require',
        'name' => 'require|unique:option',
        'value' => 'require'
    ];

    protected $message = [
        'id.require' => '编辑失败',
        'name.require' => '请输入配置名',
        'value.require' => '请输入配置值',
        'name.unique' => '输入的配置名称已存在'
    ];

    protected $scene = [
        'edit' => ['id','name','value'],
        'add' => ['name','value']
    ];
}
