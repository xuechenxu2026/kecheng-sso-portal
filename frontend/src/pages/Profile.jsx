/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 个人中心页 / Profile Page
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React, { useEffect, useState } from 'react';
import { Avatar, Button, Card, Descriptions, Divider, Form, Input, Space, message } from 'antd';
import { createStyles } from 'antd-style';
import { useNavigate } from 'react-router-dom';
import BrandLockup from '../components/BrandLockup';
import PageSkeleton from '../components/PageSkeleton';
import { oauthApi, userApi } from '../api';

const useStyles = createStyles(({ css }) => ({
  page: css`
    min-height: 100vh;
    min-height: 100dvh;
    padding: 32px 16px 48px;
    background: #f2f7ff;
    overflow-x: hidden;
  `,
  container: css`
    width: 100%;
    max-width: 760px;
    margin: 0 auto;
  `,
  card: css`
    border-radius: 16px;
    box-shadow: 0 18px 50px rgba(22, 75, 138, 0.1), 0 2px 8px rgba(31, 41, 55, 0.04);
  `,
}));

export default function Profile() {
  const { styles } = useStyles();
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [profileForm] = Form.useForm();
  const [passwordForm] = Form.useForm();
  const navigate = useNavigate();

  useEffect(() => {
    let alive = true;
    (async () => {
      try {
        const session = await oauthApi.session();
        if (!session.logged_in) {
          navigate('/login', { replace: true });
          return;
        }
        const info = await userApi.profile();
        if (alive) {
          setUser(info);
          profileForm.setFieldsValue({ nickname: info.nickname, avatar: info.avatar, email: info.email });
        }
      } catch (e) {
        message.error(e.message || '加载失败');
      } finally {
        if (alive) setLoading(false);
      }
    })();
    return () => { alive = false; };
  }, [navigate, profileForm]);

  const saveProfile = async (values) => {
    setSaving(true);
    try {
      const info = await userApi.updateProfile(values);
      setUser(info);
      message.success('资料已更新');
    } catch (e) {
      message.error(e.message || '保存失败');
    } finally {
      setSaving(false);
    }
  };

  const changePassword = async (values) => {
    try {
      await userApi.changePassword(values);
      passwordForm.resetFields();
      message.success('密码已修改');
    } catch (e) {
      message.error(e.message || '修改失败');
    }
  };

  const logout = async () => {
    try {
      await oauthApi.logout();
    } finally {
      navigate('/login', { replace: true });
      window.location.reload();
    }
  };

  return (
    <div className={styles.page}>
      <div className={styles.container}>
        <BrandLockup />
          <Card className={styles.card} title="个人中心" extra={<Button danger onClick={logout}>退出登录</Button>}>
            {loading ? (
              <PageSkeleton rows={4} />
            ) : (
              <>
            {user ? (
              <Descriptions column={{ xs: 1, sm: 2 }} bordered size="small">
                <Descriptions.Item label="头像"><Avatar src={user.avatar || undefined}>{user.username.slice(0, 1).toUpperCase()}</Avatar></Descriptions.Item>
                <Descriptions.Item label="账号">{user.username}</Descriptions.Item>
                <Descriptions.Item label="昵称">{user.nickname || '-'}</Descriptions.Item>
                <Descriptions.Item label="绑定邮箱">{user.email || '未绑定'}</Descriptions.Item>
                <Descriptions.Item label="用户 ID" span={2}>{user.id}</Descriptions.Item>
              </Descriptions>
            ) : null}

            <Divider orientation="left">修改资料</Divider>
            <Form form={profileForm} layout="vertical" onFinish={saveProfile}>
              <Form.Item name="nickname" label="昵称"><Input placeholder="昵称" /></Form.Item>
              <Form.Item
                name="email"
                label="绑定邮箱"
                rules={[{ type: 'email', message: '请输入有效的邮箱地址' }]}
              >
                <Input placeholder="用于找回密码" />
              </Form.Item>
              <Form.Item name="avatar" label="头像地址"><Input placeholder="https://..." /></Form.Item>
              <Button type="primary" htmlType="submit" loading={saving}>保存</Button>
            </Form>

            <Divider orientation="left">修改密码</Divider>
            <Form form={passwordForm} layout="vertical" onFinish={changePassword}>
              <Form.Item name="old_password" label="原密码" rules={[{ required: true, message: '请输入原密码' }]}>
                <Input.Password />
              </Form.Item>
              <Space direction="vertical" style={{ width: '100%' }}>
                <Form.Item name="new_password" label="新密码" rules={[{ required: true, min: 8, message: '至少 8 位' }]}>
                  <Input.Password />
                </Form.Item>
                <Button htmlType="submit">修改密码</Button>
              </Space>
            </Form>
              </>
            )}
          </Card>
      </div>
    </div>
  );
}
