# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Check that vector keeps controls reachable on narrow screens."""

from playwright.sync_api import Page, expect


def test_editor_and_link_wizard(page: Page, wiki) -> None:
    page.set_viewport_size({"width": 320, "height": 800})
    page.goto("/demo:start?do=login")
    page.locator("#dw__login input[name=u]").fill("bob")
    password = page.locator("#dw__login input[name=p]")
    password.fill(wiki.passwords["bob"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)
    page.goto("/demo:responsive?do=edit")
    expect(page.locator("#edit__summary")).to_be_visible()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    page.locator('#tool__bar button[title*="Internal"]').click()
    wizard = page.locator("#link__wiz")
    expect(wizard).to_be_visible()
    box = wizard.bounding_box()
    assert box and 0 <= box["x"] <= 320 - box["width"]
    page.keyboard.press("Escape")
    expect(wizard).to_be_hidden()
