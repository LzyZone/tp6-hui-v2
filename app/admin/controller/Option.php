<?php
declare (strict_types = 1);

namespace app\admin\controller;

use app\admin\logic\AdminLogLogic;
use app\admin\logic\AdminUserLogic;
use app\admin\middleware\Auth;
use app\admin\model\AdminUserModel;
use app\admin\model\OptionModel;
use app\admin\validate\AdminUserValidate;
use app\admin\validate\OptionValidate;
use app\AdminController;
use think\facade\Validate;
use think\facade\View;

class Option extends AdminController
{
    /**
     * @var OptionModel
     */
    private $model;

    public function initialize(){
        parent::initialize();
        $this->model = new OptionModel();
    }

    public function index()
    {
        $where = [];
        $param = input('get.');
        $model = $this->model;
        if(!empty($param['name']))$where[] = ['name','like',"%{$param['name']}%"];
        $list = $model->where($where)->order('id desc')->paginate(20)->each(function ($item){
            $_edit_url = url('edit',['id'=>$item['id'],'type'=>$item['type']]);
            $_del_url = url('ajax_del',['id'=>$item['id']]);
            if($item['type'] == 1){
                $_value_arr = json_decode($item['value'],true);
                $item['value'] = '';
                foreach ($_value_arr as $v){
                    $item['value'] .= "<span class='label label-primary radius mr-10'>{$v['value']}: {$v['name']}</span>";
                }
            }
            $item['action'] = <<<EOF
<a style="text-decoration:none" class="ml-5" onClick="layer_open('编辑','$_edit_url','600x400')" href="javascript:;" title="编辑"><i class="Hui-iconfont">&#xe6df;</i></a>
<a style="text-decoration:none" class="ml-5" onClick="layer_confirm('$_del_url','确定删除？')" href="javascript:;" title="删除"><i class="Hui-iconfont">&#xe6e2;</i></a>
EOF;

            $item['edit_url'] =$_edit_url;
            $item['del_url'] =$_del_url;
        });

        return View::fetch('',[
            'list' => $list,
            'page' => $list->render(),
            'total' => $list->total(),
            'add_url' => url('add'),
            'add_dict_url' => url('add?type=1')
        ]);
    }

    public function add()
    {
        if($this->request->isPost()){
            $json = ['status'=>'n','msg'=>'操作失败'];
            try {
                $data = input('post.');

                if($data['type'] == 1){
                    $field_value = $data['field_value'] ?? [];
                    if(empty($field_value)){
                        throw new \Exception('请输入字典值');
                    }

                    $data['value'] = [];
                    $field_name = $data['field_name'] ?? [];

                    foreach ($field_value as $k=>$v){
                        if(empty($field_name[$k]) || !is_array($field_name)){
                            throw new \Exception('请输入字典标题');
                        }
                        $data['value'][] = [
                            'value' => $v,
                            'name' => $field_name[$k]
                        ];
                    }
                    $data['value'] = json_encode($data['value'],JSON_UNESCAPED_UNICODE);
                }

                $validate = new OptionValidate();
                $check = $validate->scene('add')->check($data);
                if(!$check){
                    throw new \Exception($validate->getError());
                }

                $this->model->save($data);

                //AdminLogLogic::record(sprintf('添加用户，用户id=%s,用户名=%s',$this->model->id,$this->model->username));

                $json = ['status'=>'y','msg'=>'操作成功'];

            }catch (\Exception $e){
                $json['msg'] = $e->getMessage();
            }

            return json($json);
        }
        $data = [
            'type' => $this->request->get('type',0)
        ];

        $template = 'add';
        if($data['type'] == 1){
            $template = 'add_dict';
        }

        return View::fetch($template,$data);
    }

    public function edit()
    {
        if($this->request->isPost()){
            $json = ['status'=>'n','msg'=>'操作失败'];
            try {
                $data = input('post.');

                if($data['type'] == 1){
                    $field_value = $data['field_value'] ?? [];
                    if(empty($field_value)){
                        throw new \Exception('请输入字典值');
                    }

                    $data['value'] = [];
                    $field_name = $data['field_name'] ?? [];

                    foreach ($field_value as $k=>$v){
                        if(empty($field_name[$k]) || !is_array($field_name)){
                            throw new \Exception('请输入字典标题');
                        }
                        $data['value'][] = [
                            'value' => $v,
                            'name' => $field_name[$k]
                        ];
                    }
                    $data['value'] = json_encode($data['value'],JSON_UNESCAPED_UNICODE);
                }

                $validate = new OptionValidate();
                $check = $validate->scene('edit')->check($data);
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
        $option = $this->model->where('id','=',$id)->find();
        $template = 'edit';
        if($option['type'] == 1){
            $template = 'edit_dict';
            $option['value'] = json_decode($option['value'],true);
        }
        $data = [
            'option' => $option
        ];
        return View::fetch($template,$data);
    }

    public function ajax_del(){
        $json = ['status'=>'n','msg'=>'操作失败'];
        if($this->request->isAjax()){
            $id = input('get.id',0,'intval');
            $data = $this->model->where('id','=',$id)->find();
            $data->delete();
            $json = ['status'=>'y','msg'=>'操作成功'];
        }
        return json($json);
    }
}
