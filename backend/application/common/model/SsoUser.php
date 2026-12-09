<?php

namespace app\common\model;

use think\Model;

class SsoUser extends Model
{
    protected $name = 'sso_user';

    protected $hidden = ['password', 'deletetime'];

    protected $type = [
        'id' => 'integer',
        'status' => 'integer',
    ];
}
