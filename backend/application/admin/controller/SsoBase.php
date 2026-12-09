<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 后台控制器基类 / Admin Controller Base
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 兼容 FastAdmin 不同版本初始化钩子的基类
 */
abstract class SsoBase extends Backend
{
    protected $model = null;

    abstract protected function initModel();

    public function _initialize()
    {
        if (method_exists(get_parent_class(__CLASS__), '_initialize')) {
            parent::_initialize();
        }
        $this->initModel();
    }

    public function initialize()
    {
        if (method_exists(get_parent_class(__CLASS__), 'initialize')) {
            parent::initialize();
        }
        if ($this->model === null) {
            $this->_initialize();
        }
    }
}
