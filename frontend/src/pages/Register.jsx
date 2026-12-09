/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 注册页 / Register Page
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React, { useEffect, useMemo, useState } from 'react';
import { Alert, Button, Form, Input, Modal, message } from 'antd';
import { LockOutlined, MailOutlined, SafetyCertificateOutlined, UserOutlined } from '@ant-design/icons';
import { Link, useNavigate } from 'react-router-dom';
import RegisterLayout from '../components/RegisterLayout';
import { oauthApi } from '../api';
import { getAuthParams, withAuthParams } from '../utils/params';

/**
 * 注册：主表单只收集账号信息；点击注册后弹窗填写邮箱并完成邮箱验证。
 */
export default function Register() {
  const auth = useMemo(() => getAuthParams(), []);
  const [error, setError] = useState('');
  const [sendingCode, setSendingCode] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [modalError, setModalError] = useState('');
  const [sentTo, setSentTo] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [countdown, setCountdown] = useState(0);
  const [pending, setPending] = useState(null);
  const [form] = Form.useForm();
  const [modalForm] = Form.useForm();
  const navigate = useNavigate();

  useEffect(() => {
    if (countdown <= 0) return undefined;
    const timer = setInterval(() => setCountdown((v) => Math.max(0, v - 1)), 1000);
    return () => clearInterval(timer);
  }, [countdown]);

  const issueCode = async (email) => {
    setSendingCode(true);
    setModalError('');
    try {
      await oauthApi.sendCode({ email, scene: 'register' });
      setSentTo(email);
      setCountdown(60);
      message.success('验证码已发送，请查收邮件');
      return true;
    } catch (e) {
      setModalError(e.message || '验证码发送失败');
      return false;
    } finally {
      setSendingCode(false);
    }
  };

  // 点击注册：主表单校验通过后打开验证弹窗，邮箱在弹窗内填写
  const onFinish = async (values) => {
    setError('');
    setPending(values);
    setModalError('');
    setSentTo('');
    setCountdown(0);
    modalForm.resetFields();
    setModalOpen(true);
  };

  // 弹窗内发送验证码：先校验邮箱格式
  const sendModalCode = async () => {
    try {
      const values = await modalForm.validateFields(['email']);
      const email = String(values.email || '').trim();
      await issueCode(email);
    } catch (e) {
      // 邮箱格式错误由表单项展示
    }
  };

  // 弹窗确认注册：携带暂存账号信息 + 邮箱 + 验证码调用注册接口
  const confirmRegister = async (values) => {
    if (!pending) return;
    const email = String(values.email || '').trim();
    const code = String(values.code || '').trim();
    if (!email) {
      modalForm.setFields([{ name: 'email', errors: ['请输入邮箱'] }]);
      return;
    }
    if (!code) {
      modalForm.setFields([{ name: 'code', errors: ['请输入验证码'] }]);
      return;
    }
    setSubmitting(true);
    setModalError('');
    try {
      await oauthApi.register({
        username: pending.username,
        password: pending.password,
        nickname: pending.nickname,
        email,
        code,
      });
      setModalOpen(false);
      message.success('注册成功，请登录');
      navigate(withAuthParams('/login', auth));
    } catch (e) {
      // 验证失败留在弹窗内，可重试或重发
      setModalError(e.message || '注册失败');
    } finally {
      setSubmitting(false);
    }
  };

  const closeModal = () => {
    setModalOpen(false);
    setModalError('');
    setSentTo('');
    setCountdown(0);
  };

  return (
    <RegisterLayout
      showBrandLogo={false}
      showFormLogo
      offsetForm={32}
      title="注册账号"
      subtitle="创建统一登录账号"
      extra={<span>已有账号？<Link to={withAuthParams('/login', auth)}>返回登录</Link></span>}
    >
      {error ? <Alert type="error" message={error} showIcon closable style={{ marginBottom: 16 }} /> : null}
      <Form form={form} layout="vertical" onFinish={onFinish} requiredMark={false} validateTrigger="onBlur">
        <Form.Item
          name="username"
          label="账号"
          validateTrigger="onBlur"
          rules={[
            { required: true, message: '请输入账号' },
            { pattern: /^[a-zA-Z0-9_]{3,32}$/, message: '3-32 位字母、数字或下划线' },
          ]}
        >
          <Input prefix={<UserOutlined />} size="large" placeholder="3-32 位字母、数字或下划线" autoComplete="username" />
        </Form.Item>
        <Form.Item name="nickname" label="昵称">
          <Input size="large" placeholder="选填" />
        </Form.Item>
        <Form.Item
          name="password"
          label="密码"
          validateTrigger="onBlur"
          rules={[
            { required: true, message: '请输入密码' },
            { min: 8, max: 32, message: '密码需为 8-32 位' },
            { pattern: /[A-Z]/, message: '密码需包含大写字母' },
            { pattern: /[a-z]/, message: '密码需包含小写字母' },
            ({ getFieldValue }) => ({
              validator(_, value) {
                const username = getFieldValue('username');
                if (!value || !username || value !== username) return Promise.resolve();
                return Promise.reject(new Error('密码不能与账号名相同'));
              },
            }),
          ]}
        >
          <Input.Password prefix={<LockOutlined />} size="large" placeholder="8-32 位，含大小写字母" autoComplete="new-password" />
        </Form.Item>
        <Form.Item
          name="confirm"
          label="确认密码"
          dependencies={['password']}
          validateTrigger="onBlur"
          rules={[
            { required: true, message: '请再次输入密码' },
            ({ getFieldValue }) => ({
              validator(_, value) {
                if (!value || getFieldValue('password') === value) return Promise.resolve();
                return Promise.reject(new Error('两次密码不一致'));
              },
            }),
          ]}
        >
          <Input.Password prefix={<LockOutlined />} size="large" placeholder="再次输入密码" autoComplete="new-password" />
        </Form.Item>
        <Button type="primary" htmlType="submit" size="large" block>注册</Button>
      </Form>

      <Modal
        title="邮箱验证"
        open={modalOpen}
        onCancel={closeModal}
        footer={[
          <Button key="cancel" onClick={closeModal} disabled={submitting}>取消</Button>,
          <Button key="ok" type="primary" loading={submitting} onClick={() => modalForm.submit()}>确认注册</Button>,
        ]}
        maskClosable={false}
        destroyOnClose
        width={420}
      >
        <div style={{ padding: '8px 0 4px' }}>
          <Alert
            type="info"
            showIcon
            message={sentTo ? `验证码已发送至 ${sentTo}` : '请填写邮箱并获取验证码'}
            description="验证码 10 分钟内有效，且仅能使用一次。"
            style={{ marginBottom: 18 }}
          />
          {modalError ? (
            <Alert type="error" message={modalError} showIcon closable style={{ marginBottom: 16 }} />
          ) : null}
          <Form form={modalForm} layout="vertical" onFinish={confirmRegister} requiredMark={false}>
            <Form.Item
              name="email"
              label="邮箱"
              rules={[
                { required: true, message: '请输入邮箱' },
                { type: 'email', message: '请输入有效的邮箱地址' },
              ]}
            >
              <Input
                id="modal-email"
                data-testid="modal-email"
                prefix={<MailOutlined />}
                size="large"
                placeholder="用于验证与找回密码"
                autoComplete="email"
              />
            </Form.Item>
            <div style={{ textAlign: 'right', marginTop: -14, marginBottom: 16 }}>
              <Button
                type="link"
                size="small"
                loading={sendingCode}
                disabled={countdown > 0}
                onClick={sendModalCode}
                data-testid="send-code-btn"
              >
                {countdown > 0 ? `${countdown}s 后重发` : (sentTo ? '重新发送验证码' : '获取验证码')}
              </Button>
            </div>
            <Form.Item
              name="code"
              label="邮箱验证码"
              rules={[{ required: true, message: '请输入验证码' }]}
            >
              <Input
                id="modal-code"
                data-testid="modal-code"
                prefix={<SafetyCertificateOutlined />}
                size="large"
                placeholder="6 位数字验证码"
                maxLength={6}
                inputMode="numeric"
              />
            </Form.Item>
          </Form>
        </div>
      </Modal>
    </RegisterLayout>
  );
}
