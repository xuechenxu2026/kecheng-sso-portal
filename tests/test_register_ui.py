# -*- coding: utf-8 -*-
"""注册页前端交互实测（现行弹窗流程：主表单账号信息 + 弹窗邮箱验证码）"""

import hashlib
import subprocess

from playwright.sync_api import sync_playwright

PORTAL = "http://127.0.0.1:8088"
PHP = "E:/BtSoft/php/82/php.exe"
REDIS_CLI = "E:/BtSoft/redis/redis-cli.exe"
EMAIL = "admin@kechengdata.cn"
CODE_SQL = """
$m=new mysqli("127.0.0.1","127_0_0_11","GtJmPnpaeE","127_0_0_11");
$m->set_charset("utf8mb4");
$r=$m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@kechengdata.cn' AND scene='register' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo $r ? $r['code'] : '';
"""


def php(code):
    return subprocess.run([PHP, "-r", code], capture_output=True, text=True, encoding="utf-8").stdout.strip()


def reset():
    h = hashlib.md5(EMAIL.encode()).hexdigest()
    subprocess.run([REDIS_CLI, "del", "sso:verify:last:register:" + h], capture_output=True)
    php('$r=new Redis();$r->connect("127.0.0.1",6379,0);'
        'foreach($r->keys("sso:fail:*") as $k){$r->del($k);} '
        'foreach($r->keys("sso:verify:*") as $k){$r->del($k);}')
    php('$m=new mysqli("127.0.0.1","127_0_0_11","GtJmPnpaeE","127_0_0_11");'
        '$m->query("DELETE FROM fa_sso_user WHERE username=\\"ui_reg_user\\"");'
        '$m->query("DELETE FROM fa_sso_user WHERE email=\\"' + EMAIL + '\\"");'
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
        assert pg.locator("input#email").count() == 0, "主表单仍有邮箱字段"
        assert pg.locator("input#code").count() == 0, "主表单仍有验证码字段"
        print("[PASS] 注册页正常显示，主表单无邮箱/验证码字段")

        # 主表单只填账号信息
        pg.fill("input#username", "ui_reg_user")
        pg.fill("input#nickname", "UI注册")
        pg.fill("input#password", "PassWord123")
        pg.fill("input#confirm", "PassWord123")

        # 点击注册，弹出邮箱验证框
        pg.click('button[type="submit"]')
        pg.wait_for_selector('[data-testid="modal-email"]', timeout=15000)
        print("[PASS] 点击注册后弹出邮箱验证框")

        # 弹窗内填邮箱并获取验证码
        pg.fill('[data-testid="modal-email"]', EMAIL)
        pg.get_by_role("button", name="获取验证码").click()
        pg.wait_for_function(
            "document.querySelector('.ant-modal-body')?.innerText.includes('已发送')",
            timeout=20000,
        )
        code = php(CODE_SQL)
        print("[INFO] 验证码:", code)
        print("[PASS] 邮箱验证码发送成功" if code else "[FAIL] 未取得验证码")

        # 弹窗内填验证码完成注册
        pg.fill('[data-testid="modal-code"]', code)
        pg.get_by_role("button", name="确认注册").click()
        pg.wait_for_url("**/login*", timeout=20000)
        print("[PASS] 注册成功并跳转登录页")
        print("[PASS] 无 JS 错误" if not errs else "[FAIL] JS 错误: " + str(errs))

        # 手机端布局
        m = b.new_context(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        mp = m.new_page()
        mp.goto(PORTAL + "/register")
        mp.wait_for_selector("input#username", timeout=15000)
        print("[PASS] 手机端注册页正常显示")
        m.close()
        b.close()

    php('$m=new mysqli("127.0.0.1","127_0_0_11","GtJmPnpaeE","127_0_0_11");'
        '$m->query("DELETE FROM fa_sso_user WHERE username=\\"ui_reg_user\\"");'
        '$m->query("DELETE FROM fa_sso_verify_code WHERE target=\\"' + EMAIL + '\\"");')
    print("测试账号已清理")


if __name__ == "__main__":
    main()
