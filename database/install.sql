-- 统一登录门户 - MySQL 初始化脚本
-- 适用于 FastAdmin（ThinkPHP5）默认表前缀 fa_
-- 执行方式：mysql -u root -p your_database < install.sql

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. 统一用户表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fa_sso_user` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(32) NOT NULL COMMENT '登录账号',
  `password` varchar(255) NOT NULL COMMENT '密码(bcrypt)',
  `nickname` varchar(64) NOT NULL DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像地址',
  `mobile` varchar(20) DEFAULT NULL COMMENT '手机号(预留)',
  `email` varchar(128) DEFAULT NULL COMMENT '邮箱(预留)',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1=正常 0=禁用',
  `last_login_time` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '最后登录时间',
  `last_login_ip` varchar(64) NOT NULL DEFAULT '' COMMENT '最后登录IP',
  `createtime` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `updatetime` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  `deletetime` int(10) unsigned DEFAULT NULL COMMENT '删除时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_mobile` (`mobile`),
  KEY `idx_email` (`email`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='统一登录用户表';

-- ------------------------------------------------------------
-- 2. 接入应用（站点）表
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fa_sso_app` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `app_id` varchar(32) NOT NULL COMMENT '应用标识(对外公开)',
  `app_secret` varchar(128) NOT NULL COMMENT '应用密钥(服务端保密)',
  `name` varchar(64) NOT NULL DEFAULT '' COMMENT '站点名称',
  `callback_urls` text NOT NULL COMMENT '允许的回调地址(JSON数组,精确匹配)',
  `logout_url` varchar(255) NOT NULL DEFAULT '' COMMENT '单点登出通知地址',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1=启用 0=停用',
  `createtime` int(10) unsigned NOT NULL DEFAULT '0',
  `updatetime` int(10) unsigned NOT NULL DEFAULT '0',
  `deletetime` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_app_id` (`app_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='SSO接入应用表';

-- ------------------------------------------------------------
-- 3. 用户登录日志
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fa_sso_login_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID,失败时为0',
  `app_id` varchar(32) NOT NULL DEFAULT '' COMMENT '发起登录的应用',
  `username` varchar(32) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `result` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1=成功 0=失败',
  `reason` varchar(128) NOT NULL DEFAULT '' COMMENT '失败原因',
  `createtime` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_createtime` (`createtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='SSO登录日志';

-- ------------------------------------------------------------
-- 4. 用户与应用登录关系（用于全局登出时定向通知）
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fa_sso_user_app` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `app_id` varchar(32) NOT NULL,
  `last_login_time` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_app` (`user_id`, `app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户已登录应用关系表';

-- ------------------------------------------------------------
-- 5. 验证码表（一期不启用，为短信/邮箱预留）
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fa_sso_verify_code` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `target` varchar(128) NOT NULL COMMENT '手机号或邮箱',
  `scene` varchar(32) NOT NULL COMMENT '场景: login/register/reset',
  `code` varchar(16) NOT NULL,
  `expiretime` int(10) unsigned NOT NULL DEFAULT '0',
  `used` tinyint(1) NOT NULL DEFAULT '0',
  `createtime` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_target_scene` (`target`, `scene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='验证码预留表';

-- ------------------------------------------------------------
-- 6. FastAdmin 后台菜单
-- ------------------------------------------------------------
INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `extend`, `createtime`, `updatetime`, `weigh`, `status`)
VALUES ('menu', 0, 'sso', '统一登录', 'fa fa-shield', '', '', 1, '', 0, 0, 90, 'normal');
SET @sso_pid = LAST_INSERT_ID();

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `extend`, `createtime`, `updatetime`, `weigh`, `status`)
VALUES
('file', @sso_pid, 'ssoapp/index', '接入站点', 'fa fa-sitemap', '', '管理已接入的应用与密钥', 1, '', 0, 0, 90, 'normal'),
('file', @sso_pid, 'ssouser/index', '门户用户', 'fa fa-users', '', '查看与禁用统一登录用户', 1, '', 0, 0, 80, 'normal'),
('file', @sso_pid, 'ssolog/index', '登录日志', 'fa fa-list-alt', '', '查询用户登录记录', 1, '', 0, 0, 70, 'normal'),
('file', @sso_pid, 'ssosetting/index', '邮件设置', 'fa fa-envelope', '', '统一登录邮件发送配置', 1, '', 0, 0, 60, 'normal');

-- 给超级管理员角色（group_id=1）授权
INSERT INTO `fa_auth_group_access` (`uid`, `group_id`) SELECT `id`, 1 FROM `fa_user` WHERE `username` = 'admin' AND NOT EXISTS (SELECT 1 FROM `fa_auth_group_access` a WHERE a.uid = `fa_user`.`id` AND a.group_id = 1);
UPDATE `fa_auth_group` SET `rules` = CONCAT(`rules`, ',', (SELECT GROUP_CONCAT(`id`) FROM `fa_auth_rule` WHERE `name` LIKE 'sso%')) WHERE `id` = 1;

-- ------------------------------------------------------------
-- 7. 示例应用（请上线后立即修改密钥）
-- ------------------------------------------------------------
INSERT INTO `fa_sso_app` (`app_id`, `app_secret`, `name`, `callback_urls`, `logout_url`, `status`, `createtime`, `updatetime`)
VALUES ('demo_site', 'change_this_secret_123456', '示例站点', '["https://demo.example.com/sso/callback"]', 'https://demo.example.com/sso/logout', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
