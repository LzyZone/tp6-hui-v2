<?php

declare (strict_types = 1);

namespace app\admin\logic;

use app\admin\model\OptionModel;

class OptionLogic {
    private static $dict = [];
    public static function getDict($name){
        if(isset(self::$dict[$name]))return self::$dict[$name];
        $value = OptionModel::where('name','=',$name)->value('value');
        if(!$value){
            self::$dict[$name] = false;
            return false;
        }
        $arr = json_decode($value,true);
        self::$dict[$name] = $arr;
        return $arr;
    }
}
