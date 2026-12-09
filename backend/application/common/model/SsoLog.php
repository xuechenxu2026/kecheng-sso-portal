<?php

namespace app\common\model;

use think\Model;

class SsoLog extends Model
{
    protected $name = 'sso_login_log';

    protected $type = [
        'user_id' => 'integer',
        'result'  => 'integer',
    ];
}
