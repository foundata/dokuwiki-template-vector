# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Regression check for the WRAP column layout next to the contents list."""

from playwright.sync_api import Page, expect


def test_wrap_columns_beside_contents(page: Page) -> None:
    page.set_viewport_size({"width": 1280, "height": 900})
    page.goto("/demo:start")
    toc = page.locator("#dw__toc")
    expect(toc).to_be_visible()

    # Reproduce WRAP's two half-width floats without installing the plugin.
    toc.evaluate("""toc => toc.insertAdjacentHTML('afterend', `
        <div class="group plugin_wrap">
          <div class="wrap_column wrap_half plugin_wrap"
               style="float:left;width:48%;margin-right:4%">First</div>
          <div class="wrap_column wrap_half plugin_wrap"
               style="float:left;width:48%">Second</div>
        </div>`)""")
    columns = page.locator("#dw__toc + .plugin_wrap > .wrap_column")
    first = columns.first.bounding_box()
    second = columns.last.bounding_box()
    contents = toc.bounding_box()
    assert first and second and contents
    assert first["y"] == second["y"]
    assert first["x"] < second["x"]
    assert second["x"] + second["width"] <= contents["x"]
    assert first["y"] < contents["y"] + contents["height"]
