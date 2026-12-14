/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 应用启动入口 / Application Bootstrap
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import ReactDOM from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import { App as AntdApp, ConfigProvider } from 'antd';
import zhCN from 'antd/locale/zh_CN';
import 'antd/dist/reset.css';
import './styles/global.css';
import App from './App';
import { antdTheme } from './theme';

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <ConfigProvider locale={zhCN} theme={antdTheme}>
      <AntdApp>
        <BrowserRouter>
          <App />
        </BrowserRouter>
      </AntdApp>
    </ConfigProvider>
  </React.StrictMode>
);

// React 首帧渲染完成后淡出并移除首屏骨架屏，避免白屏与闪烁
const bootSkeleton = document.getElementById('boot-skeleton');
if (bootSkeleton) {
  bootSkeleton.style.transition = 'opacity 0.25s ease';
  bootSkeleton.style.opacity = '0';
  window.setTimeout(() => bootSkeleton.remove(), 260);
}
