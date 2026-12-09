<?php

namespace app\common\model;

use think\Model;

class SsoApp extends Model
{
    protected $name = 'sso_app';

    protected $hidden = ['deletetime'];

    protected $append = ['callback_list'];

    public function getCallbackListAttr($value, $data)
    {
        $list = json_decode(isset($data['callback_urls']) ? $data['callback_urls'] : '', true);
        return is_array($list) ? $list : [];
    }

    public function setCallbackUrlsAttr($value)
    {
        if (is_array($value)) {
            $value = array_values(array_filter(array_map('trim', $value)));
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }
}
