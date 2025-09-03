<?php
declare (strict_types = 1);

namespace app\admin\logic;

use app\admin\model\AdminMenuModel;
use app\admin\model\AdminRolePerModel;
use app\admin\model\AdminRolePrivModel;
use think\facade\Db;

class AdminMenuLogic{
    private $model;
    public function __construct()
    {
        $this->model = new AdminMenuModel();
    }

    public function setRoleMenu($role_id){
        AdminRolePerModel::where('id','>',0)->delete();
        $menus = $this->model->where('id','in',[95,96,97,98,99])->select();
        foreach ($menus as $menu){
            AdminRolePerModel::create([
                'role_id' => $role_id,
                'menu_id' => $menu->id,
                'm' => $menu->m,
                'c' => $menu->c,
                'a' => $menu->a,
            ]);
        }
    }

    public function getMyMenus($role_id,$exclude=false){
        if($role_id > 1){
            $priv_tab = (new AdminRolePrivModel())->getTable();
            $menus = $this->model->alias('a')
                ->join($priv_tab.' b','a.m=b.m and a.c=b.c and a.a=b.a','LEFT')
                ->field('a.id,a.pid,a.name,a.m,a.c,a.a,a.icon')
                ->where('a.is_valid','=',1)
                ->where('a.is_display','=',1)
                ->where('a.level','<=',1)
                ->where('b.role_id','=',$role_id)
                ->order('a.sort desc,a.id asc')
                ->select();
        }else{
            $menus = $this->model->alias('a')
                ->field('a.id,a.pid,a.name,a.m,a.c,a.a,a.icon')
                ->where('a.is_valid','=',1)
                ->where('a.is_display','=',1)
                ->where('a.level','<=',1)
                ->order('a.sort desc,a.id asc')
                ->select();
        }

        if($menus && $exclude){
            $menus = $menus->toArray();
            foreach ($menus as $k=>$v){
                $_mca = $v['m'].$v['c'].$v['a'];
                if(!in_array($_mca,$exclude)){
                    unset($menus[$k]);
                }
            }
        }elseif($menus){
            $menus = $menus->toArray();
        }
        return $menus ? $this->formatMenu($menus) : [];
    }

    public function formatMenu($menus){
        $data = [];
        $parents = $this->_getParents($menus);
        foreach ($parents as $parent){
            $val = $parent;
            $val['url'] = (string)url($val['c'].'/'.$val['a']);
            $val['children'] = $this->_getChildren($menus,$val['id']);
            $data[] = $val;
        }
        return $data;
    }

    private function _getParents($menus){
        $data = [];
        foreach ($menus as $v){
            if($v['pid'] == 0){
                $data[] = $v;
            }
        }
        return $data;
    }

    private function _getChildren(&$menus,$pid=0){
        $data = [];
        foreach ($menus as $k=>$v){
            if($v['pid'] == $pid){
                $v['url'] = (string)url($v['c'].'/'.$v['a']);
                $_child = $this->_getChildren($menus,$v['id']);
                $v['children'] = $_child;
                $data[] = $v;
                unset($menus[$k]);
            }
        }
        return $data;
    }


    public function getDepthMenus($where=[]){
        $menus = $this->model->field('id,pid,name,sort,m,c,a')
            ->where($where)->select()->toArray();
        $parents = $this->_getParents($menus);
        $data = [];
        foreach ($parents as $v){
            $v['children'] = $this->_getChildren($menus,$v['id']);
            $data[] = $v;
        }

        $data2 = [];
        foreach ($data as $v){
            $_children = $v['children'];
            unset($v['children']);
            $v['action'] = $this->_getAction($v['id']);
            $data2[] = $v;
            $arr = $this->_getChildrenAndLevel($_children,1);
            $data2 = array_merge($data2,$arr);
        }
        return $data2;
    }


    public function getPrivMenus($priv=[]){
        $menus = $this->model->field('id,pid,name,sort,m,c,a,path')->where('id > 0')->select()->toArray();
        $parents = $this->_getParents($menus);
        $data = [];
        foreach ($parents as $v){
            $v['children'] = $this->_getChildren($menus,$v['id']);
            $data[] = $v;
        }

        $data2 = [];
        foreach ($data as $v){
            $_children = $v['children'];
            unset($v['children']);
            $_path = str_replace(',','-',$v['path']);
            $_mca = strtolower($v['m'].$v['c'].$v['a']);
            $_checked = in_array($_mca,$priv) ? 'checked' : '';
            $v['name'] = '<input type="checkbox" name="ids[]" '.$_checked.' class="menu-item menu-'.$_path.'" value="'.$v['id'].'" data-pid="'.$v['pid'].'" data-path="'.$_path.'"/> '.$v['name'];
            $data2[] = $v;
            $arr = $this->_getChildrenAndLevelCheckBox($_children,1,$priv);
            $data2 = array_merge($data2,$arr);
        }
        return $data2;
    }

    private function _getAction($id){
        $add_url = (string)url('Menu/add',['pid'=>$id]);
        $edit_url = (string)url('Menu/edit',['id'=>$id]);
        $del_url = (string)url('Menu/ajax_del',['id'=>$id]);
        return <<<EOF
<a title="添加" href="javascript:;" onclick="layer_open('添加菜单','{$add_url}','600')" style="text-decoration:none"><i class="Hui-iconfont">&#xe600;</i></a>
<a title="编辑" class="ml-5" href="javascript:;" onclick="layer_open('编辑菜单','{$edit_url}','600')" style="text-decoration:none"><i class="Hui-iconfont">&#xe6df;</i></a>
<a title="删除" class="ml-5" href="javascript:;" onclick="layer_confirm('{$del_url}')" class="ml-5" style="text-decoration:none"><i class="Hui-iconfont">&#xe6e2;</i></a>
EOF;

    }


    private function _getChildrenAndLevel($menus,$level,$action=true){
        $data = [];
        $count = count($menus);
        $_space = implode('',array_fill(0,$level*2,'&nbsp;'));
        foreach ($menus as $k=>$v){
            $_children = $v['children'];
            unset($v['children']);
            if($count == 1 || $k+1 == $count){
                $_icon = '└ ';
            }else{
                $_icon = '├ ';
            }
            $v['name'] = $_space.$_icon.$v['name'];
            $v['action'] = $action ? $this->_getAction($v['id']) : '';
            $data[] = $v;
            $_arr = $this->_getChildrenAndLevel($_children,$level+1,$action);
            if($_arr)$data = array_merge($data,$_arr);
        }
        return $data;
    }

    private function _getChildrenAndLevelCheckBox($menus,$level,$priv=[]){
        $data = [];
        $count = count($menus);
        $_space = implode('',array_fill(0,$level*2,'&nbsp;'));
        foreach ($menus as $k=>$v){
            $_children = $v['children'];
            $_path = str_replace(',','-',$v['path']);
            unset($v['children']);
            $_mca = strtolower($v['m'].$v['c'].$v['a']);
            $_checked = in_array($_mca,$priv) ? 'checked' : '';
            if($count == 1 || $k+1 == $count){
                $_icon = '└ <input type="checkbox" '.$_checked.' name="ids[]" class="menu-item menu-'.$_path.'" value="'.$v['id'].'" data-pid="'.$v['pid'].'" data-path="'.$_path.'"/> ';
            }else{
                $_icon = '├ <input type="checkbox" '.$_checked.' name="ids[]" class="menu-item menu-'.$_path.'" value="'.$v['id'].'" data-pid="'.$v['pid'].'" data-path="'.$_path.'"/> ';
            }
            $v['name'] = $_space.$_icon.$v['name'];
            $data[] = $v;
            $_arr = $this->_getChildrenAndLevelCheckBox($_children,$level+1,$priv);
            if($_arr)$data = array_merge($data,$_arr);
        }
        return $data;
    }
}
