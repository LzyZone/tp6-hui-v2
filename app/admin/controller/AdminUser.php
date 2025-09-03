<?php
declare (strict_types = 1);

namespace app\admin\controller;

use app\admin\logic\AdminLogLogic;
use app\admin\logic\AdminUserLogic;
use app\admin\logic\AdminUserRoleLogic;
use app\admin\middleware\Auth;
use app\admin\model\AdminUserModel;
use app\admin\validate\AdminUserValidate;
use app\AdminController;
use think\facade\Validate;
use think\facade\View;

class AdminUser extends AdminController
{
    /**
     * @var AdminUserModel
     */
    private $model;
    /**
     * @var AdminUserRoleLogic
     */
    private $roleLogic;
    protected $noNeedAuth = ['change_pwd'];

    public function initialize(){
        parent::initialize();
        $this->model = new AdminUserModel();
        $this->roleLogic = new AdminUserRoleLogic();
    }

    public function index()
    {
        $where = [];
        $param = input('get.');
        $model = $this->model;
        if(!empty($param['username'])){
            $model = $model->where('username','like',"%{$param['username']}%");
        }
        $list = $model->with('role')->where($where)->order('id desc')->paginate(20)->each(function ($item){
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
            $_reset_password = url('ajax_reset_password',['id'=>$item['id'],'id'=>$item['id']]);
            $_del_url = url('ajax_del',['id'=>$item['id']]);

            //非超级管理员或当前为超级管理员
            if($item->role_id > 1 || admin('role_id') == 1) {
                $item->action = <<<EOF
<a style="text-decoration:none" onClick="layer_confirm('{$valid_url}','{$valid_title}')" href="javascript:;" title="{$valid_title}">{$valid_icon}</a>
EOF;
            }

            //非超级管理员则可以重置密码
            if($item->id > 1 || admin('role_id') == 1){
                $item->action .= <<<EOF
<a style="text-decoration:none"  class="ml-5" onClick="layer_confirm('{$_reset_password}','确定重置密码?',(res)=>{resetPasswordCallback(res)})" href="javascript:;" title="重置密码"><i class="Hui-iconfont">&#xe63f;</i></a>
EOF;
            }

            //非超级管理员或当前为超级管理员
            if($item->role_id > 1 || admin('role_id') == 1){
                $item->action .= <<<EOF
<a style="text-decoration:none" class="ml-5" data-href="{$_edit_url}" data-title="编辑" onClick="Hui_admin_tab(this)" href="javascript:;" title="编辑"><i class="Hui-iconfont">&#xe6df;</i></a>
<a style="text-decoration:none" class="ml-5" onClick="layer_confirm('{$_del_url}','确定要删除用户?')" href="javascript:;" title="删除用户"><i class="Hui-iconfont">&#xe6e2;</i></a>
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
            $json = ['status'=>'n','msg'=>'操作失败'];
            try {
                $data = input('post.');

                $validate = new AdminUserValidate();
                $check = $validate
                    ->append('password','require|min:6|confirm:password2')
                    ->check($data);
                if(!$check){
                    throw new \Exception($validate->getError());
                }

                /**
                 * @var AdminUserModel
                 */
                $this->model->save($data);

                AdminLogLogic::record(sprintf('添加用户，用户id=%s,用户名=%s',$this->model->id,$this->model->username));

                $json = ['status'=>'y','msg'=>'操作成功'];

            }catch (\Exception $e){
                $json['msg'] = $e->getMessage();
            }

            return json($json);
        }
        $data = [
            'roles' => $this->roleLogic->getValidRole(admin('role_id'))
        ];
        return View::fetch('',$data);
    }

    public function edit()
    {
        if($this->request->isPost()){
            $json = ['status'=>'n','msg'=>'操作失败'];
            try {
                $data = input('post.');

                $validate = new AdminUserValidate();
                $check = $validate->check($data);
                if(!$check){
                    throw new \Exception($validate->getError());
                }

                $user = $this->model->where('id','=',$data['id'])->find();

                $user->save($data);
                $json = ['status'=>'y','msg'=>'操作成功'];

                AdminLogLogic::record(sprintf('编辑用户，用户id=%s,用户名=%s',$user->id,$user->username));

            }catch (\Exception $e){
                $json['msg'] = $e->getMessage();
            }

            return json($json);
        }
        $id = input('get.id',0,'intval');
        $user = $this->model->where('id','=',$id)->find();
        $data = [
            'user' => $user,
            'roles' => $this->roleLogic->getValidRole(admin('role_id'))
        ];
        return View::fetch('',$data);
    }


    public function change_pwd()
    {
        if($this->request->isPost()){
            $json = ['status'=>'n','msg'=>'操作失败'];
            try {
                $data = input('post.');

                $validate = Validate::rule([
                    'old_password' => 'require',
                    'password' => 'require|min:6|confirm:password2'
                ])->message([
                    'old_password.require' => '请输入原密码',
                    'password.require' => '请输入新密码',
                    'password.min' => '密码长度至少需要6个字符',
                    'password.confirm' => '两次密码输入不正确',
                ]);

                $check = $validate->check($data);
                if(!$check){
                    throw new \Exception($validate->getError());
                }

                $user = $this->model->where('id','=',admin_id())->find();

                $check_password = (new AdminUserLogic())->checkPassword($data['old_password'],$user->password);
                if(!$check_password){
                    throw new \Exception('原密码输入错误');
                }

                $data['token'] = uniqid();
                $user->save($data);

                AdminLogLogic::record(sprintf('修改密码，用户id=%s,用户名=%s',$user->id,$user->username));

                admin_set(null);

                $json = ['status'=>'y','msg'=>'操作成功','url'=>url('index/login_out')];

            }catch (\Exception $e){
                $json['msg'] = $e->getMessage();
            }

            return json($json);
        }

        return View::fetch();
    }

    public function ajax_set_valid(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        if($this->request->isAjax()){
            $id = input('get.id',0,'intval');
            $type = input('get.type');
            $user = $this->model->where('id','=',$id)->find();

            if($type == 'on'){
                $user->where('id','=',$id)->save([
                    'is_valid' => 1
                ]);
                $log = sprintf('启用用户,用户ID=%s，用户名：%s',$user->id,$user->username);

            }else{
                $user->where('id','=',$id)->save([
                    'is_valid' => 0,
                    'token' => uniqid()
                ]);
                $log = sprintf('禁用用户,用户ID=%s，用户名：%s',$user->id,$user->username);
            }

            //记录日志
            AdminLogLogic::record($log);

            $json = ['status'=>'y','msg'=>'操作成功'];
        }
        return json($json);
    }

    public function ajax_reset_password(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        if($this->request->isAjax()){
            $id = input('get.id',0,'intval');
            $random_password = random_str(9);
            $model = $this->model->where('id','=',$id)->find();
            $model->save(['password'=>$random_password]);
            AdminLogLogic::record(sprintf('重置密码，用户id=%s,用户名=%s',$model->id,$model->username));
            $json = ['status'=>'y','msg'=>'操作成功','password'=>$random_password];
        }
        return json($json);
    }

    public function ajax_del(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        if($this->request->isAjax()){
            $id = input('get.id',0,'intval');
            $user = $this->model->where('id','=',$id)->find();
            $log = sprintf('删除用户，用户id=%s,用户名=%s',$user->id,$user->username);
            $user->delete();
            $json = ['status'=>'y','msg'=>'操作成功'];
            AdminLogLogic::record($log);
        }
        return json($json);
    }
}
