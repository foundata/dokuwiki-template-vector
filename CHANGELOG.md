# Changelog

<!--
SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
SPDX-License-Identifier: GPL-2.0-only
-->

Notable, user-facing changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Releases use the DokuWiki date format (`YYYY-MM-DD`).


## [Unreleased]

### Changed

- The optional donation button now requires your own URL in `vector_donate_url`.
- On small screens, plugin actions and search suggestions work in the navigation
  menu.

### Fixed

- Signing out works on DokuWiki Librarian and Mort.
- Page actions wrap instead of covering other tabs on narrow desktops.
- On phones, images fit the article and wide tables scroll independently.
- The printable view hides the mobile menu and logo.
- Disabling exports no longer hides unrelated page actions. Source links keep
  the selected revision.
- Translated sidebars and image references respect page permissions.
- The Translation plugin shows the current language again, so visitors can
  open the language dropdown in the sidebar.
- Template assets load on Apache 2.4 without `mod_access_compat`.
