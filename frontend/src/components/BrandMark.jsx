/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 品牌图形标志 / Brand Mark
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';

export default function BrandMark({ size = 42 }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 44 44"
      role="img"
      aria-label="科城信息"
      style={{ display: 'block', flexShrink: 0 }}
    >
      <rect width="44" height="44" rx="12" fill="#1677FF" />
      <rect x="13" y="11" width="5" height="22" rx="2.5" fill="#FFFFFF" />
      <path d="M23 11h5.2c4.1 0 6.8 2.5 6.8 6.1 0 3.7-2.9 6.2-7.2 6.2h-4.8z" fill="#FFFFFF" opacity="0.96" />
      <path d="M24.6 23.6h5.1L36 33h-6.5z" fill="#FFFFFF" opacity="0.86" />
      <rect x="23" y="16.8" width="7" height="3.1" rx="1.55" fill="#1677FF" />
    </svg>
  );
}
