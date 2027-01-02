# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Integration checks for styles loaded from DokuWiki's default template."""

import pytest
from playwright.sync_api import Page, expect


@pytest.mark.parametrize(("rtl", "side"), [(0, "left"), (1, "right")])
def test_image_detail(page: Page, rtl: int, side: str) -> None:
    page.goto(f"/_detail/demo:image.png?id=start&labrtl={rtl}")
    content = page.locator("#dokuwiki__detail div.content")
    image = content.locator("img.img_detail")
    metadata = content.locator("div.img_detail")
    expect(image).to_be_visible()
    expect(image).to_have_css("float", side)
    expect(metadata).to_have_css("float", side)
    expect(metadata.locator('a[data-wiki-id="demo:start"]')).to_be_visible()
    expect(metadata.locator('a[data-wiki-id="restricted:start"]')).to_have_count(0)


def test_media_tabs(page: Page) -> None:
    page.goto("/demo:start?do=media&ns=demo")
    tabs = page.locator("#mediamanager__page ul.tabs").first
    selected = tabs.locator("strong")
    search = tabs.locator('a[href*="tab_files=search"]')
    expect(selected).to_be_visible()
    expect(search).to_be_visible()
    label = search.inner_text()
    search.focus()
    expect(search).to_be_focused()
    expect(search).to_have_css(
        "background-color",
        selected.evaluate("el => getComputedStyle(el).backgroundColor"),
    )
    search.press("Enter")
    expect(selected).to_have_text(label)


@pytest.mark.parametrize("url", ["/demo:start?do=recent", "/demo:history?do=revisions"])
def test_change_sizes(page: Page, url: str) -> None:
    page.goto(url)
    size = page.locator("form.changes .sizechange.positive").first
    expect(size).to_be_visible()
    # Check that the core rule took effect without pinning a specific color.
    expect(size).not_to_have_css("background-color", "rgba(0, 0, 0, 0)")
