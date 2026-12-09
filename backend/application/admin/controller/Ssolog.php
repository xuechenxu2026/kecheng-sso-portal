<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 后台登录日志 / Admin Login Logs
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\admin\controller;

use app\common\model\SsoLog as SsoLogModel;

/**
 * 登录日志（只读）
 */
class Ssolog extends SsoBase
{
    protected function initModel()
    {
        $this->model = new SsoLogModel();
    }

    public function index()
    {
        $keyword = trim((string)$this->request->get('keyword', ''));
        $appId = trim((string)$this->request->get('app_id', ''));
        $result = $this->request->get('result', '');
        $query = $this->model;
        if ($keyword !== '') {
            $query = $query->where('username', 'like', '%' . $keyword . '%');
        }
        if ($appId !== '') {
            $query = $query->where('app_id', $appId);
        }
        if ($result === '1' || $result === '0') {
            $query = $query->where('result', (int)$result);
        }
        $list = $query->order('id', 'desc')->paginate([
            'list_rows' => 20,
            'query'     => $this->request->param(),
        ]);
        $this->view->assign('list', $list);
        $this->view->assign('keyword', $keyword);
        $this->view->assign('app_id', $appId);
        $this->view->assign('result', $result);
        return $this->view->fetch();
    }
}
