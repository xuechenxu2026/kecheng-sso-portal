/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 应用路由与入口组件 / App Router and Entry Component
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';
import Login from './pages/Login';
import Confirm from './pages/Confirm';
import Register from './pages/Register';
import Forgot from './pages/Forgot';
import Profile from './pages/Profile';
import Logout from './pages/Logout';

export default function App() {
  return (
    <Routes>
      <Route path="/" element={<Login />} />
      <Route path="/login" element={<Login />} />
      <Route path="/confirm" element={<Confirm />} />
      <Route path="/register" element={<Register />} />
      <Route path="/forgot" element={<Forgot />} />
      <Route path="/profile" element={<Profile />} />
      <Route path="/logout" element={<Logout />} />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
