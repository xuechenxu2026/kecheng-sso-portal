# -*- coding: utf-8 -*-
"""可道云接入场景回归：业务退出不清理门户登录态，再次访问需人工确认。"""

import sys
from playwright.sync_api import sync_playwright

PORTAL = "http://127.0.0.1:8088"
KOD = "http://127.0.0.14"
USERNAME = "confirm_tester"
PASSWORD = "Test@123456"

results = []


def record(name, passed, detail=""):
    results.append((name, bool(passed), detail))
    print("[{}] {} {}".format("PASS" if passed else "FAIL", name, detail), flush=True)


def main():
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        ctx = browser.new_context(ignore_https_errors=True)
        page = ctx.new_page()

        # 1. 从可道云登录入口跳门户
        page.goto(KOD + "/sso.php?action=login")
        page.wait_for_url("**/login?*", timeout=20000)
        page.wait_for_selector("input#username", timeout=15000)
        page.fill("input#username", USERNAME)
        page.fill("input#password", PASSWORD)
        page.click('button[type="submit"]')
        page.wait_for_url(KOD + "/", timeout=25000)
        record("可道云首次登录成功进入网盘首页", "文件" in page.content() or "kodbox" in page.content().lower(), page.url)

        # 2. 可道云业务退出：只清本站会话，门户会话必须保留
        page.goto(KOD + "/sso.php?action=logout")
        page.wait_for_timeout(1500)
        session = page.request.get(PORTAL + "/api/oauth/session").json()["data"]
        record("可道云业务退出后门户登录态保留", session.get("logged_in") is True, str(session.get("logged_in")))

        # 3. 退出后再次访问业务系统，应进入人工确认页
        page.goto(KOD + "/sso.php?action=login")
        page.wait_for_url("**/confirm?*", timeout=20000)
        page.wait_for_selector('[data-testid="confirm-login-btn"]', timeout=15000)
        body = page.content()
        record("可道云重新访问展示人工确认页", "登录前，请确认身份" in body, page.url)
        record("确认页显示真实业务系统名称", "科城网盘" in body, "名称来自实际认证请求")

        # 3. 确认后回到可道云
        page.click('[data-testid="confirm-login-btn"]')
        page.wait_for_url(KOD + "/", timeout=25000)
        record("确认后回到可道云文件管理界面", "文件" in page.content() or "kodbox" in page.content().lower(), page.url)

        # 4. 业务退出入口只清本站，不动门户
        page.goto(KOD + "/sso.php?action=logout")
        page.wait_for_timeout(1500)
        session = page.request.get(PORTAL + "/api/oauth/session").json()["data"]
        record("可道云业务退出后门户会话仍在", session.get("logged_in") is True, str(session.get("logged_in")))

        # 5. 退出后再次进入不应静默登录
        page.goto(KOD + "/sso.php?action=login")
        page.wait_for_url("**/confirm?*", timeout=20000)
        record("可道云退出后再次访问仍需人工确认", "登录前，请确认身份" in page.content(), page.url)

        browser.close()

    passed = sum(1 for r in results if r[1])
    print("\n===== 可道云回归：{}/{} 通过 =====".format(passed, len(results)))
    return 0 if passed == len(results) else 1


if __name__ == "__main__":
    sys.exit(main())
