# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Check that vector keeps controls reachable on narrow screens."""

from playwright.sync_api import Page, expect


def open_editor(page: Page, wiki, name: str) -> None:
    page.set_viewport_size({"width": 320, "height": 800})
    page.goto("/demo:start?do=login")
    page.locator("#dw__login input[name=u]").fill("bob")
    password = page.locator("#dw__login input[name=p]")
    password.fill(wiki.passwords["bob"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)
    page.goto(f"/demo:{name}?do=edit")


def test_editor_and_link_wizard(page: Page, wiki) -> None:
    open_editor(page, wiki, "responsive")
    expect(page.locator("#edit__summary")).to_be_visible()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    page.locator('#tool__bar button[title*="Internal"]').click()
    wizard = page.locator("#link__wiz")
    expect(wizard).to_be_visible()
    box = wizard.bounding_box()
    assert box and 0 <= box["x"] <= 320 - box["width"]
    page.keyboard.press("Escape")
    expect(wizard).to_be_hidden()


def test_contents_toggle(page: Page) -> None:
    for rtl, side in ((0, "right"), (1, "left")):
        page.set_viewport_size({"width": 1280, "height": 800})
        page.goto(f"/demo:start?labrtl={rtl}")
        toc = page.locator("#dw__toc")
        expect(toc).to_have_css("float", side)
        page.set_viewport_size({"width": 320, "height": 800})
        expect(toc).to_have_css("float", "none")
        toggle = toc.get_by_role("button")
        link = toc.locator("a").first
        expect(link).to_be_visible()
        toggle.press("Enter")
        expect(link).to_be_hidden()
        expect(toggle).to_have_attribute("aria-expanded", "false")
        toggle.press("Space")
        expect(link).to_be_visible()
        expect(toggle).to_have_attribute("aria-expanded", "true")


def test_media_panels(page: Page) -> None:
    page.set_viewport_size({"width": 320, "height": 800})
    page.goto("/demo:start?do=media&ns=demo")
    manager = page.locator("#mediamanager__page")
    manager.locator("a.image.thumb").first.press("Enter")
    expect(manager.locator(".file .panelHeader")).to_contain_text("image.png")
    handles = manager.locator(".ui-resizable-handle")
    for width in (320, 751, 1280, 375):
        page.set_viewport_size({"width": width, "height": 800})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        if width == 1280:
            expect(handles.first).to_be_visible()
        else:
            expect(handles.first).to_be_hidden()
            expect(manager.locator(".filelist")).to_have_css("float", "none")


def test_narrow_image_detail(page: Page) -> None:
    page.set_viewport_size({"width": 320, "height": 800})
    for rtl in (0, 1):
        page.goto(f"/_detail/demo:image.png?id=start&labrtl={rtl}")
        image = page.locator("#dokuwiki__detail img.img_detail")
        expect(image).to_be_visible()
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        assert image.evaluate(
            "img => Math.abs(img.width * img.naturalHeight / img.naturalWidth - img.height) <= 1"
        )


def test_insert_media(page: Page, wiki) -> None:
    open_editor(page, wiki, "insert")
    with page.expect_popup() as popup:
        page.locator('#tool__bar button[title*="Add Images"]').click()
    picker = popup.value
    search = picker.locator("input[name=q]")
    search.fill("image")
    search.press("Enter")
    expect(picker.locator("a.mf_pdf")).to_have_count(0)
    # Firefox can close the popup before Playwright finishes the Insert click.
    picker.locator("#media__keepopen").check()
    picker.locator("a.mf_png").click()
    insert = picker.locator("#media__sendbtn")
    expect(insert).to_be_in_viewport()
    insert.click()
    assert "demo:image.png" in page.locator("#wiki__text").input_value()
    picker.close()
    page.once("dialog", lambda dialog: dialog.accept())
    page.locator('#dw__editform [name="do[cancel]"]').click()


def test_skip_links_and_menu_focus(page: Page) -> None:
    page.set_viewport_size({"width": 751, "height": 800})
    page.goto("/demo:start")
    page.keyboard.press("Tab")
    content = page.locator('a[href="#dokuwiki__content"]').first
    expect(content).to_be_focused()
    page.keyboard.press("Enter")
    expect(page.locator("#dokuwiki__content")).to_be_focused()

    page.locator(".vector-skip-nav").press("Enter")
    navigation = page.locator("#vector-navigation")
    expect(navigation).to_be_focused()
    page.keyboard.press("Tab")
    expect(navigation.locator(":focus")).to_have_count(1)
    page.set_viewport_size({"width": 750, "height": 800})
    expect(page.locator("#vector-mobile-header .mobile-hamburger")).to_be_focused()
    expect(navigation).to_be_hidden()


def test_wide_article_content(page: Page) -> None:
    page.goto("/demo:start")
    # Stress the desktop gutter with content wider than the fixture article.
    page.locator("#dokuwiki__content").evaluate("""article => {
        article.querySelector('img.mediacenter').width = 1600;
        article.querySelector('div.table table').style.width = '1600px';
        article.querySelector('a.urlextern').textContent = 'a'.repeat(200);
    }""")
    for width in (320, 750, 751, 1280):
        page.set_viewport_size({"width": width, "height": 800})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        table = page.locator("#bodyContent div.table").first
        assert table.evaluate("el => el.scrollWidth > el.clientWidth")
        expect(table).to_have_css("overflow-x", "auto")


def test_narrow_media_picker(page: Page) -> None:
    # Firefox can stall when Playwright resizes a window opened by the toolbar.
    page.set_viewport_size({"width": 320, "height": 800})
    page.goto("/lib/exe/mediamanager.php?ns=demo")
    tree = page.locator("#mediamgr__aside")
    files = page.locator("#mediamgr__content")
    expect(files.locator("a.mf_png")).to_be_visible()
    above = tree.bounding_box()
    below = files.bounding_box()
    assert above and below and above["y"] + above["height"] <= below["y"]
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")


def test_print_wraps_code_and_wide_content(page: Page) -> None:
    page.set_viewport_size({"width": 320, "height": 800})
    for media, url in (("print", "/demo:start"), ("screen", "/demo:start?vecdo=print")):
        page.emulate_media(media=media)
        page.goto(url)
        expect(page.locator("#vector-navigation")).to_be_hidden()
        expect(page.locator("#dokuwiki__content pre").first).to_have_css(
            "white-space", "pre-wrap"
        )
        link = page.locator("#dokuwiki__content a.urlextern").first
        assert link.evaluate("""el =>
            getComputedStyle(el, '::after').content.includes(el.getAttribute('href'))
        """)
        expect(page.locator("#dw__toc")).to_be_hidden()
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")


def test_media_panels_after_drag(page: Page) -> None:
    for rtl in (0, 1):
        page.set_viewport_size({"width": 1280, "height": 800})
        page.goto(f"/demo:start?do=media&ns=demo&labrtl={rtl}")
        manager = page.locator("#mediamanager__page")
        files = manager.locator(".panel.filelist")
        handle = files.locator(".ui-resizable-handle")
        expect(handle).to_be_visible()
        grip = handle.bounding_box()
        before = files.bounding_box()
        assert grip and before
        x = grip["x"] + grip["width"] / 2
        y = grip["y"] + grip["height"] / 2
        page.mouse.move(x, y)
        page.mouse.down()
        page.mouse.move(x + (-34 if rtl else 34), y, steps=6)
        page.mouse.up()
        after = files.bounding_box()
        assert after and after["width"] > before["width"]

        page.set_viewport_size({"width": 861, "height": 800})
        page.wait_for_function(
            """() => {
            const panels = document.querySelectorAll('#mediamanager__page > .panel');
            return panels.length === 3 && Array.from(panels).every(
                panel => panel.offsetTop === panels[0].offsetTop
            );
        }""",
            timeout=5000,
        )


def test_mobile_menu_overlays_article(page: Page) -> None:
    page.emulate_media(reduced_motion="reduce")
    for width, rtl in ((320, 0), (750, 1)):
        page.set_viewport_size({"width": width, "height": 640})
        page.goto(f"/demo:start?labrtl={rtl}")
        article = page.locator("#content")
        before = article.bounding_box()
        page.locator(".mobile-hamburger").click()
        assert article.bounding_box() == before
        menu = page.locator("#vector-navigation")
        assert menu.evaluate("el => el.getAnimations().length") == 0
        bounds = menu.bounding_box()
        logo = page.locator("#p-logo a").bounding_box()
        assert bounds and logo and bounds["width"] == width
        assert logo["x"] > 0 and logo["x"] + logo["width"] < width
        assert logo["y"] > 0 and logo["y"] + logo["height"] < bounds["y"]
        expect(menu.locator("#ca-nstab-main")).to_have_css("border-top-style", "solid")
        expect(menu.locator("#ca-talk")).to_be_in_viewport()
        assert menu.evaluate("el => el.scrollWidth <= el.clientWidth")


def test_printable_page_reclaims_sidebar_space(page: Page) -> None:
    page.set_viewport_size({"width": 1280, "height": 800})
    for rtl in (0, 1):
        page.goto(f"/demo:start?vecdo=print&labrtl={rtl}")
        expect(page.locator("#panel")).to_be_hidden()
        width = page.locator("#content").evaluate(
            "el => el.getBoundingClientRect().width"
        )
        assert (
            width
            >= page.locator("#page-container").evaluate("el => el.clientWidth") - 1
        )
