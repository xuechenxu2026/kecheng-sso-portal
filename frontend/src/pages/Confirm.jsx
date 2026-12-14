/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 确认登录页 / Consent Page
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Alert, Button } from 'antd';
import {
  CheckCircleFilled,
  CloudOutlined,
  DownOutlined,
  UserOutlined,
} from '@ant-design/icons';
import { useNavigate } from 'react-router-dom';
import ConfirmLayout from '../components/ConfirmLayout';
import PageSkeleton from '../components/PageSkeleton';
import { oauthApi } from '../api';
import { getAuthParams, withAuthParams } from '../utils/params';

/**
 * 人工授权确认页：
 * 已登录门户的用户访问业务系统时必须在此主动确认，服务端凭一次性 consent_token 放行。
 */
export default function Confirm() {
  const auth = useMemo(() => getAuthParams(), []);
  const navigate = useNavigate();
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [switching, setSwitching] = useState(false);
  const [error, setError] = useState('');
  const [consent, setConsent] = useState(null);
  const submittingRef = useRef(false);

  // 拉取确认信息（会话 + 应用 + 一次性令牌）
  const prepare = useCallback(async () => {
    if (!auth.app_id || !auth.redirect_uri) return false;
    setLoading(true);
    setError('');
    try {
      const result = await oauthApi.consent({
        app_id: auth.app_id,
        redirect_uri: auth.redirect_uri,
        state: auth.state,
      });
      setConsent(result);
      return true;
    } catch (e) {
      setError(e.message || '确认信息获取失败');
      return false;
    } finally {
      setLoading(false);
    }
  }, [auth]);

  useEffect(() => {
    let alive = true;
    (async () => {
      if (!auth.app_id || !auth.redirect_uri) {
        // 没有授权参数，先看门户是否登录；未登录回登录页，已登录给提示
        try {
          const session = await oauthApi.session();
          if (!session.logged_in) {
            navigate('/login', { replace: true });
            return;
          }
        } catch (e) {
          // 忽略，下面统一提示
        }
        setLoading(false);
        return;
      }
      try {
        const session = await oauthApi.session();
        if (!session.logged_in) {
          navigate(withAuthParams('/login', auth), { replace: true });
          return;
        }
        if (alive) await prepare();
      } catch (e) {
        if (alive) {
          setError(e.message || '初始化失败');
          setLoading(false);
        }
      }
    })();
    return () => { alive = false; };
  }, [auth, navigate, prepare]);

  // 确认登录：用户主动点击后才授权
  const handleConfirm = async () => {
    if (submittingRef.current) return; // 防止连续点击重复授权
    if (!consent || !consent.consent_token) {
      setError('确认信息已失效，请重新确认');
      return;
    }
    submittingRef.current = true;
    setSubmitting(true);
    setError('');
    try {
      const result = await oauthApi.authorize({
        app_id: auth.app_id,
        redirect_uri: auth.redirect_uri,
        state: auth.state,
        consent_token: consent.consent_token,
      });
      if (result && result.redirect_url) {
        window.location.assign(result.redirect_url); // 授权成功，按原流程回业务站
      } else {
        throw new Error('授权未返回跳转地址');
      }
    } catch (e) {
      const msg = e.message || '授权失败';
      // 令牌过期/已用（1311）时自动重新拉取确认信息
      if (e.code === 1311 || e.code === 1310 || e.code === 1312 || e.code === 1313 || e.code === 1314) {
        setConsent(null);
        await prepare();
        setError('确认已失效，已为你刷新，请再次点击确认登录');
      } else {
        setError(msg);
      }
      setSubmitting(false);
      submittingRef.current = false;
    }
  };

  // 切换账号：只清门户会话，回到账号密码登录，不自动用旧账号授权
  const handleSwitch = async () => {
    if (switching) return;
    setSwitching(true);
    setError('');
    try {
      await oauthApi.switchAccount();
    } catch (e) {
      // 即使清理失败也继续跳转登录页，避免卡在确认页
    } finally {
      navigate(withAuthParams('/login', auth), { replace: true });
    }
  };

  const accountName = consent?.user?.username || '';
  const nickname = consent?.user?.nickname || '';
  const appName = consent?.app?.name || '业务系统';

  return (
    <ConfirmLayout
      title="确认登录"
      subtitle="请确认是否使用以下账号访问业务系统"
    >
      {loading ? (
        <PageSkeleton rows={2} />
      ) : (
        <>
        {!auth.app_id || !auth.redirect_uri ? (
          <Alert
            type="info"
            message="请从业务站点发起登录，以完成单点登录授权。"
            showIcon
            style={{ marginBottom: 16 }}
          />
        ) : null}
        {error ? (
          <Alert type="error" message={error} showIcon style={{ marginBottom: 16 }} />
        ) : null}

        {consent ? (
          <>
            {/* 当前登录账号 */}
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 12,
                padding: '16px 18px',
                background: '#f5f8ff',
                borderRadius: 12,
                border: '1px solid #e8f0fc',
              }}
            >
              <div
                style={{
                  width: 44,
                  height: 44,
                  flex: '0 0 44px',
                  borderRadius: '50%',
                  background: '#e4efff',
                  color: '#1677ff',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontSize: 20,
                }}
              >
                <UserOutlined />
              </div>
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ color: '#8a94a6', fontSize: 12 }}>当前登录账号</div>
                <div style={{ color: '#1f2937', fontSize: 16, fontWeight: 600, marginTop: 2 }}>
                  {accountName}
                  {nickname && nickname !== accountName ? (
                    <span style={{ color: '#8a94a6', fontSize: 13, fontWeight: 400, marginLeft: 8 }}>
                      {nickname}
                    </span>
                  ) : null}
                </div>
              </div>
              <span
                style={{
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: 4,
                  padding: '4px 9px',
                  borderRadius: 999,
                  background: '#eaf8ee',
                  color: '#1a9d4b',
                  fontSize: 12,
                  fontWeight: 500,
                  whiteSpace: 'nowrap',
                }}
              >
                <CheckCircleFilled /> 已登录
              </span>
            </div>

            {/* 指向箭头 */}
            <div style={{ textAlign: 'center', color: '#1677ff', fontSize: 20, margin: '6px 0' }}>
              <DownOutlined />
            </div>

            {/* 请求访问的业务系统 */}
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 12,
                padding: '16px 18px',
                background: '#f7f9fc',
                borderRadius: 12,
                border: '1px solid #eef2f8',
              }}
            >
              <div
                style={{
                  width: 44,
                  height: 44,
                  flex: '0 0 44px',
                  borderRadius: 11,
                  background: '#1677ff',
                  color: '#fff',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontSize: 20,
                }}
              >
                <CloudOutlined />
              </div>
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ color: '#1f2937', fontSize: 15, fontWeight: 600 }}>{appName}</div>
                <div style={{ color: '#8a94a6', fontSize: 12, marginTop: 2 }}>正在请求单点登录授权</div>
              </div>
            </div>

            {/* 操作按钮 */}
            <Button
              type="primary"
              size="large"
              block
              loading={submitting}
              disabled={switching}
              onClick={handleConfirm}
              style={{ height: 46, borderRadius: 10, fontSize: 16, fontWeight: 600, marginTop: 22 }}
              data-testid="confirm-login-btn"
            >
              确认登录
            </Button>
            <Button
              size="large"
              block
              loading={switching}
              disabled={submitting}
              onClick={handleSwitch}
              style={{ height: 46, borderRadius: 10, fontSize: 16, marginTop: 12 }}
              data-testid="switch-account-btn"
            >
              切换账号
            </Button>
            <div style={{ textAlign: 'center', color: '#8a94a6', fontSize: 12, marginTop: 16 }}>
              如果这不是你的账号，请先切换账号或退出登录
            </div>
          </>
        ) : null}
        </>
      )}
    </ConfirmLayout>
  );
}
