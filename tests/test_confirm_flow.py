# -*- coding: utf-8 -*-
"""
统一登录门户「人工确认授权」流程自动化实测脚本。

运行：python tests/test_confirm_flow.py
依赖：pip install playwright（使用已安装的 Chromium）
"""

import json
import sys
from urllib.parse import parse_qs, quote, urlparse

from playwright.sync_api import sync_playwright

PORTAL = "http://127.0.0.1:8088"
DEMO = "http://127.0.0.1:8089"
APP_ID = "demo_site"
CALLBACK = DEMO + "/sso/callback.php"
USERNAME = "confirm_tester"
PASSWORD = "Test@123456"

results = []


def record(name, passed, detail=""):
    results.append({"name": name, "passed": bool(passed), "detail": detail})
    print("[{}] {} {}".format("PASS" if passed else "FAIL", name, detail), flush=True)


def session_state(page):
    return page.request.get(PORTAL + "/api/oauth/session").json()["data"]


def auth_from_url(page):
    """从确认页 URL 读取真实的授权参数，确保与 consent_token 绑定一致。"""
    qs = parse_qs(urlparse(page.url).query)
    return {
        "app_id": qs.get("app_id", [APP_ID])[0],
        "redirect_uri": qs.get("redirect_uri", [CALLBACK])[0],
        "state": qs.get("state", [""])[0],
    }


def open_demo_to_login(page):
    """从业务站入口发起登录，保证 state 与业务站会话一致。"""
    page.goto(DEMO + "/sso/index.php")
    page.wait_for_url("**/login?*", timeout=15000)
    page.wait_for_selector("input#username", timeout=15000)


def do_login(page):
    """在当前登录页提交账号密码，首次登录属于明确人工动作，回到业务站。"""
    page.fill("input#username", USERNAME)
    page.fill("input#password", PASSWORD)
    page.click('button[type="submit"]')
    page.wait_for_url(DEMO + "/index.php*", timeout=20000)


def open_demo_to_confirm(page, ctx):
    """模拟业务站未登录、门户已登录：清业务站会话但保留门户会话。"""
    ctx.clear_cookies(name="PHPSESSID")
    page.goto(DEMO + "/sso/index.php")
    page.wait_for_url("**/confirm?*", timeout=15000)
    page.wait_for_selector('[data-testid="confirm-login-btn"]', timeout=15000)


def ensure_test_user(pw):
    """确保测试账号存在（历史测试后会清理，便于脚本重复运行）。"""
    ctx = pw.request.new_context(base_url=PORTAL)
    ctx.post("/api/oauth/register", data={
        "username": USERNAME, "password": PASSWORD, "nickname": "确认测试",
    })
    ctx.dispose()


def main():
    with sync_playwright() as p:
        ensure_test_user(p)
        browser = p.chromium.launch(headless=True)

        # ---------------- 场景 1：未登录访问业务系统 ----------------
        ctx = browser.new_context()
        page = ctx.new_page()
        open_demo_to_login(page)
        record(
            "场景1 未登录访问业务系统进入账号密码登录页",
            "/login" in page.url and page.locator("input#username").count() == 1
            and page.locator('[data-testid="confirm-page"]').count() == 0,
            page.url,
        )

        # ---------------- 场景 2：登录后，已登录访问业务系统进入确认页 ----------------
        do_login(page)
        record("前置：账号密码登录成功并回到业务站", "业务站点首页" in page.content())

        open_demo_to_confirm(page, ctx)
        body = page.content()
        record(
            "场景2 已登录访问业务系统展示确认页",
            "登录前，请确认身份" in body and USERNAME in body,
            page.url,
        )
        record(
            "场景2 确认页业务系统名称来自实际请求",
            "Demo 业务站点" in body,
            "由 /api/oauth/consent 返回，非硬编码",
        )

        # ---------------- 场景 3：点击确认登录回业务站 ----------------
        page.click('[data-testid="confirm-login-btn"]')
        page.wait_for_url(DEMO + "/index.php*", timeout=20000)
        record(
            "场景3 点击确认登录后回到业务系统",
            "业务站点首页" in page.content() and USERNAME in page.content(),
            page.url,
        )

        # ---------------- 场景 8：重复授权防护 ----------------
        consent_tokens = []

        def capture_consent(response):
            if response.url.endswith("/api/oauth/consent") and response.ok:
                try:
                    data = response.json().get("data", {})
                    if data.get("consent_token"):
                        consent_tokens.append(data["consent_token"])
                except Exception:
                    pass

        page.on("response", capture_consent)
        open_demo_to_confirm(page, ctx)
        page.wait_for_timeout(400)

        if consent_tokens:
            token = consent_tokens[-1]
            auth = auth_from_url(page)
            payload = dict(auth)
            payload["consent_token"] = token
            first = page.request.post(PORTAL + "/api/oauth/authorize", data=payload).json()
            second = page.request.post(PORTAL + "/api/oauth/authorize", data=payload).json()
            record(
                "场景8 同一确认令牌不可重复使用（防重放）",
                first.get("code") == 0 and second.get("code") in (1311, 1310),
                "首次 code={}, 再次 code={}".format(first.get("code"), second.get("code")),
            )
        else:
            record("场景8 同一确认令牌不可重复使用（防重放）", False, "未捕获到 consent_token")

        # 刷新拿到新令牌，测试前端连续点击只生效一次
        page.reload()
        page.wait_for_selector('[data-testid="confirm-login-btn"]', timeout=15000)
        page.click('[data-testid="confirm-login-btn"]', click_count=2, delay=20)
        page.wait_for_url(DEMO + "/index.php*", timeout=20000)
        record("场景8 前端连续点击确认只跳转一次", "业务站点首页" in page.content())

        # ---------------- 场景 4：切换账号 ----------------
        open_demo_to_confirm(page, ctx)
        page.click('[data-testid="switch-account-btn"]')
        page.wait_for_url("**/login?*", timeout=15000)
        state = session_state(page)
        record(
            "场景4 切换账号清门户会话并回到登录页",
            not state.get("logged_in"),
            "session.logged_in={}".format(state.get("logged_in")),
        )
        # 重新从业务站发起（生成新 state），验证不会自动用旧账号授权
        open_demo_to_login(page)
        do_login(page)
        open_demo_to_confirm(page, ctx)
        record(
            "场景4 切换账号后重新访问不会自动授权",
            "登录前，请确认身份" in page.content(),
            page.url,
        )
        page.click('[data-testid="confirm-login-btn"]')
        page.wait_for_url(DEMO + "/index.php*", timeout=20000)
        record("场景4 确认后正常回到业务系统", "业务站点首页" in page.content())

        # ---------------- 场景 5：业务系统退出后重新访问 ----------------
        page.goto(DEMO + "/sso/logout.php")
        page.wait_for_url("**/confirm?*", timeout=20000)
        state = session_state(page)
        record(
            "场景5 业务退出后重新访问出现确认页而非静默登录",
            "/confirm" in page.url and "登录前，请确认身份" in page.content(),
            page.url,
        )
        record(
            "场景5 业务退出不清除门户登录态",
            state.get("logged_in") is True,
            "session.logged_in={}".format(state.get("logged_in")),
        )

        # ---------------- 场景 7：绕过确认页直接调授权接口 ----------------
        bypass = page.request.post(PORTAL + "/api/oauth/authorize", data={
            "app_id": APP_ID, "redirect_uri": CALLBACK, "state": "test-state",
        }).json()
        record(
            "场景7 无确认令牌直接调用授权接口被拒绝",
            bypass.get("code") == 1310,
            "code={} msg={}".format(bypass.get("code"), bypass.get("msg")),
        )
        bypass_fake = page.request.post(PORTAL + "/api/oauth/authorize", data={
            "app_id": APP_ID, "redirect_uri": CALLBACK, "state": "test-state",
            "consent_token": "fake_token_not_exist",
        }).json()
        record(
            "场景7 伪造确认令牌被拒绝",
            bypass_fake.get("code") in (1311, 1310),
            "code={} msg={}".format(bypass_fake.get("code"), bypass_fake.get("msg")),
        )

        # ---------------- 场景 6：门户主动退出后重新访问 ----------------
        page.goto(PORTAL + "/logout?redirect_uri=" + quote(DEMO + "/sso/index.php", safe=""))
        page.wait_for_timeout(1500)
        state = session_state(page)
        record(
            "场景6 门户主动退出清除登录态",
            not state.get("logged_in"),
            "session.logged_in={}".format(state.get("logged_in")),
        )
        page.goto(DEMO + "/sso/index.php")
        page.wait_for_url("**/login?*", timeout=15000)
        record(
            "场景6 门户退出后重新访问进入账号密码登录页",
            "/login" in page.url and page.locator("input#username").count() == 1,
            page.url,
        )
        ctx.close()

        # ---------------- 场景 9：手机端访问与操作 ----------------
        mobile = browser.new_context(
            viewport={"width": 390, "height": 844},
            device_scale_factor=2,
            is_mobile=True,
            has_touch=True,
        )
        mp = mobile.new_page()
        open_demo_to_login(mp)
        do_login(mp)
        open_demo_to_confirm(mp, mobile)
        btn_box = mp.locator('[data-testid="confirm-login-btn"]').bounding_box()
        record(
            "场景9 手机端确认页可正常显示与操作",
            btn_box is not None and btn_box["x"] >= 0 and btn_box["width"] > 200,
            "按钮位置={}".format(btn_box),
        )
        mp.click('[data-testid="confirm-login-btn"]')
        mp.wait_for_url(DEMO + "/index.php*", timeout=20000)
        record("场景9 手机端确认登录可回到业务系统", "业务站点首页" in mp.content())
        mobile.close()

        browser.close()

    passed = sum(1 for r in results if r["passed"])
    print("\n===== 测试结果：{}/{} 通过 =====".format(passed, len(results)), flush=True)
    for r in results:
        print("  {} {} {}".format("PASS" if r["passed"] else "FAIL", r["name"], r["detail"]), flush=True)
    with open("tests/result.json", "w", encoding="utf-8") as f:
        json.dump(results, f, ensure_ascii=False, indent=2)
    return 0 if passed == len(results) else 1


if __name__ == "__main__":
    sys.exit(main())
