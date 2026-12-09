# -*- coding: utf-8 -*-
"""找回密码前端页面端到端实测（账号或邮箱）"""

import subprocess
import sys

from playwright.sync_api import sync_playwright

PORTAL = "http://127.0.0.1:8088"
PHP = "E:/BtSoft/php/82/php.exe"
REDIS_CLI = "E:/BtSoft/redis/redis-cli.exe"
EMAIL = "admin@example.com"
USERNAME = "forgot_ui_tester"
CODE_SQL_REG = """
$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");
$m->set_charset("utf8mb4");
$r=$m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@example.com' AND scene='register' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo $r ? $r['code'] : '';
"""
PROBE = """
$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");
$m->set_charset("utf8mb4");
$m->query("DELETE FROM fa_sso_user WHERE username='forgot_ui_tester'");
$m->query("DELETE FROM fa_sso_verify_code WHERE target='admin@example.com'");
echo "ok";
"""
CODE_SQL = """
$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");
$m->set_charset("utf8mb4");
$r=$m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@example.com' AND scene='reset' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo $r ? $r['code'] : '';
"""
CLEAN = """
$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");
$m->query("DELETE FROM fa_sso_user WHERE username='forgot_ui_tester'");
$m->query("DELETE FROM fa_sso_verify_code WHERE target='admin@example.com'");
echo "ok";
"""


def php(code):
    return subprocess.run([PHP, "-r", code], capture_output=True, text=True, encoding="utf-8").stdout.strip()


def clear_rate():
    import hashlib
    for scene in ("register", "reset"):
        subprocess.run(
            [REDIS_CLI, "del", "sso:verify:last:" + scene + ":" + hashlib.md5(EMAIL.encode()).hexdigest()],
            capture_output=True,
        )
    subprocess.run(
        [REDIS_CLI, "del", "sso:verify:ip:" + hashlib.md5(b"127.0.0.1").hexdigest()],
        capture_output=True,
    )


def prepare(pw):
    ctx = pw.request.new_context(base_url=PORTAL)
    clear_rate()
    ctx.post("/api/oauth/sendCode", data={"email": EMAIL, "scene": "register"})
    reg_code = php(CODE_SQL_REG)
    reg = ctx.post("/api/oauth/register", data={
        "username": USERNAME, "password": "Test@123456", "nickname": "UI测试",
        "email": EMAIL, "code": reg_code,
    }).json()
    login = ctx.post("/api/oauth/login", data={
        "username": USERNAME, "password": "Test@123456",
        "app_id": "demo_site", "redirect_uri": "http://127.0.0.1:8089/sso/callback.php", "state": "t",
    }).json()
    prof = ctx.post("/api/user/profile", data={"email": EMAIL}).json()
    print("[DEBUG] prepare:", reg, login, prof)
    ctx.dispose()
    return login


def main():
    php(PROBE)
    with sync_playwright() as p:
        prepare(p)
        browser = p.chromium.launch(headless=True)
        ctx = browser.new_context()
        page = ctx.new_page()
        errors = []
        page.on("pageerror", lambda e: errors.append(str(e)))

        page.goto(PORTAL + "/forgot")
        page.wait_for_selector('[data-testid="forgot-account"]', timeout=15000)
        print("[PASS] 找回密码页面显示单个账号/邮箱输入框")

        # 不存在的账号：明确提示
        page.fill('[data-testid="forgot-account"]', "no_such_user_xyz")
        page.click('[data-testid="send-code-btn"]')
        page.wait_for_function(
            "document.body.innerText.includes('账号或邮箱不存在')",
            timeout=15000,
        )
        print("[PASS] 账号不存在时提示「账号或邮箱不存在」")

        # 用账号找回
        clear_rate()
        page.fill('[data-testid="forgot-account"]', USERNAME)
        page.click('[data-testid="send-code-btn"]')
        page.wait_for_selector('[data-testid="reset-code"]', timeout=20000)
        print("[PASS] 输入账号后进入密码重置步骤")
        success_text = page.locator(".ant-alert-success").first.inner_text()
        print("[PASS] 显示接收邮箱" if EMAIL in success_text else "[FAIL] 未显示接收邮箱: " + success_text)

        code = php(CODE_SQL)
        print("[INFO] 验证码:", code)
        page.fill('[data-testid="reset-code"]', code)
        page.fill('[data-testid="reset-password"]', "NewUi@2026")
        page.fill('[data-testid="reset-confirm"]', "NewUi@2026")
        page.click('[data-testid="reset-submit-btn"]')
        page.wait_for_url("**/forgot", timeout=15000)
        page.wait_for_selector("text=密码已重置", timeout=10000)
        print("[PASS] 前端提交重置成功，显示成功页")
        print("[PASS] 页面无 JS 错误" if not errors else "[FAIL] JS 错误: " + str(errors))

        # 手机端显示
        mobile = browser.new_context(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        mp = mobile.new_page()
        mp.goto(PORTAL + "/forgot")
        mp.wait_for_selector('[data-testid="forgot-account"]', timeout=15000)
        box = mp.locator('[data-testid="forgot-account"]').bounding_box()
        print("[PASS] 手机端页面正常显示" if box and box["width"] > 200 else "[FAIL] 手机端布局异常")
        mobile.close()

        browser.close()
    php(CLEAN)
    clear_rate()
    print("测试账号已清理")


if __name__ == "__main__":
    sys.exit(main())
