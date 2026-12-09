# -*- coding: utf-8 -*-
"""注册页新增邮箱+验证码的前端交互实测"""

import hashlib
import subprocess

from playwright.sync_api import sync_playwright

PORTAL = "http://127.0.0.1:8088"
PHP = "E:/BtSoft/php/82/php.exe"
REDIS_CLI = "E:/BtSoft/redis/redis-cli.exe"
CODE_SQL = """
$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");
$m->set_charset("utf8mb4");
$r=$m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@example.com' AND scene='register' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo $r ? $r['code'] : '';
"""


def php(code):
    return subprocess.run([PHP, "-r", code], capture_output=True, text=True, encoding="utf-8").stdout.strip()


def main():
    # 清理限流与测试账号
    h = hashlib.md5(b"admin@example.com").hexdigest()
    subprocess.run([REDIS_CLI, "del", "sso:verify:last:register:" + h], capture_output=True)
    with sync_playwright() as p:
        b = p.chromium.launch(headless=True)
        ctx = b.new_context()
        pg = ctx.new_page()
        errs = []
        pg.on("pageerror", lambda e: errs.append(str(e)))

        # 清理测试账号
        php('$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");$m->query("DELETE FROM fa_sso_user WHERE username=\"ui_reg_user\"");')

        pg.goto(PORTAL + "/register")
        pg.wait_for_selector('input#username', timeout=15000)
        print("[PASS] 注册页正常显示")

        pg.fill("input#username", "ui_reg_user")
        pg.fill("input#nickname", "UI注册")
        pg.fill("input#email", "admin@example.com")

        # 点击获取验证码（按钮在 input suffix 中）
        pg.get_by_text("获取验证码").click()
        pg.wait_for_timeout(2000)
        code = php(CODE_SQL)
        print("[INFO] 验证码:", code)
        print("[PASS] 邮箱验证码发送成功" if code else "[FAIL] 未取得验证码")

        pg.fill("input#code", code)
        pg.fill("input#password", "PassWord123")
        pg.fill("input#confirm", "PassWord123")
        pg.click('button[type="submit"]')
        pg.wait_for_url("**/login*", timeout=15000)
        print("[PASS] 注册成功并跳转登录页")
        print("[PASS] 无 JS 错误" if not errs else "[FAIL] JS 错误: " + str(errs))

        # 手机端布局
        m = b.new_context(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        mp = m.new_page()
        mp.goto(PORTAL + "/register")
        mp.wait_for_selector("input#email", timeout=15000)
        print("[PASS] 手机端注册页正常显示")
        m.close()

        b.close()

    php('$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");$m->query("DELETE FROM fa_sso_user WHERE username=\"ui_reg_user\"");')
    print("测试账号已清理")


if __name__ == "__main__":
    main()
