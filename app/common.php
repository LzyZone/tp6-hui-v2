<?php
// 应用公共文件

function random_str($len=6,$type=0){
    $chars = [
        1 => '0123456789',
        2 => 'abcdefghijklmnopqrstuvwxyz',
        3 => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
        4 => '#$%^&*+-'
    ];

    $char = '';
    if(isset($chars[$type]))
        $char = $chars[$type];
    else
        $char = implode('',$chars);

    $str = '';
    $char_len = strlen($char);
    for($i=0;$i<$len;$i++){
        $index = mt_rand(0,$char_len);
        $str .= substr($char,$index,1);
    }
    return $str;
}
