/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 找回密码页 / Forgot Password Page
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React, { useEffect, useMemo, useState } from 'react';
import { Alert, Button, Form, Input, Spin, Steps, message } from 'antd';
import {
  CheckCircleFilled,
  LockOutlined,
  SafetyCertificateOutlined,
  UserOutlined,
} from '@ant-design/icons';
import { Link } from 'react-router-dom';
import RegisterLayout from '../components/RegisterLayout';
import { oauthApi } from '../api';
import { getAuthParams, withAuthParams } from '../utils/params';

/**
 * 找回密码：账号或邮箱二选一，邮箱验证码两步式流程
 * 1) 输入账号或邮箱，系统向该账号绑定的邮箱发送验证码
 * 2) 输入验证码 + 新密码，重置后回登录页
 */
export default function Forgot() {
  const auth = useMemo(() => getAuthParams(), []);
  const [step, setStep] = useState('email');
  const [email, setEmail] = useState('');
  const [sending, setSending] = useState(false);
  const [resetting, setResetting] = useState(false);
  const [error, setError] = useState('');
  const [countdown, setCountdown] = useState(0);
  const [form] = Form.useForm();
  const [resetForm] = Form.useForm();

  useEffect(() => {
    if (countdown <= 0) return undefined;
    const timer = setInterval(() => setCountdown((v) => Math.max(0, v - 1)), 1000);
    return () => clearInterval(timer);
  }, [countdown]);

  const sendCode = async (values) => {
    setSending(true);
    setError('');
    try {
      const result = await oauthApi.forgot({ account: values.account.trim() });
      const target = (result && result.email) || values.account.trim();
      setEmail(target);
      setStep('reset');
      setCountdown(60);
      message.success('验证码已发送，请查收邮件');
    } catch (e) {
      setError(e.message || '验证码发送失败');
    } finally {
      setSending(false);
    }
  };

  const doReset = async (values) => {
    if (values.password !== values.confirm) {
      setError('两次输入的新密码不一致');
      return;
    }
    setResetting(true);
    setError('');
    try {
      await oauthApi.resetPassword({
        email,
        code: values.code.trim(),
        password: values.password,
      });
      setStep('done');
    } catch (e) {
      setError(e.message || '重置失败');
    } finally {
      setResetting(false);
    }
  };

  const loginLink = withAuthParams('/login', auth);

  if (step === 'done') {
    return (
      <RegisterLayout
        showBrandLogo={false}
        showFormLogo
        offsetForm={-50}
        title="密码已重置"
        subtitle="请使用新密码重新登录"
        extra={<Link to={loginLink}>返回登录</Link>}
      >
        <div style={{ textAlign: 'center', padding: '12px 0 8px' }}>
          <CheckCircleFilled style={{ color: '#52c41a', fontSize: 48 }} />
          <p style={{ color: '#4b5563', fontSize: 14, lineHeight: 1.8, margin: '16px 0 0' }}>
            你的密码已成功重置，所有设备的登录状态已失效。
            <br />
            请使用新密码重新登录。
          </p>
          <Link to={loginLink}>
            <Button type="primary" size="large" block style={{ height: 46, borderRadius: 10, marginTop: 24 }}>
              返回登录
            </Button>
          </Link>
        </div>
      </RegisterLayout>
    );
  }

  return (
    <RegisterLayout
      showBrandLogo={false}
      showFormLogo
      offsetForm={-50}
      title="找回密码"
      subtitle="通过账号或邮箱验证身份后重置登录密码"
      extra={<Link to={loginLink}>返回登录</Link>}
    >
      <Steps
        size="small"
        current={step === 'email' ? 0 : 1}
        items={[{ title: '验证身份' }, { title: '重置密码' }]}
        style={{ marginBottom: 24 }}
      />

      {error ? (
        <Alert type="error" message={error} showIcon closable style={{ marginBottom: 16 }} />
      ) : null}

      {step === 'email' ? (
        <Form form={form} layout="vertical" onFinish={sendCode} requiredMark={false}>
          <Form.Item
            name="account"
            label="账号或邮箱"
            rules={[{ required: true, message: '请输入账号或邮箱' }]}
          >
            <Input
              prefix={<UserOutlined />}
              size="large"
              placeholder="请输入账号或邮箱"
              autoComplete="username"
              data-testid="forgot-account"
            />
          </Form.Item>
          <Alert
            type="info"
            showIcon
            message="系统将向该账号绑定的邮箱发送验证码；账号未绑定邮箱时请联系管理员。"
            style={{ marginBottom: 16 }}
          />
          <Button
            type="primary"
            htmlType="submit"
            size="large"
            block
            loading={sending}
            data-testid="send-code-btn"
          >
            获取验证码
          </Button>
        </Form>
      ) : (
        <Spin spinning={resetting}>
          <Alert
            type="success"
            showIcon
            message={`验证码已发送至 ${email}`}
            description="验证码 10 分钟内有效，且仅能使用一次。"
            style={{ marginBottom: 18 }}
          />
          <Form form={resetForm} layout="vertical" onFinish={doReset} requiredMark={false}>
            <Form.Item
              name="code"
              label="邮箱验证码"
              rules={[{ required: true, message: '请输入验证码' }]}
            >
              <Input
                prefix={<SafetyCertificateOutlined />}
                size="large"
                placeholder="6 位数字验证码"
                maxLength={6}
                inputMode="numeric"
                data-testid="reset-code"
              />
            </Form.Item>
            <Form.Item
              name="password"
              label="新密码"
              rules={[{ required: true, min: 8, message: '密码至少 8 位' }]}
            >
              <Input.Password
                prefix={<LockOutlined />}
                size="large"
                placeholder="至少 8 位"
                autoComplete="new-password"
                data-testid="reset-password"
              />
            </Form.Item>
            <Form.Item
              name="confirm"
              label="确认新密码"
              dependencies={['password']}
              rules={[
                { required: true, message: '请再次输入新密码' },
                ({ getFieldValue }) => ({
                  validator(_, value) {
                    if (!value || getFieldValue('password') === value) return Promise.resolve();
                    return Promise.reject(new Error('两次输入的密码不一致'));
                  },
                }),
              ]}
            >
              <Input.Password
                prefix={<LockOutlined />}
                size="large"
                placeholder="再次输入新密码"
                autoComplete="new-password"
                data-testid="reset-confirm"
              />
            </Form.Item>
            <Button
              type="primary"
              htmlType="submit"
              size="large"
              block
              loading={resetting}
              data-testid="reset-submit-btn"
            >
              确认重置
            </Button>
          </Form>
          <div style={{ textAlign: 'center', marginTop: 14, fontSize: 13 }}>
            <Button
              type="link"
              disabled={countdown > 0 || sending}
              loading={sending}
              onClick={() => sendCode({ account: email })}
              data-testid="resend-btn"
            >
              {countdown > 0 ? `${countdown} 秒后可重新发送` : '重新发送验证码'}
            </Button>
            <span style={{ color: '#dbe3ef', margin: '0 8px' }}>·</span>
            <Button type="link" onClick={() => { setStep('email'); setError(''); setCountdown(0); }}>
              更换账号或邮箱
            </Button>
          </div>
        </Spin>
      )}
    </RegisterLayout>
  );
}
