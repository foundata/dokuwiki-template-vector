# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Exercise the editor in a disposable wiki."""

import pytest
from playwright.sync_api import Page, expect


def edit(page: Page, wiki, name: str, rtl: int) -> None:
    page.set_viewport_size({"width": 320, "height": 700})
    page.goto("/demo:start?do=login")
    page.locator("#dw__login input[name=u]").fill("bob")
    password = page.locator("#dw__login input[name=p]")
    password.fill(wiki.passwords["bob"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)
    page.goto(f"/demo:{name}?do=edit&labrtl={rtl}")


@pytest.mark.parametrize("rtl", [0, 1])
def test_toolbar_and_preview(page: Page, wiki, rtl: int) -> None:
    edit(page, wiki, f"toolbar{rtl}", rtl)
    content = page.locator("#dokuwiki__content")
    toolbar = page.locator("#tool__bar")
    smileys = toolbar.locator('img[src*="/smiley.png"]').first
    smileys.click()
    chooser = page.locator("div.picker:not(.a11y)").first
    expect(chooser).to_be_visible()
    button = chooser.locator("button").first
    expect(button).to_have_css("min-height", "32px")
    assert chooser.evaluate(
        "e => e.getBoundingClientRect().left >= 0 && e.getBoundingClientRect().right <= innerWidth"
    )
    button.press("Enter")
    expect(page.locator("#wiki__text")).not_to_have_value("")
    page.locator("#wiki__text").fill("**Preview sample**")
    page.locator("#edit__summary").fill("Check layout")
    for width in (320, 751, 1280, 375):
        page.set_viewport_size({"width": width, "height": 700})
        assert content.evaluate("e => e.scrollWidth <= e.clientWidth")
        assert page.locator("#wiki__editbar").evaluate(
            "e => e.scrollWidth <= e.clientWidth"
        )
    page.locator("#edbtn__preview").click()
    expect(page.locator("div.preview strong").first).to_have_text("Preview sample")
    expect(page.locator("#edit__summary")).to_have_value("Check layout")
    page.once("dialog", lambda dialog: dialog.accept())
    page.locator('#dw__editform [name="do[cancel]"]').click()


def test_conflict_controls(page: Page, wiki) -> None:
    edit(page, wiki, "conflict", 0)
    page.locator("#wiki__text").fill("First version")
    page.locator("#edbtn__save").click()
    expect(page.locator("#dokuwiki__content")).to_contain_text("First version")
    page.goto("/demo:conflict?do=edit")
    page.locator("#wiki__text").fill("Second version")
    # Simulate an edit started before the first save without a timing race.
    page.locator("#dw__editform input[name=date]").evaluate("e => e.value = 1")
    page.locator("#edbtn__save").click()
    expect(page.locator(".mode_conflict table.diff")).to_be_visible()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    expect(page.locator('#dw__editform [name="do[save]"]')).to_be_visible()
    page.locator('#dw__editform [name="do[cancel]"]').click()
    expect(page.locator("#dokuwiki__content")).to_contain_text("First version")


def test_read_only_source(page: Page) -> None:
    page.set_viewport_size({"width": 320, "height": 700})
    page.goto("/demo:start?do=edit")
    source = page.locator("#wiki__text")
    expect(source).to_have_js_property("readOnly", True)
    expect(source).to_be_enabled()
    expect(source).to_have_css("cursor", "text")
    source.select_text()
    assert source.evaluate("e => e.selectionEnd > e.selectionStart")
