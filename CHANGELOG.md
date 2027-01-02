# Changelog

<!--
SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
SPDX-License-Identifier: GPL-2.0-only
-->

Notable, user-facing changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Releases use the DokuWiki date format (`YYYY-MM-DD`).


## [Unreleased]

- Nothing worth mentioning right now.


## [2027-01-02]

### Added

- On small screens, search and available editing actions have dedicated buttons.
- Keyboard users can jump to the article or navigation.
- Each namespace can have its own logo. Thanks to
  [RJWoodhead](https://github.com/foundata/dokuwiki-template-monobook/pull/21)
  for the proposal.
- Add custom footer content with `conf/footer.html`. Thanks to
  [camlafit](https://github.com/foundata/dokuwiki-template-monobook/pull/20)
  for the suggestion.
- Added informal (`hu`) and formal (`hu-formal`) Hungarian translations by
  [smileyhead](https://github.com/foundata/dokuwiki-template-vector/pull/79).
- Navigation can use the nearest readable page in the current namespace
  or a parent. Thanks to
  [brians1196](https://github.com/foundata/dokuwiki-template-monobook/issues/8)
  for the suggestion.
- Custom tabs can use translated labels and page links with the Translation
  plugin. Thanks to
  [retostauss](https://github.com/foundata/dokuwiki-template-vector/issues/14)
  for the suggestion.

### Changed

- Long navigation labels wrap. Shift+Tab at the start of the mobile menu
  returns focus to the button that opened it.
- Media search and image insertion controls are easier to use on phones.
- The editor fits the article width and has larger toolbar buttons on phones.
- On narrow screens, administration tasks, configuration fields, access
  controls and extension details stack vertically.
- Matching page names wrap into fewer columns on narrow screens. Search
  suggestions have larger links and wrap long names.
- The mobile menu slides over the full article width and keeps page actions
  grouped in tabs.
- Use DokuWiki's styles for links, forms, dialogs, media, image details, tabs,
  the table of contents and revision lists. Changes in page size are
  highlighted.
- Site styles can override responsive rules with the same media query.
- The table of contents moves above narrow articles and supports keyboard
  navigation.
- Pages and the media manager use the HTML5 doctype. Editing no longer
  forces Internet Explorer 7 emulation.
- Clarified the Tools settings in English, French, Korean and Simplified
  Chinese. Thanks to
  [araname](https://github.com/foundata/dokuwiki-template-monobook/pull/4)
  for the suggestion.

### Fixed

- Keep WRAP columns together beside the table of contents
  ([#82](https://github.com/foundata/dokuwiki-template-vector/issues/82)).
- Wide images, tables and long links stay within the article.
- Printed articles wrap long code lines and scale images to the page.
- Media panels stack on narrow screens. Image details fit the viewport.
- Account forms, subscriptions, the editor and its link wizard fit narrow
  screens.
- Indexmenu lists no longer inherit the table of contents border and background.
- External audio, video and PDF links show the correct icons in both text
  directions.
- Disabled controls look distinct from read-only and editable fields.


## [2026-12-31]

### Changed

- The optional donation button now requires your own URL in `vector_donate_url`.
- The mobile menu supports plugin actions and search suggestions. Thanks to
  [Andreas Gohr](https://github.com/foundata/dokuwiki-template-vector/pull/61)
  for the original mobile menu.
- [nerun](https://github.com/foundata/dokuwiki-template-vector/pull/76) updated
  the Brazilian Portuguese translation.

### Fixed

- Signing out works on DokuWiki Librarian and Mort. Thanks to
  [jheim2](https://github.com/foundata/dokuwiki-template-vector/pull/69).
- Page actions wrap instead of covering other tabs on narrow desktops.
- On phones, images fit the article and wide tables scroll independently.
- The printable view loads `user/print.css`, hides the mobile menu and logo,
  and uses the full page width in both text directions.
- Disabling exports no longer hides unrelated page actions. Source links keep
  the selected revision.
- Bookcreator actions work in the page menu. Thanks to
  [Klap-in](https://github.com/foundata/dokuwiki-template-vector/issues/64) and
  [eduardomozart](https://github.com/foundata/dokuwiki-template-vector/pull/66).
- Translated sidebars and image references respect page permissions.
- The Translation plugin shows the current language again, so visitors can
  open the language dropdown in the sidebar.
- Template assets load on Apache 2.4 without `mod_access_compat`.

[unreleased]: https://github.com/foundata/dokuwiki-template-vector/compare/2027-01-02...HEAD
[2027-01-02]: https://github.com/foundata/dokuwiki-template-vector/releases/tag/2027-01-02
[2026-12-31]: https://github.com/foundata/dokuwiki-template-vector/releases/tag/2026-12-31
