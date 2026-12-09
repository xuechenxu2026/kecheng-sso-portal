# -*- coding: utf-8 -*-
"""注册页弹窗填写邮箱 + 邮箱验证码流程实测"""

import hashlib
import subprocess
from playwright.sync_api import sync_playwright

PORTAL = "http://127.0.0.1:8088"
PHP = "E:/BtSoft/php/82/php.exe"
EMAIL = "admin@example.com"
CODE_SQL = """
$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");
$m->set_charset("utf8mb4");
$r=$m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@example.com' AND scene='register' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo $r ? $r['code'] : '';
"""


def php(code):
    return subprocess.run([PHP, "-r", code], capture_output=True, text=True, encoding="utf-8").stdout.strip()


def reset():
    php('$r=new Redis();$r->connect("127.0.0.1",6379,0);'
        'foreach($r->keys("sso:fail:*") as $k){$r->del($k);} '
        'foreach($r->keys("sso:verify:*") as $k){$r->del($k);} '
        'foreach($r->keys("sso:rate:*") as $k){$r->del($k);}')
    php('$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");'
        '$m->query("DELETE FROM fa_sso_user WHERE email=\\"' + EMAIL + '\\"");'
        '$m->query("DELETE FROM fa_sso_user WHERE username=\\"modal_reg_user\\"");'
        '$m->query("DELETE FROM fa_sso_verify_code WHERE target=\\"' + EMAIL + '\\"");')


def main():
    reset()
    with sync_playwright() as p:
        b = p.chromium.launch(headless=True)
        ctx = b.new_context(viewport={"width": 1440, "height": 900})
        pg = ctx.new_page()
        errs = []
        pg.on("pageerror", lambda e: errs.append(str(e)))

        pg.goto(PORTAL + "/register")
        pg.wait_for_selector("input#username", timeout=15000)
        # 主表单不应有邮箱/验证码字段
        assert pg.locator("input#email").count() == 0, "主表单仍有邮箱字段"
        assert pg.locator("input#code").count() == 0, "主表单仍有验证码字段"
        print("[PASS] 主表单已移除邮箱与验证码字段")
        box = pg.locator('[data-testid="register-card"]').bounding_box()
        print("[INFO] 注册卡片:", box)

        pg.fill("input#username", "modal_reg_user")
        pg.fill("#nickname", "弹窗测试")
        pg.fill("input#password", "PassWord123")
        pg.fill("#confirm", "PassWord123")

        pg.click('button[type="submit"]')
        pg.wait_for_selector('[data-testid="modal-email"]', timeout=15000)
        print("[PASS] 点注册后弹出邮箱验证框")

        # 邮箱格式校验
        pg.fill('[data-testid="modal-email"]', "not-an-email")
        pg.get_by_role("button", name="获取验证码").click()
        pg.wait_for_timeout(600)
        assert "有效的邮箱" in pg.locator(".ant-modal-body").inner_text(), "邮箱格式未校验"
        print("[PASS] 弹窗内邮箱格式校验生效")

        # 正确邮箱 + 获取验证码
        pg.fill('[data-testid="modal-email"]', EMAIL)
        pg.get_by_role("button", name="获取验证码").click()
        pg.wait_for_function(
            "document.querySelector('.ant-modal-body')?.innerText.includes('已发送')",
            timeout=20000,
        )
        print("[PASS] 弹窗内发送验证码成功")

        # 错误验证码：应留在弹窗内
        pg.fill('[data-testid="modal-code"]', "000001")
        pg.get_by_role("button", name="确认注册").click()
        pg.wait_for_timeout(1200)
        assert pg.locator('[data-testid="modal-code"]').count() == 1, "弹窗被关闭了"
        txt = pg.locator(".ant-modal-body").inner_text()
        print("[PASS] 验证码错误留在弹窗内提示" if "验证码" in txt or "错" in txt else "[FAIL] 弹窗无错误提示: " + txt)

        # 正确验证码
        code = php(CODE_SQL)
        pg.fill('[data-testid="modal-code"]', code)
        pg.get_by_role("button", name="确认注册").click()
        pg.wait_for_url("**/login*", timeout=20000)
        print("[PASS] 正确验证码注册成功并跳转登录页")
        print("[PASS] 无 JS 错误" if not errs else "[FAIL] JS 错误: " + str(errs))

        # 手机端
        m = b.new_context(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        mp = m.new_page()
        mp.goto(PORTAL + "/register")
        mp.wait_for_selector("input#username", timeout=15000)
        mb = mp.locator('[data-testid="register-card"]').bounding_box()
        print("[PASS] 手机端注册页正常显示:", mb)
        m.close()
        b.close()

    php('$m=new mysqli("127.0.0.1","YOUR_DB_NAME","YOUR_DB_PASSWORD","YOUR_DB_NAME");'
        '$m->query("DELETE FROM fa_sso_user WHERE username=\\"modal_reg_user\\"");'
        '$m->query("DELETE FROM fa_sso_verify_code WHERE target=\\"admin@example.com\\"");')
    print("测试账号已清理")


if __name__ == "__main__":
    main()
