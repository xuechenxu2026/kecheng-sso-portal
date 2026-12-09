/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 注册与找回页布局 / Register and Recovery Layout
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import { IdcardOutlined, SafetyCertificateOutlined, ThunderboltOutlined } from '@ant-design/icons';
import { createStyles } from 'antd-style';
import BrandLockup from './BrandLockup';
import TechIllustration from './TechIllustration';

const features = [
  {
    icon: <IdcardOutlined />,
    title: '统一身份认证',
    text: '一个账号，畅享多业务系统。',
  },
  {
    icon: <SafetyCertificateOutlined />,
    title: '安全可靠',
    text: '多重安全机制，保障账号安全。',
  },
  {
    icon: <ThunderboltOutlined />,
    title: '高效便捷',
    text: '统一管理，简化访问流程。',
  },
];

const useStyles = createStyles(({ css }) => ({
  page: css`
    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    overflow-x: hidden;
    background-color: #f2f7ff;
    background-image: url('/login-bg-desktop.png');
    background-repeat: no-repeat;
    background-position: center;
    background-size: cover;

    @media (max-width: 768px) {
      background-image: url('/login-bg-mobile.png');
      background-position: center top;
    }
  `,
  grid: css`
    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    display: grid;
    grid-template-columns: 55fr 45fr;
    align-items: center;

    @media (max-width: 900px) {
      grid-template-columns: 1fr;
      align-content: start;
    }
  `,
  brandSide: css`
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 48px clamp(40px, 6vw, 96px) 48px clamp(40px, 6vw, 96px);
    max-width: 760px;

    @media (max-width: 900px) {
      max-width: none;
      padding: max(20px, 4vh) 20px 0;
    }
  `,
  heroTitle: css`
    color: #164b8a;
    font-size: clamp(30px, 3.2vw, 44px);
    font-weight: 600;
    line-height: 1.25;
    letter-spacing: -0.5px;
    margin: 8px 0 14px;

    @media (max-width: 900px) {
      font-size: 26px;
      margin: 6px 0 8px;
    }
  `,
  heroSubtitle: css`
    color: #4b5563;
    font-size: 15px;
    line-height: 1.85;
    max-width: 520px;
    margin: 0;

    @media (max-width: 900px) {
      display: none;
    }
  `,
  mobileTagline: css`
    display: none;
    color: #4b5563;
    font-size: 13px;
    letter-spacing: 0.5px;
    margin-top: 0;

    @media (max-width: 900px) {
      display: block;
    }
  `,
  features: css`
    display: grid;
    gap: 18px;
    margin-top: 30px;
    max-width: 520px;

    @media (max-width: 900px) {
      display: none;
    }
  `,
  feature: css`
    display: flex;
    align-items: flex-start;
    gap: 14px;
  `,
  featureIcon: css`
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    border-radius: 12px;
    background: #eaf3ff;
    color: #1677ff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
  `,
  featureTitle: css`
    color: #1f2937;
    font-size: 15px;
    font-weight: 600;
    line-height: 1.4;
  `,
  featureText: css`
    color: #6b7280;
    font-size: 13px;
    line-height: 1.6;
    margin-top: 3px;
  `,
  illustration: css`
    width: 100%;
    max-width: 560px;
    height: 190px;
    margin-top: 34px;

    @media (max-width: 900px) {
      display: none;
    }
  `,
  formSide: css`
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px clamp(24px, 5vw, 88px);

    @media (max-width: 900px) {
      padding: 20px 16px calc(28px + env(safe-area-inset-bottom));
    }
  `,
  formColumn: css`
    width: 420px;
    max-width: 100%;

    @media (max-width: 900px) {
      width: 100%;
    }
  `,
  brandSpacer: css`
    height: 62px;

    @media (max-width: 900px) {
      height: 0;
    }
  `,
  card: css`
    width: 100%;
    background: #ffffff;
    border-radius: 18px;
    padding: 32px 32px 26px;
    box-shadow: 0 20px 52px rgba(22, 75, 138, 0.13), 0 2px 8px rgba(31, 41, 55, 0.04);

    @media (max-width: 900px) {
      width: 100%;
      padding: 24px 20px 22px;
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
      margin-bottom: 20px;
    }

    & .ant-form-item-label > label {
      color: #1f2937;
      font-weight: 500;
    }

    & .ant-btn-primary {
      height: 46px;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
    }

    & .ant-alert {
      border-radius: 10px;
    }
  `,
  formTitle: css`
    color: #1f2937;
    font-size: 24px;
    font-weight: 600;
    line-height: 1.3;
    margin: 0 0 6px;
  `,
  formSub: css`
    color: #8a94a6;
    font-size: 13px;
    line-height: 1.6;
    margin: 0 0 24px;
  `,
  formColumnOffset: css`
    @media (min-width: 901px) {
      transform: translateY(var(--sso-form-offset, 32px));
    }
  `,
  footer: css`
    margin-top: 20px;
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

export default function RegisterLayout({
  title,
  subtitle,
  children,
  extra,
  showBrandLogo = true,
  showFormLogo = false,
  offsetForm = false,
}) {
  const { styles } = useStyles();
  const offsetY = typeof offsetForm === 'number' ? offsetForm : (offsetForm ? 32 : 0);

  return (
    <div className={styles.page} data-testid="register-page">
      <div className={styles.grid}>
        <section className={styles.brandSide}>
          {showBrandLogo ? <BrandLockup /> : <div className={styles.brandSpacer} />}
          <h1 className={styles.heroTitle}>一个账号，连接所有业务</h1>
          <p className={styles.heroSubtitle}>
            科城信息统一身份认证平台，为企业提供安全、便捷、高效的数字化访问体验。
          </p>
          <p className={styles.mobileTagline}>一个账号，连接所有业务 · 安全 · 便捷 · 高效</p>
          <div className={styles.features}>
            {features.map((item) => (
              <div className={styles.feature} key={item.title}>
                <span className={styles.featureIcon}>{item.icon}</span>
                <div>
                  <div className={styles.featureTitle}>{item.title}</div>
                  <div className={styles.featureText}>{item.text}</div>
                </div>
              </div>
            ))}
          </div>
          <div className={styles.illustration}>
            <TechIllustration />
          </div>
        </section>

        <section className={styles.formSide}>
          <div
            className={`${styles.formColumn} ${offsetY ? styles.formColumnOffset : ''}`}
            style={offsetY ? { '--sso-form-offset': `${offsetY}px` } : undefined}
          >
            {showFormLogo ? <BrandLockup /> : null}
            <div className={styles.card} data-testid="register-card">
              <h2 className={styles.formTitle}>{title}</h2>
              <p className={styles.formSub}>{subtitle}</p>
              {children}
              {extra ? <div className={styles.footer}>{extra}</div> : null}
            </div>
          </div>
        </section>
      </div>
    </div>
  );
}
