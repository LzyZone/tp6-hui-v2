<?php
declare (strict_types = 1);

namespace app\command;

use app\admin\model\AdminMenuModel;
use app\admin\model\AdminRoleModel;
use app\admin\model\AdminRolePrivModel;
use app\admin\model\AdminUserModel;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\Output;
use think\facade\Db;
use think\facade\Env;

class install extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('app\command\install')
            ->addArgument('action',Argument::REQUIRED,'reset|menu|init')
            ->setDescription('the app\command\install command');
    }

    protected function execute(Input $input, Output $output)
    {
        $action = $input->getArgument('action');
        if($action == 'reset'){
            $this->resetAdmin();
        }elseif($action == 'init'){
            $this->init();
        }elseif($action == 'menu'){
            $this->menu();
        }
        // 指令输出
        $output->writeln('ok');
    }

    protected function resetAdmin(){
        $userModel = new AdminUserModel();
        Db::connect($userModel->getConnection())->execute('truncate table '.$userModel->getTable());
        $user = [
            'account' => 'admin',
            'username' => 'admin',
            'password' => '123456',
            'role_id'  => 1,
            'is_valid' => 1,
            'add_time' => date('Y-m-d H:i:s')
        ];
        $userModel::create($user);
    }


    protected function init(){
        $this->resetAdmin();

        $roleModel = new AdminRoleModel();
        Db::connect($roleModel->getConnection())->execute('truncate table '.$roleModel->getTable());
        $role = [
            'role_name' => '超级管理员',
            'role_desc' => '',
            'is_valid' => 1,
            'add_time' => date('Y-m-d H:i:s')
        ];
        $roleModel->save($role);

        $rolePrivModel = new AdminRolePrivModel();
        Db::connect($rolePrivModel->getConnection())->execute('truncate table '.$rolePrivModel->getTable());

        $menuModel = new AdminMenuModel();
        $menus = $menuModel->where('path','like','6%')->select();
        foreach ($menus as $menu){
            $rolePrivModel::create([
                'role_id' => 1,
                'm' => $menu->m,
                'c' => $menu->c,
                'a' => $menu->a,
            ]);
        }
    }

    protected function menu(){
        $data = [
            [
                'name' => '菜单管理',
                'c' => 'menu',
                'a' => 'index0',
                'children' => [
                    [
                        'name'  => '菜单列表',
                        'c'     => 'menu',
                        'a'     => 'index',
                        'children' => [
                            ['name'=>'添加','a'=>'add'],
                            ['name'=>'编辑','a'=>'edit'],
                            ['name'=>'删除','a'=>'delete']
                        ]
                    ]
                ]
            ],
            [
                'name' => '用户管理',
                'c' => 'user',
                'a' => 'index0',
                'children' => [
                    [
                        'name' => '用户列表',
                        'c' => 'use',
                        'a' => 'index',
                        'children' => [
                            ['name'=>'添加','a'=>'add'],
                            ['name'=>'编辑','a'=>'edit'],
                            ['name'=>'删除','a'=>'delete']
                        ]
                    ],
                    [
                        'name' => '角色列表',
                        'c' => 'role',
                        'a' => 'index',
                        'children' => [
                            ['name'=>'添加','a'=>'add'],
                            ['name'=>'编辑','a'=>'edit'],
                            ['name'=>'删除','a'=>'delete']
                        ]
                    ],
                    [
                        'name' => '权限设置',
                        'c' => 'role_priv',
                        'a' => 'index',
                        'children' => [
                            ['name'=>'添加','a'=>'add'],
                            ['name'=>'编辑','a'=>'edit'],
                            ['name'=>'删除','a'=>'delete']
                        ]
                    ],

                ]
            ]
        ];

        $menuModel = new AdminMenuModel();
        Db::connect($menuModel->getConnection())->execute('truncate table '.$menuModel->getTable());
        foreach($data as $pv){
            $children = $pv['children'];
            unset($pv['children']);
            $pv['m'] = 'admin';
            $pv['pid'] = 0;
            $pv['level'] = 0;
            $pv['add_time'] = date('Y-m-d H:i:s');
            $pvModel = $menuModel::create($pv);
            $pid = $pvModel->id;
            $pvModel->save(['path'=>$pid]);
            foreach ($children as $cv){
                $cv['m'] = $pv['m'];
                $cv['c'] = $cv['c'];
                $cv['pid'] = $pid;
                $cv['level'] = $pv['level']+1;
                $cv['add_time'] = date('Y-m-d H:i:s');
                $cvModel = $menuModel::create($cv);
                $cv_id = $cvModel->id;
                $cvModel->save(['path'=>sprintf('%s,%s',$pid,$cv_id)]);
                foreach ($cv['children'] as $sv){
                    $sv['m'] = $pv['m'];
                    $sv['c'] = $pv['c'];
                    $sv['pid'] = $cv_id;
                    $sv['level'] = $cv['level']+1;
                    $sv['add_time'] = date('Y-m-d H:i:s');
                    $svModel = $menuModel::create($sv);
                    $sv_id = $svModel->id;
                    $svModel->save(['path'=>sprintf('%s,%s,%s',$pid,$cv_id,$sv_id)]);
                }
            }
        }

    }
}
