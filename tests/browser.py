"""Opens the pages in Chromium (desktop and phone), saves screenshots and fails on script errors."""
import os

from playwright.sync_api import sync_playwright

BASE = "http://127.0.0.1:8080"
errors = []
os.makedirs("screenshots", exist_ok=True)


def shoot(page, name, path, wait=4500, full=True):
    page.goto(BASE + path)
    page.wait_for_timeout(wait)
    # Scroll through, so that everything revealed on scroll is in the picture.
    page.evaluate("async () => { for (let y = 0; y < document.body.scrollHeight; y += 300) "
                  "{ scrollTo(0, y); await new Promise(r => setTimeout(r, 90)); } scrollTo(0, 0); }")
    page.wait_for_timeout(900)
    page.screenshot(path=f"screenshots/{name}.jpg", type="jpeg", quality=70, full_page=full)


with sync_playwright() as p:
    # Software WebGL, so the 3D hall can be drawn without a graphics card.
    browser = p.chromium.launch(args=["--use-angle=swiftshader", "--enable-unsafe-swiftshader"])
    for device, options in [("desktop", {"viewport": {"width": 1366, "height": 800}}), ("phone", p.devices["Pixel 7"])]:
        context = browser.new_context(**options)
        page = context.new_page()
        page.on("pageerror", lambda e: errors.append(f"{page.url}: {e}"))
        page.on("console", lambda m: errors.append(f"{page.url}: {m.text}") if m.type == "error" else None)
        for name, path in [("home", "/"), ("work", "/work"), ("articles", "/articles"),
                           ("article", "/articles/first-light"), ("about", "/about")]:
            shoot(page, f"{device}-{name}", path)
        page.goto(BASE + "/watch/v1?demo=1&from=first-light")
        try:
            page.wait_for_selector("[data-loading]", state="hidden", timeout=60000)
        except Exception:
            state = page.evaluate("() => JSON.stringify({percent: document.querySelector('[data-percent]').textContent,"
                                  " canvas: !!document.querySelector('[data-mount] canvas'),"
                                  " scripts: [...document.scripts].map(s => s.src)})")
            page.screenshot(path=f"screenshots/{device}-hall-stuck.jpg", type="jpeg", quality=60)
            raise SystemExit(f"the 3D hall never opened: {state}; errors: {errors}")
        if not page.is_visible("[data-hall3d]"):
            page.wait_for_timeout(1000)
            raise SystemExit(f"the 3D hall fell back to 2D: {errors}")
        # The intro may already be over on a slow machine, then the button is gone.
        page.eval_on_selector("[data-act=skip]", "button => button.click()")
        page.wait_for_timeout(8000)
        page.screenshot(path=f"screenshots/{device}-hall.jpg", type="jpeg", quality=70)
        page.click("[data-act=lights]")
        page.wait_for_timeout(5000)
        page.screenshot(path=f"screenshots/{device}-hall-lights.jpg", type="jpeg", quality=70)

        page.goto(BASE + "/admin/login")
        page.fill("input[name=email]", "admin@example.com")
        page.fill("input[name=password]", "correct-horse-battery")
        page.click("main button[type=submit]")
        page.wait_for_load_state()
        if page.url.rstrip("/").endswith("/admin"):
            shoot(page, f"{device}-admin-settings", "/admin/settings", wait=2000)
            shoot(page, f"{device}-admin-video", "/admin/videos/new", wait=1000)
            page.goto(BASE + "/admin/posts/new")
            editor = page.locator(".ProseMirror")
            editor.wait_for()
            editor.click()
            page.keyboard.type("متن آزمایشی ادیتور")
            page.click("[data-cmd=bold]")
            page.locator("[data-available] button").first.click()
            page.screenshot(path=f"screenshots/{device}-admin-post.jpg", type="jpeg", quality=70, full_page=True)
            body = page.input_value("input[name=body]")
            if "متن آزمایشی ادیتور" not in body:
                errors.append("editor did not fill the hidden field")
            page.evaluate("window.onbeforeunload = null")
        else:
            errors.append(f"{device}: admin login failed")
        context.close()

    # Browsers without 3D (or with reduced motion) get the 2D hall.
    context = browser.new_context(reduced_motion="reduce", viewport={"width": 1366, "height": 800})
    page = context.new_page()
    page.on("pageerror", lambda e: errors.append(f"{page.url}: {e}"))
    shoot(page, "desktop-hall-2d", "/watch/v1", wait=1500, full=False)
    context.close()
    browser.close()

if errors:
    raise SystemExit("\n".join(errors))
