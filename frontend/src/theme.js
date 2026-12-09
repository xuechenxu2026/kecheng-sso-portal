/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 全局主题配置 / Global Theme Config
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

export const brand = {
  primary: '#1677FF',
  deep: '#164B8A',
  page: '#F2F7FF',
  card: '#FFFFFF',
  text: '#1F2937',
  muted: '#8A94A6',
  border: '#DCE6F2',
};

const fontFamily = [
  '-apple-system',
  'BlinkMacSystemFont',
  '"Segoe UI"',
  '"PingFang SC"',
  '"Hiragino Sans GB"',
  '"Microsoft YaHei"',
  '"Source Han Sans SC"',
  '"Noto Sans CJK SC"',
  'sans-serif',
].join(', ');

export const antdTheme = {
  token: {
    colorPrimary: brand.primary,
    colorInfo: brand.primary,
    colorText: brand.text,
    colorTextSecondary: brand.muted,
    colorBgLayout: brand.page,
    colorBorder: brand.border,
    fontFamily,
    fontSize: 14,
    borderRadius: 10,
    borderRadiusLG: 16,
    controlHeightLG: 48,
    linkDecoration: 'none',
  },
  components: {
    Button: {
      primaryShadow: '0 8px 20px rgba(22, 119, 255, 0.20)',
      borderRadius: 10,
      controlHeightLG: 48,
    },
    Input: {
      activeShadow: '0 0 0 3px rgba(22, 119, 255, 0.12)',
      hoverBorder: brand.primary,
      borderRadius: 10,
    },
    Checkbox: {
      borderRadiusSM: 4,
    },
    Alert: {
      borderRadiusLG: 10,
    },
  },
};
