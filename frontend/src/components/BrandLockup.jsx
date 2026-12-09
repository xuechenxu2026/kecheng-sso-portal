/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 品牌标识组合 / Brand Lockup
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import { createStyles } from 'antd-style';
import BrandMark from './BrandMark';

const useStyles = createStyles(({ css }) => ({
  lockup: css`
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
  `,
  name: css`
    color: #164b8a;
    font-size: 20px;
    font-weight: 600;
    letter-spacing: 0.5px;
    line-height: 1.25;
  `,
  sub: css`
    color: #8a94a6;
    font-size: 12px;
    letter-spacing: 1.5px;
    margin-top: 3px;
  `,
}));

export default function BrandLockup({ size = 42 }) {
  const { styles } = useStyles();
  return (
    <div className={styles.lockup}>
      <BrandMark size={size} />
      <div>
        <div className={styles.name}>科城信息</div>
        <div className={styles.sub}>统一登录门户</div>
      </div>
    </div>
  );
}
