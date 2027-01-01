# SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
# SPDX-License-Identifier: GPL-2.0-only
"""Browser regression tests for the vector template's mobile menu and tabs."""

import re

from playwright.sync_api import Locator, Page, expect

SELECTED = re.compile(r"\bselected\b")


def article_heading(page: Page) -> Locator:
    return page.get_by_role("heading", name="Elements", exact=True)


def test_mobile_menu_works_with_the_keyboard(page: Page) -> None:
    page.set_viewport_size({"width": 375, "height": 800})
    page.goto("/demo:start")
    navigation = page.locator("#vector-navigation")
    toggle = page.locator("button[aria-controls='vector-navigation']")
    expect(navigation).to_be_hidden()
    expect(toggle).to_have_attribute("aria-expanded", "false")

    toggle.press("Enter")
    expect(navigation).to_be_focused()
    expect(toggle).to_have_attribute("aria-expanded", "true")

    page.keyboard.press("Tab")
    expect(navigation.locator(":focus")).to_have_count(1)
    page.keyboard.press("Escape")
    expect(navigation).to_be_hidden()
    expect(toggle).to_be_focused()
    expect(toggle).to_have_attribute("aria-expanded", "false")

    # A menu closed on a phone must not stay hidden after rotating or resizing.
    page.set_viewport_size({"width": 1280, "height": 900})
    expect(navigation).to_be_visible()
    expect(toggle).to_be_hidden()


def test_guest_switches_between_source_and_read_tabs(page: Page) -> None:
    page.goto("/demo:start")
    read = page.locator("#ca-view")
    expect(read).to_have_class(SELECTED)

    page.locator("#ca-edit a").click()
    source = page.locator("#wiki__text")
    expect(source).to_be_visible()
    expect(source).not_to_be_editable()
    expect(read).not_to_have_class(SELECTED)

    read.locator("a").click()
    expect(article_heading(page)).to_be_visible()
    expect(read).to_have_class(SELECTED)


def test_discussion_tab_leads_to_talk_page_and_back(page: Page) -> None:
    page.goto("/demo:start")
    article, discussion = page.locator("#ca-nstab-main"), page.locator("#ca-talk")

    discussion.locator("a").click()
    expect(page).to_have_url(re.compile(r"/talk:demo:start$"))
    expect(discussion).to_have_class(SELECTED)
    expect(article).not_to_have_class(SELECTED)

    article.locator("a").click()
    expect(page).to_have_url(re.compile(r"/demo:start$"))
    expect(article_heading(page)).to_be_visible()
