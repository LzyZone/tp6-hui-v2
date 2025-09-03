<?php
declare (strict_types = 1);

namespace app\admin\controller;

use app\admin\logic\AdminMenuLogic;
use app\admin\logic\AdminUserLogic;
use app\admin\middleware\Auth;
use app\admin\model\AdminRolePerModel;
use app\AdminController;
use think\facade\Validate;
use think\facade\View;

class Index extends AdminController
{
    protected $noNeedLogin = ['login'];
    protected $noNeedAuth = ['index','login','welcome','login_out'];

    public function index()
    {
        $menus = (new AdminMenuLogic())->getMyMenus(admin('role_id'));
        View::assign('menus',$menus);
        return View::fetch();
    }

    public function welcome()
    {
        return View::fetch();
    }

    public function login(){
        if($this->request->isPost()){
            $data = input('post.');
            $json = ['status'=>'n','msg'=>'登录失败'];
            try{
                $validate = Validate::rule([
                    'account' => 'require',
                    'password' => 'require',
                    'code'     => 'require'
                ])->message([
                    'account.require' => '请输入账号',
                    'password.require' => '请输入密码',
                    'code.require' => '请输入验证码',
                    'code.captcha' => '验证码错误',
                ]);


                if(!$validate->check($data)){
                    throw new \Exception($validate->getError());
                }

                $userLogic = new AdminUserLogic();
                $userLogic->login($data['account'],$data['password']);

                $json = ['status'=>'y','msg'=>'登录成功','url'=>(string)url('index/index')];

            }catch (\Exception $e){
                $json['msg'] = $e->getMessage();
            }
            return json($json);
        }
        return View::fetch('',['page_title'=>'登录']);
    }

    public function login_out(){
        admin_set(null);
        return redirect('index/login');
    }
}
