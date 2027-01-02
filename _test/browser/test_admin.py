# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Exercise the bundled administration pages without saving any settings."""

from playwright.sync_api import Page, expect


def login_admin(page: Page, wiki) -> None:
    page.goto("/demo:start?do=login")
    page.locator("#dw__login input[name=u]").fill("alice")
    password = page.locator("#dw__login input[name=p]")
    password.fill(wiki.passwords["alice"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)


def assert_fits(page: Page) -> None:
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    assert page.locator("#dokuwiki__content").evaluate(
        "el => el.scrollWidth <= el.clientWidth"
    )


def test_admin_menu_and_settings(page: Page, wiki) -> None:
    login_admin(page, wiki)
    for rtl in (0, 1):
        page.set_viewport_size({"width": 320, "height": 700})
        page.goto(f"/demo:start?do=admin&labrtl={rtl}")
        tasks = page.locator(".ui-admin ul.admin_tasks")
        expect(tasks.first).to_be_visible()
        assert tasks.evaluate_all("""groups => groups.length === 2 &&
            groups[0].getBoundingClientRect().bottom <= groups[1].getBoundingClientRect().top
        """)
        version = page.locator("#admin__version")
        assert version.evaluate("""version => Array.from(
            version.parentElement.querySelectorAll('ul')
        ).every(list => list.getBoundingClientRect().bottom <= version.getBoundingClientRect().top)
        """)
        assert_fits(page)
        page.goto(f"/demo:start?do=admin&page=config&labrtl={rtl}")
        title = page.locator("#config___title")
        expect(title).to_be_visible()
        language = page.locator("#config___lang")
        expect(language.locator("..")).to_have_css(
            "background-color", "rgba(0, 0, 0, 0)"
        )
        expect(language).not_to_have_css("background-color", "rgba(0, 0, 0, 0)")
        for width in (320, 751, 769, 1024, 1280):
            page.set_viewport_size({"width": width, "height": 700})
            assert_fits(page)
            assert page.locator("#config__manager fieldset .table").evaluate_all(
                "tables => tables.every(el => el.scrollWidth <= el.clientWidth + 1)"
            )
        assert title.evaluate("""input => {
            const row = input.closest('tr');
            return row.querySelector('.label').offsetTop === row.querySelector('.value').offsetTop;
        }""")


def test_admin_panels(page: Page, wiki) -> None:
    login_admin(page, wiki)
    page.set_viewport_size({"width": 320, "height": 700})
    page.goto("/demo:start?do=admin&page=acl")
    tree = page.locator("#acl__tree").bounding_box()
    detail = page.locator("#acl__detail").bounding_box()
    assert tree and detail and tree["y"] + tree["height"] <= detail["y"]
    expect(page.locator("#acl__user input.edit")).to_be_visible()
    assert_fits(page)

    page.goto("/demo:start?do=admin&page=usermanager")
    users = page.locator("#user__manager .table").first
    expect(users.locator("tr.user_info").first).to_be_visible()
    assert users.evaluate("el => el.scrollWidth > el.clientWidth")
    expect(users).to_have_css("overflow-x", "auto")
    assert_fits(page)

    page.goto("/demo:start?do=admin&page=extension")
    extension = page.locator("#extension__list section.extension").first
    expect(extension.locator(".main")).to_be_visible()
    assert extension.evaluate(
        "el => el.querySelector('.main').clientWidth >= el.clientWidth * .8"
    )
    extension.locator("summary").press("Enter")
    expect(extension.locator("details dl")).to_be_visible()
    assert_fits(page)
