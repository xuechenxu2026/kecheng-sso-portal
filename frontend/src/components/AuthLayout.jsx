/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 登录页布局 / Login Page Layout
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import { Typography } from 'antd';
import { createStyles } from 'antd-style';
import BrandLockup from './BrandLockup';

const useStyles = createStyles(({ css }) => ({
  page: css`
    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    overflow-x: hidden;
    padding: 40px clamp(24px, 7vw, 104px);
    background-color: #f2f7ff;
    background-image: url('/login-bg-desktop.png');
    background-repeat: no-repeat;
    background-position: center;
    background-size: cover;

    @media (max-width: 768px) {
      justify-content: center;
      align-items: flex-start;
      padding: max(20px, 4vh) 16px calc(24px + env(safe-area-inset-bottom));
      background-image: url('/login-bg-mobile.png');
      background-position: center top;
    }

    @media (max-width: 768px) and (max-height: 640px) {
      padding-top: 12px;
    }
  `,
  container: css`
    width: 400px;
    max-width: 100%;

    @media (max-width: 768px) {
      width: 100%;
    }
  `,
  card: css`
    background: #ffffff;
    border-radius: 16px;
    padding: 30px 32px 26px;
    box-shadow: 0 18px 50px rgba(22, 75, 138, 0.12), 0 2px 8px rgba(31, 41, 55, 0.04);

    @media (max-width: 768px) {
      padding: 24px 20px 22px;
      border-radius: 16px;
    }

    & .ant-input-affix-wrapper,
    & .ant-input {
      border-radius: 10px;
      font-size: 14px;
    }

    & .ant-input-affix-wrapper {
      height: 48px;
      padding: 0 14px;
      border-color: #dce6f2;
      background: #fbfcff;
    }

    & .ant-input-affix-wrapper:hover {
      border-color: #1677ff;
    }

    & .ant-input-affix-wrapper-focused {
      border-color: #1677ff;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(22, 119, 255, 0.12);
    }

    & .ant-input-prefix {
      color: #8a94a6;
      margin-right: 10px;
    }

    & .ant-input::placeholder {
      color: #a7b0c0;
    }

    & .ant-form-item {
      margin-bottom: 18px;
    }

    & .ant-form-item-label > label {
      color: #1f2937;
      font-weight: 500;
    }

    & .ant-checkbox-wrapper {
      color: #4b5563;
    }

    & .ant-btn-primary {
      height: 48px;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
    }

    & .ant-alert {
      border-radius: 10px;
    }

    @media (max-width: 768px) {
      & .ant-input-affix-wrapper,
      & .ant-btn-primary {
        height: 46px;
      }
    }
  `,
  title: css`
    color: #1f2937;
    font-size: 24px;
    font-weight: 600;
    line-height: 1.3;
    margin: 0 0 6px;
  `,
  subtitle: css`
    color: #8a94a6;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 24px;
  `,
  footer: css`
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid #eef2f8;
    text-align: center;
    color: #8a94a6;
    font-size: 13px;

    & a {
      color: #1677ff;
      font-weight: 500;
    }

    & a:hover {
      text-decoration: underline;
    }
  `,
}));

export default function AuthLayout({ title, subtitle, children, extra }) {
  const { styles } = useStyles();

  return (
    <div className={styles.page} data-testid="auth-page">
      <div className={styles.container}>
        <BrandLockup />
        <div className={styles.card} data-testid="auth-card">
          <Typography.Title level={2} className={styles.title}>
            {title}
          </Typography.Title>
          {subtitle ? <div className={styles.subtitle}>{subtitle}</div> : null}
          {children}
          {extra ? <div className={styles.footer}>{extra}</div> : null}
        </div>
      </div>
    </div>
  );
}
