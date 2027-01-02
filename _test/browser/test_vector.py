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


def test_mobile_search(page: Page) -> None:
    page.set_viewport_size({"width": 320, "height": 520})
    page.goto("/demo:start")
    expect(page.locator("#ca-edit")).to_have_class(re.compile(r"\bsource\b"))
    expect(page.locator(".mobile-edit")).to_have_count(0)
    search = page.locator(".mobile-search")
    field = page.locator("#qsearch__in")
    expect(search).to_have_attribute("accesskey", "f")
    search.press("Enter")
    expect(field).to_be_focused()
    expect(field).to_be_in_viewport()
    page.keyboard.press("Escape")
    expect(search).to_be_focused()
    expect(page.locator("#vector-navigation")).to_be_hidden()
    search.click()
    field.fill("sentence")
    field.press("Enter")
    expect(page.locator("main.mode_search")).to_be_visible()


def test_mobile_editor_shortcut(page: Page, wiki) -> None:
    page.set_viewport_size({"width": 320, "height": 640})
    page.goto("/demo:start?do=login")
    page.locator("#dw__login input[name=u]").fill("bob")
    password = page.locator("#dw__login input[name=p]")
    password.fill(wiki.passwords["bob"])
    password.press("Enter")
    expect(page.locator("#dw__login")).to_have_count(0)

    edit = page.locator(".mobile-edit")
    for path in ("/demo:missing", "/demo:start?labrtl=1", "/demo:start"):
        page.goto(path)
        tab = page.locator("#ca-edit a")
        expect(edit).to_be_visible()
        expect(edit).to_have_attribute("href", tab.get_attribute("href"))
        expect(edit).to_have_accessible_name(tab.text_content().strip())
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        page.locator(".mobile-hamburger").click()
        expect(tab).to_be_visible()
        edit.focus()
        expect(page.locator("#vector-navigation")).to_be_hidden()
    edit.click()
    expect(page.locator("#wiki__text")).to_be_visible()
    expect(edit).to_have_count(0)


def test_search_focus_across_breakpoint(page: Page) -> None:
    page.set_viewport_size({"width": 751, "height": 640})
    page.goto("/demo:start")
    field = page.locator("#qsearch__in")
    field.fill("sentence")
    page.set_viewport_size({"width": 750, "height": 640})
    expect(page.locator(".mobile-hamburger")).to_be_focused()
    page.locator(".mobile-search").click()
    expect(field).to_be_focused()
    page.set_viewport_size({"width": 751, "height": 640})
    expect(field).to_be_focused()
    expect(field).to_have_attribute("accesskey", "f")
    expect(field).to_have_value("sentence")
    expect(page.locator("#right-navigation #p-search")).to_be_visible()
