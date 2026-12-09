/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 退出登录页 / Logout Page
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React, { useEffect, useState } from 'react';
import { Result, Spin } from 'antd';
import BrandLockup from '../components/BrandLockup';
import { oauthApi } from '../api';

export default function Logout() {
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const back = params.get('redirect_uri') || '/login';
    let cancelled = false;
    oauthApi.logout()
      .catch(() => { if (!cancelled) setFailed(true); })
      .finally(() => {
        if (cancelled) return;
        window.location.assign(back);
      });
    return () => { cancelled = true; };
  }, []);

  return (
    <div style={{ minHeight: '100dvh', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', padding: 16, background: '#F2F7FF' }}>
      <BrandLockup />
      {failed ? <Result status="warning" title="登出时出现问题" subTitle="仍将返回原页面" /> : <Spin size="large" tip="正在退出登录..." />}
    </div>
  );
}
