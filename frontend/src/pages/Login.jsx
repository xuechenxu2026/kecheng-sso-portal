/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 登录页 / Login Page
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React, { useEffect, useMemo, useState } from 'react';
import { Alert, Button, Checkbox, Form, Input, message } from 'antd';
import { LockOutlined, UserOutlined } from '@ant-design/icons';
import { Link, useNavigate } from 'react-router-dom';
import RegisterLayout from '../components/RegisterLayout';
import PageSkeleton from '../components/PageSkeleton';
import { oauthApi } from '../api';
import { getAuthParams, withAuthParams } from '../utils/params';

export default function Login() {
  const auth = useMemo(() => getAuthParams(), []);
  const [form] = Form.useForm();
  const [appName, setAppName] = useState('');
  const [checking, setChecking] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();

  useEffect(() => {
    let alive = true;
    const prepare = async () => {
      if (!auth.app_id || !auth.redirect_uri) {
        setChecking(false);
        return;
      }
      try {
        const info = await oauthApi.app(auth.app_id);
        if (alive) setAppName(info.name || '');
        const session = await oauthApi.session();
        if (session.logged_in) {
          // 已登录也必须经过人工确认页，不允许静默授权
          navigate(withAuthParams('/confirm', auth), { replace: true });
          return;
        }
      } catch (e) {
        if (alive) setError(e.message || '初始化失败');
      } finally {
        if (alive) setChecking(false);
      }
    };
    prepare();
    return () => { alive = false; };
  }, [auth]);

  const onFinish = async (values) => {
    setSubmitting(true);
    setError('');
    try {
      const result = await oauthApi.login({
        username: values.username,
        password: values.password,
        remember: values.remember ? 1 : 0,
        app_id: auth.app_id,
        redirect_uri: auth.redirect_uri,
        state: auth.state,
      });
      if (result.redirect_url) {
        window.location.assign(result.redirect_url);
      } else {
        message.success('登录成功');
        navigate('/profile');
      }
    } catch (e) {
      setError(e.message || '登录失败');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <RegisterLayout
      showBrandLogo={false}
      showFormLogo
      title="账号登录"
      subtitle={appName ? `登录以继续访问 ${appName}` : '一次登录，访问所有接入站点'}
      extra={
        <span>
          还没有账号？<Link to={withAuthParams('/register', auth)}>立即注册</Link>
          <span style={{ margin: '0 12px' }}>·</span>
          <Link to={withAuthParams('/forgot', auth)}>忘记密码</Link>
        </span>
      }
    >
      <div style={{ position: 'relative' }}>
        {/* 表单始终渲染，骨架以遮罩覆盖，避免测试/密码管理器因节点缺失而失效 */}
        <div style={checking ? { visibility: 'hidden' } : undefined}>
        {error ? <Alert type="error" message={error} showIcon style={{ marginBottom: 16 }} /> : null}
        {!auth.app_id ? (
          <Alert type="info" message="独立登录模式：请从业务站点发起登录以完成单点登录授权。" showIcon style={{ marginBottom: 16 }} />
        ) : null}
        <Form form={form} layout="vertical" onFinish={onFinish} requiredMark={false}>
          <Form.Item name="username" label="账号" rules={[{ required: true, message: '请输入账号' }]}>
            <Input prefix={<UserOutlined />} size="large" placeholder="账号" autoComplete="username" />
          </Form.Item>
          <Form.Item name="password" label="密码" rules={[{ required: true, message: '请输入密码' }]}>
            <Input.Password prefix={<LockOutlined />} size="large" placeholder="密码" autoComplete="current-password" />
          </Form.Item>
          <Form.Item name="remember" valuePropName="checked">
            <Checkbox>记住我</Checkbox>
          </Form.Item>
          <Button type="primary" htmlType="submit" size="large" block loading={submitting}>
            登录
          </Button>
        </Form>
        </div>
        {checking ? (
          <div style={{ position: 'absolute', inset: 0, zIndex: 2 }}>
            <PageSkeleton rows={2} />
          </div>
        ) : null}
      </div>
    </RegisterLayout>
  );
}
