SET NAMES utf8mb4;

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `extend`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'menu', 0, 'sso', '统一登录', 'fa fa-shield', '', '', 1, '', 0, 0, 90, 'normal'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'sso');
SET @sso_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'sso');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `extend`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', @sso_pid, 'ssoapp/index', '接入站点', 'fa fa-sitemap', '', '管理已接入的应用与密钥', 1, '', 0, 0, 90, 'normal'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'ssoapp/index');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `extend`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', @sso_pid, 'ssouser/index', '门户用户', 'fa fa-users', '', '查看与禁用统一登录用户', 1, '', 0, 0, 80, 'normal'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'ssouser/index');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `extend`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', @sso_pid, 'ssolog/index', '登录日志', 'fa fa-list-alt', '', '查询用户登录记录', 1, '', 0, 0, 70, 'normal'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'ssolog/index');

UPDATE `fa_auth_group` SET `rules` = CONCAT(`rules`, ',', (SELECT GROUP_CONCAT(`id`) FROM `fa_auth_rule` WHERE `name` IN ('sso','ssoapp/index','ssouser/index','ssolog/index'))) WHERE `id` = 1;

INSERT INTO `fa_sso_app` (`app_id`, `app_secret`, `name`, `callback_urls`, `logout_url`, `status`, `createtime`, `updatetime`)
SELECT 'demo_site', 'demo_secret_123456789', 'Demo 业务站点', '["http://127.0.0.1:8089/sso/callback.php"]', 'http://127.0.0.1:8089/sso/notify.php', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `fa_sso_app` WHERE `app_id` = 'demo_site');
