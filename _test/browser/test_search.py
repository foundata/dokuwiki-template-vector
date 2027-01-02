# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Search results and the page name suggestions served by DokuWiki."""

import pytest
from playwright.sync_api import Page, expect


def test_search_results_and_filters(page: Page) -> None:
    for rtl in (0, 1):
        page.set_viewport_size({"width": 320, "height": 700})
        page.goto(f"/demo:start?do=search&q=demo&labrtl={rtl}")
        hits = page.locator(".search_quickhits")
        expect(hits.locator("a").first).to_be_visible()
        assert hits.evaluate("""ul => [...ul.children].every(
            item => item.clientWidth > ul.clientWidth * 0.8
        )""")
        expect(page.locator(".search_results .snippet").first).to_be_visible()
        hits.locator("a").first.evaluate("a => a.textContent = 'namespace:'.repeat(30)")
        assert hits.evaluate("ul => ul.scrollWidth <= ul.clientWidth")
        page.locator(".toggleAssistant").click()
        page.locator(".advancedOptions .current").first.click()
        expect(page.locator(".advancedOptions .open ul")).to_be_in_viewport()
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        page.locator(".toggleAssistant").click()
        page.set_viewport_size({"width": 1280, "height": 800})
        assert hits.evaluate(
            "ul => ul.firstElementChild.clientWidth < ul.clientWidth / 2"
        )


@pytest.mark.parametrize(("width", "rtl"), [(320, 0), (320, 1), (1280, 0)])
def test_search_suggestions(page: Page, width: int, rtl: int) -> None:
    page.set_viewport_size({"width": width, "height": 700})
    page.goto(f"/demo:start?labrtl={rtl}")
    if width == 320:
        page.locator(".mobile-search").click()
    field = page.locator("#qsearch__in")
    field.press_sequentially("demo")
    popup = page.locator("#qsearch__out")
    first = popup.locator("a").first
    expect(first).to_be_in_viewport()
    expect(first).to_contain_text("(demo)")
    assert first.evaluate("a => a.offsetHeight >= 24")
    assert popup.evaluate("el => el.scrollWidth <= el.clientWidth")
    target = first.evaluate("a => a.href")
    # Tab past the submit controls to the first suggestion.
    for _ in range(3):
        page.keyboard.press("Tab")
        if first.evaluate("a => a === document.activeElement"):
            break
    expect(first).to_be_focused()
    page.keyboard.press("Enter")
    page.wait_for_url(target)
