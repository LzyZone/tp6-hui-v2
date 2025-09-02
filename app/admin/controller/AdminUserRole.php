<?php
declare (strict_types = 1);

namespace app\admin\controller;

use app\admin\logic\AdminLogLogic;
use app\admin\logic\AdminMenuLogic;
use app\admin\model\AdminMenuModel;
use app\admin\model\AdminRoleModel;
use app\admin\model\AdminRolePrivModel;
use app\admin\validate\AdminUserRoleValidate;
use app\AdminController;
use think\facade\View;

class AdminUserRole extends AdminController
{
    /**
     * @var AdminRoleModel
     */
    private $model;

    public function initialize(){
        parent::initialize();
        $this->model = new AdminRoleModel();
    }

    public function index()
    {
        $param = input('get.');
        $model = $this->model->where('is_delete','=','0');
        if(!empty($param['role_name'])){
            $model = $model->where('role_name','like',"%{$param['role_name']}%");
        }
        $list = $model->order('id desc')->paginate(20)->each(function ($item){
            if($item->is_valid){
                $valid_url = (string)url('ajax_set_valid',['id'=>$item['id'],'type'=>'off']);
                $valid_title = '确定禁用该用户?';
                $valid_icon = '<i class="Hui-iconfont">&#xe631;</i>';
                $item->is_valid_text = '<span class="label label-primary radius">有效</span>';
            }else{
                $valid_url = (string)url('ajax_set_valid',['id'=>$item['id'],'type'=>'on']);
                $valid_title = '确定启用该用户?';
                $valid_icon = '<i class="Hui-iconfont">&#xe615;</i>';
                $item->is_valid_text = '<span class="label label-default radius">无效</span>';
            }
            $_edit_url = url('edit',['id'=>$item['id']]);
            $_del_url = url('ajax_del',['id'=>$item['id']]);
            $_priv_url = url('priv',['role_id'=>$item['id']]);

            $item->action = '';
            if($item->id > 1){
                $item->action = <<<EOF
<a style="text-decoration:none" onClick="layer_confirm('{$valid_url}','{$valid_title}')" href="javascript:;" title="{$valid_title}">{$valid_icon}</a>
<a style="text-decoration:none" class="ml-5" data-href="{$_edit_url}" data-title="编辑" onClick="Hui_admin_tab(this)" href="javascript:;" title="编辑"><i class="Hui-iconfont">&#xe6df;</i></a>
<a style="text-decoration:none" class="ml-5" data-href="{$_priv_url}" data-title="设置权限" onClick="Hui_admin_tab(this)" href="javascript:;" title="设置权限"><i class="Hui-iconfont">&#xe61d;</i></a>
<a style="text-decoration:none" class="ml-5" onClick="layer_confirm('{$_del_url}','确定要删除角色?')" href="javascript:;" title="删除角色"><i class="Hui-iconfont">&#xe6e2;</i></a>
EOF;
            }

        });

        return View::fetch('',[
            'list' => $list,
            'page' => $list->render(),
            'total' => $list->total(),
            'add_url' => url('add')
        ]);
    }

    public function add()
    {
        if($this->request->isPost()){
            return $this->_modify();
        }
        $data = [
            'id' => 0,
            'role_name' => '',
            'role_desc' => '',
        ];
        return View::fetch('modify',['data'=>$data]);
    }

    public function edit()
    {
        if($this->request->isPost()){
            return $this->_modify();
        }
        $id = input('get.id',0,'intval');
        $role = $this->model->where('id','=',$id)->find();
        $data = [
            'data' => $role
        ];
        return View::fetch('modify',$data);
    }


    public function priv()
    {
        $privModel = new AdminRolePrivModel();
        if($this->request->isPost()){
            $json = ['status'=>'n','msg'=>'操作失败'];
            try{
                $data = input('post.');
                if(empty($data['role_id'])){
                    throw new \Exception('操作失败');
                }

                $menuModel = new AdminMenuModel();
                $privModel->where('role_id','=',$data['role_id'])->delete();
                if(!empty($data['ids'])){
                    foreach ($data['ids'] as $menu_id){
                        $menu = $menuModel->where('id','=',$menu_id)->field('id,m,c,a')->find();
                        $privModel = new AdminRolePrivModel();
                        if($menu){
                            $privModel->save([
                                'role_id' => $data['role_id'],
                                'm' => strtolower($menu['m']),
                                'c' => strtolower($menu['c']),
                                'a' => strtolower($menu['a']),
                                'menu_id' => $menu['id']
                            ]);
                        }
                    }
                }

                $json = ['status'=>'y','msg'=>'操作成功'];

            }catch (\Exception $e){

            }
            return json($json);
        }

        $role_id = input('get.role_id',0,'intval');
        $priv_list = $privModel->where('role_id','=',$role_id)->field('CONCAT(m,c,a) mca')->select();
        if($priv_list){
            $priv_list = $priv_list->toArray();
            $priv_list = array_column($priv_list,'mca');
            foreach ($priv_list as $k=>$v){
                $priv_list[$k] = strtolower($v);
            }
        }
        $menus = (new AdminMenuLogic())->getPrivMenus($priv_list);
        $data = [
            'menus' => $menus,
            'role_id' => $role_id,
            'role' => $this->model->where('id','=',$role_id)->find()
        ];
        return View::fetch('priv',$data);
    }

    private function _modify(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        try {
            $data = input('post.');
            $validate = new AdminUserRoleValidate();
            $check = $validate->check($data);
            if(!$check){
                throw new \Exception($validate->getError());
            }

            if(!empty($data['id'])){
                if($data['id'] == 1){
                    throw new \Exception('当前角色无法修改');
                }
                $model = $this->model->where('id','=',$data['id'])->find();
                $log = sprintf('编辑角色，角色ID=%s,角色名=%s',$model->id,$model->role_name);
            }else{
                $model = $this->model;
                $log = sprintf('创建角色，角色ID=%s,角色名=%s',$model->id,$model->role_name);
            }
            $model->save($data);

            AdminLogLogic::record($log);

            $json = ['status'=>'y','msg'=>'操作成功'];
        }catch (\Exception $e){
            $json['msg'] = $e->getMessage();
        }

        return json($json);
    }


    public function ajax_set_valid(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        if($this->request->isAjax()){
            $id = input('get.id',0,'intval');
            $type = input('get.type');

            if($id == 1){
                throw new \Exception('当前角色不允许操作');
            }

            $role = $this->model->where('id','=',$id)->find();

            if($type == 'on'){
                $role->where('id','=',$id)->save([
                    'is_valid' => 1
                ]);
                $log = sprintf('启用角色，角色ID=%s,角色名=%s',$role->id,$role->role_name);
            }else{
                $role->where('id','=',$id)->save([
                    'is_valid' => 0
                ]);
                $log = sprintf('禁用角色，角色ID=%s,角色名=%s',$role->id,$role->role_name);
            }

            AdminLogLogic::record($log);

            $json = ['status'=>'y','msg'=>'操作成功'];
        }
        return json($json);
    }

    public function ajax_del(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        if($this->request->isAjax()){
            $id = input('get.id',0,'intval');
            if($id == 1){
                throw new \Exception('当前角色不允许操作');
            }
            $this->model->where('id','=',$id)->save([
                'is_delete' => 1,
                'delete_time' => date('Y-m-d H:i:s')
            ]);
            $json = ['status'=>'y','msg'=>'操作成功'];
        }
        return json($json);
    }
}
