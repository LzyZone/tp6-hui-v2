<?php
declare (strict_types = 1);

namespace app\admin\logic;

use app\admin\model\AdminLogModel;
use think\facade\App;

class AdminLogLogic{
    public static function record($content=''){
        $request = App::getInstance()->request;
        $data = [
            'm' => $request->root(),
            'c' => $request->controller(),
            'a' => $request->action(),
            'url' => $request->url(),
            'content' => $content,
            'data' => $request->isPost() ? input('post.') : '',
            'user_id' => admin_id() ?? 0
        ];
        (new AdminLogModel())->save($data);
    }
}
