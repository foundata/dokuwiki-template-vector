# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Test navigation with the keyboard and unusually long labels."""

import re

import pytest
from playwright.sync_api import Page, expect


def test_navigation_shortcuts(page: Page) -> None:
    page.set_viewport_size({"width": 1024, "height": 700})
    page.goto("/demo:start")
    expect(page.get_by_role("contentinfo")).to_have_count(1)
    article = page.locator("#content")
    before = article.bounding_box()
    jump = page.locator(".vector-skip-nav")
    jump.focus()
    expect(jump).to_be_in_viewport()
    assert article.bounding_box() == before
    jump.press("Enter")
    navigation = page.locator("#vector-navigation")
    expect(navigation).to_be_focused()
    expect(navigation).to_have_accessible_name(re.compile("navigation", re.IGNORECASE))
    page.keyboard.press("Tab")
    expect(navigation.locator(":focus")).to_have_count(1)


def test_backwards_from_mobile_menu(page: Page) -> None:
    page.set_viewport_size({"width": 320, "height": 700})
    page.emulate_media(reduced_motion="reduce")
    page.goto("/demo:start")
    toggle = page.locator(".mobile-hamburger")
    for opener in (toggle, page.locator(".mobile-search")):
        opener.press("Enter")
        if opener is toggle:
            page.keyboard.press("Tab")
        expect(page.locator("#qsearch__in")).to_be_focused()
        page.keyboard.press("Shift+Tab")
        expect(opener).to_be_focused()
        expect(toggle).to_have_attribute("aria-expanded", "false")
        assert opener.evaluate("e => parseFloat(getComputedStyle(e).outlineWidth) >= 2")
    toggle.focus()
    page.set_viewport_size({"width": 1024, "height": 700})
    expect(page.locator("#p-logo a")).to_be_focused()


@pytest.mark.parametrize("rtl", [0, 1])
def test_long_navigation_labels(page: Page, rtl: int) -> None:
    page.emulate_media(reduced_motion="reduce")
    page.goto(f"/demo:start?labrtl={rtl}")
    for selector in (
        "#p-personal li a",
        ".vectorTabs li a span",
        "#panel .portal li a",
    ):
        page.locator(selector).first.evaluate(
            "e => e.textContent = 'longlabel'.repeat(16)"
        )
    for width in (320, 769, 1280):
        page.set_viewport_size({"width": width, "height": 700})
        if width == 320:
            page.locator(".mobile-hamburger").click()
        else:
            expect(page.locator(".mobile-hamburger")).to_be_hidden()
            assert page.evaluate("""() => {
                const article = document.querySelector('#content').getBoundingClientRect();
                const sidebar = document.querySelector('#panel').getBoundingClientRect();
                const footer = document.querySelector('#footer').getBoundingClientRect();
                return article.bottom <= footer.top + 1 &&
                    (sidebar.right <= article.left + 1 || sidebar.left >= article.right - 1);
            }""")
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        assert page.locator("#p-personal, .vectorTabs").evaluate_all(
            "groups => groups.every(e => e.scrollWidth <= e.clientWidth + 1)"
        )
