# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Check the Media Manager search controls in both layouts."""

import pytest
from playwright.sync_api import Page, expect


@pytest.mark.parametrize("rtl", [0, 1])
def test_media_search(page: Page, rtl: int) -> None:
    page.set_viewport_size({"width": 320, "height": 640})
    for url in (
        "/demo:start?do=media&ns=demo&tab_files=search",
        "/lib/exe/mediamanager.php?ns=demo",
    ):
        page.goto(f"{url}&labrtl={rtl}")
        form = page.locator("#dw__mediasearch")
        query = form.locator("input[name=q]")
        submit = form.locator("button")
        query.fill("image")
        field, action = query.bounding_box(), submit.bounding_box()
        assert field and action
        assert abs(field["y"] + field["height"] - action["y"] - action["height"]) <= 2
        assert action["height"] >= 30
        assert form.evaluate("el => el.scrollWidth <= el.clientWidth")
        submit.press("Enter")
        expect(page.locator("a.image.thumb, a.select.mf_png").first).to_be_visible()
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
