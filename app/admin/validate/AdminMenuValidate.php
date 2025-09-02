<?php
namespace app\admin\validate;

use think\Validate;

class AdminMenuValidate extends Validate{
    protected $rule = [
        'name' => 'require',
        'c'  =>  'require',
        'm'  =>  'require',
        'a'  =>  'require'
    ];

    protected $message = [
        'name.require' => '请输入菜单名称',
        'c.require' => '请输入菜单名称',
        'm.require' => '请输入模型名称',
        'a.require' => '请输入方法名称',
    ];
}
