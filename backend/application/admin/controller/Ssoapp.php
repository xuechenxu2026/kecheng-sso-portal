<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 后台应用管理 / Admin App Management
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\admin\controller;

use app\common\model\SsoApp as SsoAppModel;
use sso\Crypto;
use think\Db;

/**
 * 接入站点管理（FastAdmin 原生后台）
 */
class Ssoapp extends SsoBase
{
    protected function initModel()
    {
        $this->model = new SsoAppModel();
    }

    public function index()
    {
        $keyword = trim((string)$this->request->get('keyword', ''));
        $query = $this->model->where('status', '>=', 0);
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')->whereOr('app_id', 'like', '%' . $keyword . '%');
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

    public function add()
    {
        if ($this->request->isPost()) {
            $p = $this->request->post();
            $appId = trim((string)(isset($p['app_id']) ? $p['app_id'] : ''));
            if (!preg_match('/^[a-zA-Z0-9_-]{4,32}$/', $appId)) {
                $this->error('应用标识需为 4-32 位字母、数字、下划线或短横线');
            }
            if ($this->model->where('app_id', $appId)->find()) {
                $this->error('该应用标识已存在');
            }
            $secret = trim((string)(isset($p['app_secret']) ? $p['app_secret'] : ''));
            if ($secret === '') {
                $secret = Crypto::random(24);
            }
            $now = time();
            $this->model->save([
                'app_id'        => $appId,
                'app_secret'    => $secret,
                'name'          => trim((string)(isset($p['name']) ? $p['name'] : '')),
                'callback_urls' => $this->parseUrls(isset($p['callback_urls']) ? $p['callback_urls'] : ''),
                'logout_url'    => trim((string)(isset($p['logout_url']) ? $p['logout_url'] : '')),
                'status'        => 1,
                'createtime'    => $now,
                'updatetime'    => $now,
            ]);
            $this->success('添加成功', url('index'));
        }
        return $this->view->fetch();
    }

    public function edit($ids = null)
    {
        $row = $this->model->where('id', (int)$ids)->find();
        if (!$row) {
            $this->error('记录不存在');
        }
        if ($this->request->isPost()) {
            $p = $this->request->post();
            $data = [
                'name'          => trim((string)(isset($p['name']) ? $p['name'] : '')),
                'callback_urls' => $this->parseUrls(isset($p['callback_urls']) ? $p['callback_urls'] : ''),
                'logout_url'    => trim((string)(isset($p['logout_url']) ? $p['logout_url'] : '')),
                'status'        => !empty($p['status']) ? 1 : 0,
                'updatetime'    => time(),
            ];
            if (!empty($p['rotate_secret'])) {
                $data['app_secret'] = Crypto::random(24);
            }
            $row->save($data);
            $this->success('保存成功', url('index'));
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    public function del($ids = null)
    {
        $ids = array_filter(explode(',', (string)$ids));
        if ($ids) {
            $this->model->where('id', 'in', $ids)->update([
                'status'     => 0,
                'deletetime' => time(),
            ]);
        }
        $this->success('已停用');
    }

    protected function parseUrls($value)
    {
        if (is_array($value)) {
            $urls = $value;
        } else {
            $urls = preg_split('/\r\n|\r|\n/', (string)$value);
        }
        $urls = array_values(array_filter(array_map('trim', $urls)));
        return json_encode($urls, JSON_UNESCAPED_UNICODE);
    }
}
