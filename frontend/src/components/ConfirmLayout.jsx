/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 确认登录页布局 / Consent Page Layout
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import { SafetyCertificateOutlined, SwapOutlined, UserOutlined } from '@ant-design/icons';
import { createStyles } from 'antd-style';
import BrandLockup from './BrandLockup';
import TechIllustration from './TechIllustration';

const features = [
  {
    icon: <UserOutlined />,
    title: '账号可见',
    text: '确认当前登录身份',
  },
  {
    icon: <SafetyCertificateOutlined />,
    title: '自主授权',
    text: '由你决定是否进入业务系统',
  },
  {
    icon: <SwapOutlined />,
    title: '账号切换',
    text: '可随时更换登录账号',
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
    padding: 40px clamp(40px, 6vw, 96px) 40px clamp(40px, 6vw, 96px);
    max-width: 760px;

    @media (max-width: 900px) {
      max-width: none;
      padding: max(18px, 4vh) 20px 0;
    }
  `,
  heroTitle: css`
    color: #164b8a;
    font-size: clamp(30px, 3.2vw, 44px);
    font-weight: 700;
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
  features: css`
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-top: 28px;
    max-width: 560px;

    @media (max-width: 900px) {
      display: none;
    }
  `,
  feature: css`
    display: flex;
    align-items: flex-start;
    gap: 10px;
  `,
  featureIcon: css`
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    border-radius: 10px;
    background: #eaf3ff;
    color: #1677ff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
  `,
  featureTitle: css`
    color: #164b8a;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.4;
  `,
  featureText: css`
    color: #6b7280;
    font-size: 12px;
    line-height: 1.55;
    margin-top: 2px;
  `,
  illustration: css`
    width: 100%;
    max-width: 560px;
    height: 190px;
    margin-top: 26px;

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
      padding: 16px 16px calc(24px + env(safe-area-inset-bottom));
    }
  `,
  formColumn: css`
    width: 420px;
    max-width: 100%;

    @media (max-width: 900px) {
      width: 100%;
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
  `,
  formTitle: css`
    color: #1f2937;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.3;
    margin: 0;
  `,
  titleBar: css`
    width: 42px;
    height: 4px;
    border-radius: 2px;
    background: #1677ff;
    margin-top: 10px;
  `,
  formSub: css`
    color: #8a94a6;
    font-size: 13px;
    line-height: 1.6;
    margin: 16px 0 22px;
  `,
  footer: css`
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #eef2f8;
    text-align: center;
    color: #8a94a6;
    font-size: 12px;
  `,
  footerText: css`
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;

    &::before,
    &::after {
      content: '';
      width: 26px;
      height: 1px;
      background: #dbe3ef;
    }
  `,
}));

export default function ConfirmLayout({ title, subtitle, children }) {
  const { styles } = useStyles();

  return (
    <div className={styles.page} data-testid="confirm-page">
      <div className={styles.grid}>
        <section className={styles.brandSide}>
          <BrandLockup />
          <h1 className={styles.heroTitle}>登录前，请确认身份</h1>
          <p className={styles.heroSubtitle}>
            统一身份认证已检测到当前登录状态，请确认后再访问业务系统。
          </p>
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
          <div className={styles.formColumn}>
            <div className={styles.card} data-testid="confirm-card">
              <h2 className={styles.formTitle}>{title}</h2>
              <div className={styles.titleBar} />
              <p className={styles.formSub}>{subtitle}</p>
              {children}
              <div className={styles.footer}>
                <div className={styles.footerText}>科城信息统一身份认证中心</div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  );
}
