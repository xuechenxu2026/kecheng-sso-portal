/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 页面加载骨架屏 / Page Loading Skeleton
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */

import React from 'react';
import { Skeleton } from 'antd';

/**
 * 数据加载期间展示的结构化骨架，替代整页 Spin，
 * 让用户在等待接口返回时能看到与最终表单一致的占位结构。
 *
 * @param {number} rows 表单字段数量
 * @param {boolean} title 是否显示标题/副标题占位
 */
export default function PageSkeleton({ rows = 2, title = false }) {
  return (
    <div data-testid="page-skeleton" style={{ padding: '4px 0 2px' }}>
      {title ? (
        <>
          <Skeleton.Input
            active
            block
            style={{ height: 28, width: '56%', marginBottom: 10 }}
          />
          <Skeleton.Input
            active
            block
            style={{ height: 14, width: '76%', marginBottom: 28 }}
          />
        </>
      ) : null}

      {Array.from({ length: rows }).map((_, i) => (
        <div key={i} style={{ marginBottom: 22 }}>
          <Skeleton.Input active block style={{ height: 14, width: '28%', marginBottom: 9 }} />
          <Skeleton.Input active block style={{ height: 48 }} />
        </div>
      ))}

      <Skeleton.Button active block style={{ height: 46, marginTop: 6 }} />
    </div>
  );
}
