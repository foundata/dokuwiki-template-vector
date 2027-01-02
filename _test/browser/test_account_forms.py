# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Check account forms at narrow and desktop widths."""

import pytest
from playwright.sync_api import Page, expect


def check_form(page: Page, selector: str) -> None:
    fieldset = page.locator(f"{selector} fieldset").first
    expect(fieldset).to_be_visible()
    for width in (320, 375, 480, 1280):
        page.set_viewport_size({"width": width, "height": 800})
        assert page.evaluate("document.documentElement.scrollWidth") <= width
        assert fieldset.evaluate(
            """el => {
                const rect = el.getBoundingClientRect();
                return rect.left >= 0 && rect.right <= window.innerWidth;
            }"""
        )
    # Keep the classic desktop measure even when the article is much wider.
    assert fieldset.evaluate("el => getComputedStyle(el).width") == "400px"


@pytest.mark.parametrize(
    ("action", "selector"),
    [
        ("login", "#dw__login"),
        ("register", "#dw__register"),
        ("resendpwd", "#dw__resendpwd"),
    ],
)
def test_guest_form(page: Page, action: str, selector: str) -> None:
    page.goto(f"/demo:start?do={action}")
    check_form(page, selector)


def test_edit_profile(page: Page, wiki) -> None:
    page.set_viewport_size({"width": 320, "height": 800})
    page.goto("/demo:start?do=login")
    user = page.locator("#dw__login input[name=u]")
    password = page.locator("#dw__login input[name=p]")
    user.fill("bob")
    user.press("Tab")
    expect(password).to_be_focused()
    password.fill(wiki.passwords["bob"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)
    page.goto("/demo:start?do=profile")
    # DokuWiki reuses the registration form for profile changes.
    check_form(page, "#dw__register")
