# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Check page actions while DokuWiki has a draft for the current editor."""

from playwright.sync_api import Page, expect


def test_draft_replaces_edit_once(page: Page, wiki) -> None:
    page.goto("/demo:long?do=login")
    page.locator("#dw__login input[name=u]").fill("alice")
    password = page.locator("#dw__login input[name=p]")
    password.fill(wiki.passwords["alice"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)

    # Keep the preview open so leaving the editor cannot discard the draft.
    editor = page.context.new_page()
    editor.goto("/demo:long?do=edit")
    editor.locator("#wiki__text").fill("Unsaved draft")
    editor.locator("#edbtn__preview").click()
    expect(editor.locator(".preview").first).to_be_visible()

    page.goto("/demo:long")
    actions = page.locator("#p-views")
    for selector, label in (
        ("#ca-edit", "Edit draft"),
        ("#ca-history", "Old revisions"),
    ):
        link = actions.locator(f"{selector} a")
        expect(link).to_be_visible()
        expect(link).to_have_text(label, use_inner_text=True)
        expect(actions.get_by_role("link", name=label)).to_have_count(1)

    editor.once("dialog", lambda dialog: dialog.accept())
    editor.locator('#dw__editform [name="do[cancel]"]').click()
    expect(editor.locator("#ca-edit a")).to_have_text("Edit this page")
