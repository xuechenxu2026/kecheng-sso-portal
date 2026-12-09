/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - API 接口封装 / API Client
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import axios from 'axios';

const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE || '/api',
  timeout: 15000,
  withCredentials: true,
});

http.interceptors.response.use(
  (response) => {
    const body = response.data;
    if (body && body.code !== undefined && body.code !== 0) {
      const error = new Error(body.msg || '请求失败');
      error.code = body.code;
      return Promise.reject(error);
    }
    return body?.data ?? body;
  },
  (error) => Promise.reject(error)
);

export const oauthApi = {
  app: (appId) => http.get('/oauth/app', { params: { app_id: appId } }),
  session: () => http.get('/oauth/session'),
  consent: (payload) => http.post('/oauth/consent', payload),
  authorize: (payload) => http.post('/oauth/authorize', payload),
  switchAccount: () => http.post('/oauth/switchAccount'),
  login: (payload) => http.post('/oauth/login', payload),
  register: (payload) => http.post('/oauth/register', payload),
  sendCode: (payload) => http.post('/oauth/sendCode', payload),
  forgot: (payload) => http.post('/oauth/forgot', payload),
  resetPassword: (payload) => http.post('/oauth/resetPassword', payload),
  logout: () => http.post('/oauth/logout'),
};

export const userApi = {
  profile: () => http.get('/user/profile'),
  updateProfile: (payload) => http.post('/user/profile', payload),
  changePassword: (payload) => http.post('/user/password', payload),
};

export default http;
