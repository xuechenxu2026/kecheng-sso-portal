<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 后台用户管理 / Admin User Management
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\admin\controller;

use app\common\model\SsoUser as SsoUserModel;
use sso\Crypto;
use sso\Service;

/**
 * 门户用户管理（查看、启停、改邮箱、重置密码）
 */
class Ssouser extends SsoBase
{
    protected function initModel()
    {
        $this->model = new SsoUserModel();
    }

    public function index()
    {
        $keyword = trim((string)$this->request->get('keyword', ''));
        $query = $this->model;
        if ($keyword !== '') {
            $query = $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', '%' . $keyword . '%')
                    ->whereOr('nickname', 'like', '%' . $keyword . '%')
                    ->whereOr('email', 'like', '%' . $keyword . '%');
            });
        }
        $list = $query->order('id', 'desc')->paginate([
            'list_rows' => 20,
            'query'     => $this->request->param(),
        ]);
        $this->view->assign('list', $list);
        $this->view->assign('keyword', $keyword);
        return $this->view->fetch();
    }

    public function state($ids = null)
    {
        $row = $this->model->where('id', (int)$ids)->find();
        if (!$row) {
            $this->error('用户不存在');
        }
        $row->status = $row['status'] == 1 ? 0 : 1;
        $row->updatetime = time();
        $row->save();
        $this->success('状态已更新');
    }

    /** 修改邮箱（应用层唯一校验） */
    public function email($ids = null)
    {
        $row = $this->model->where('id', (int)$ids)->find();
        if (!$row) {
            $this->error('用户不存在');
        }
        if ($this->request->isPost()) {
            $email = trim((string)$this->request->post('email', ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('请输入有效的邮箱地址');
            }
            try {
                Service::checkEmailUnique($email, (int)$row['id']);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $row->email = $email;
            $row->updatetime = time();
            $row->save();
            $this->success('邮箱已更新', url('index'));
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /** 重置密码（只存哈希，不显示原文） */
    public function password($ids = null)
    {
        $row = $this->model->where('id', (int)$ids)->find();
        if (!$row) {
            $this->error('用户不存在');
        }
        if ($this->request->isPost()) {
            $password = (string)$this->request->post('password', '');
            $confirm = (string)$this->request->post('confirm', '');
            if ($password !== $confirm) {
                $this->error('两次输入的密码不一致');
            }
            try {
                Service::checkPassword($password, $row['username']);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $row->password = Crypto::passwordHash($password);
            $row->updatetime = time();
            $row->save();
            // 强制该用户所有终端重新登录
            Service::logoutUser((int)$row['id']);
            $this->success('密码已重置，该用户所有登录态已失效', url('index'));
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }
}
