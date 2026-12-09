/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 技术插画组件 / Tech Illustration
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';

export default function TechIllustration() {
  return (
    <svg
      viewBox="0 0 560 210"
      role="img"
      aria-label="云端连接、终端与身份认证示意图"
      style={{ width: '100%', height: '100%', display: 'block' }}
    >
      <title>云端连接与身份认证</title>
      <desc>轻量蓝白矢量插画，展示云端、终端、身份卡片与安全盾牌之间的连接。</desc>

      <rect x="18" y="18" width="524" height="174" rx="24" fill="#EAF3FF" opacity="0.72" />
      <rect x="18" y="18" width="524" height="174" rx="24" fill="none" stroke="#D5E7FF" strokeWidth="1" />

      <path d="M198 92 C228 62, 268 62, 296 88" fill="none" stroke="#8BBEFF" strokeWidth="2" strokeDasharray="5 6" />
      <path d="M356 112 C382 100, 398 92, 418 88" fill="none" stroke="#8BBEFF" strokeWidth="2" strokeDasharray="5 6" />
      <circle cx="198" cy="92" r="4" fill="#1677FF" />
      <circle cx="296" cy="88" r="4" fill="#1677FF" />
      <circle cx="418" cy="88" r="4" fill="#1677FF" />

      <g>
        <rect x="40" y="80" width="218" height="104" rx="14" fill="#FFFFFF" stroke="#BBD8FF" strokeWidth="1.5" />
        <path d="M40 104 H258" stroke="#DCE9F8" strokeWidth="1" />
        <circle cx="58" cy="92" r="3" fill="#9DC4F5" />
        <circle cx="70" cy="92" r="3" fill="#BBD8FF" />
        <circle cx="82" cy="92" r="3" fill="#D5E7FF" />
        <rect x="58" y="120" width="92" height="7" rx="3.5" fill="#1677FF" opacity="0.85" />
        <rect x="58" y="138" width="136" height="6" rx="3" fill="#D6E7FF" />
        <rect x="58" y="154" width="112" height="6" rx="3" fill="#E2EEFF" />
        <rect x="58" y="170" width="68" height="6" rx="3" fill="#EAF3FF" />
      </g>

      <g>
        <circle cx="166" cy="62" r="19" fill="#FFFFFF" stroke="#BBD8FF" strokeWidth="1.5" />
        <circle cx="194" cy="54" r="24" fill="#FFFFFF" stroke="#BBD8FF" strokeWidth="1.5" />
        <circle cx="222" cy="64" r="17" fill="#FFFFFF" stroke="#BBD8FF" strokeWidth="1.5" />
        <rect x="146" y="62" width="94" height="30" rx="15" fill="#FFFFFF" stroke="#BBD8FF" strokeWidth="1.5" />
        <circle cx="170" cy="77" r="4" fill="#1677FF" />
        <rect x="182" y="74" width="42" height="6" rx="3" fill="#D6E7FF" />
      </g>

      <g>
        <rect x="296" y="106" width="108" height="72" rx="12" fill="#FFFFFF" stroke="#BBD8FF" strokeWidth="1.5" />
        <circle cx="322" cy="132" r="12" fill="#EAF3FF" />
        <path d="M322 126 a6 6 0 1 1 0 12 a6 6 0 1 1 0 -12" fill="#1677FF" opacity="0.75" />
        <rect x="342" y="124" width="44" height="6" rx="3" fill="#1677FF" opacity="0.8" />
        <rect x="342" y="138" width="34" height="5" rx="2.5" fill="#D6E7FF" />
        <rect x="310" y="156" width="80" height="5" rx="2.5" fill="#E2EEFF" />
      </g>

      <g>
        <path d="M448 52 L486 66 V94 C486 118, 470 132, 448 140 C426 132, 410 118, 410 94 V66 Z" fill="#FFFFFF" stroke="#1677FF" strokeWidth="2" />
        <path d="M432 95 L444 107 L466 83" fill="none" stroke="#1677FF" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round" />
        <rect x="424" y="146" width="48" height="5" rx="2.5" fill="#C9DFFF" />
      </g>
    </svg>
  );
}
