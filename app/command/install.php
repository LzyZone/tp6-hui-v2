<?php
declare (strict_types = 1);

namespace app\command;

use app\admin\model\AdminMenuModel;
use app\admin\model\AdminRoleModel;
use app\admin\model\AdminRolePrivModel;
use app\admin\model\AdminUserModel;
use app\admin\model\AreaModel;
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
        }elseif($action == 'area'){
            $this->area();
        }
        // 指令输出
        $output->writeln('ok');
    }

    protected function area(){
        $model = new AreaModel();
        Db::connect($model->getConnection())->execute('truncate table '.$model->getTable());
        $data = [
            1 => '中国',
            2 => '澳大利亚',
            3 => '新西兰'
        ];

        foreach ($data as $k=>$v){
            $model::create([
                'pid' => 0,
                'area_name' => $v
            ]);
        }

        $china_cities = '河北省,山西省,辽宁省,吉林省,黑龙江省,江苏省,浙江省,安徽省,福建省,江西省,山东省,河南省,湖北省,湖南省,广东省,海南省,四川省,贵州省,云南省,陕西省,甘肃省,青海省,台湾省,内蒙古自治区,广西壮族自治区,西藏自治区,宁夏回族自治区,新疆维吾尔自治区,北京市,天津市,上海市,重庆市,香港特别行政区,澳门特别行政区';
        $china_cities = explode(',',$china_cities);
        foreach ($china_cities as $v){
            $model::create([
                'pid' => 1,
                'area_name' => $v
            ]);
        }

        $aus_cities = '悉尼 (Sydney),墨尔本 (Melbourne),布里斯班 (Brisbane),珀斯 (Perth),阿德莱德 (Adelaide),黄金海岸 (Gold Coast),纽卡斯尔 (Newcastle),堪培拉 (Canberra),阳光海岸 (Sunshine Coast),中央海岸 (Central Coast),卧龙岗 (Wollongong),吉朗 (Geelong),霍巴特 (Hobart)';
        $aus_cities = explode(',',$aus_cities);
        foreach ($aus_cities as $v){
            $model::create([
                'pid' => 2,
                'area_name' => $v
            ]);
        }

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
