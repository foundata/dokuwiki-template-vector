# Developing and releasing vector

<!--
SPDX-FileCopyrightText: foundata GmbH <https://foundata.com>
SPDX-License-Identifier: GPL-2.0-only
-->

A vector release uses one date for all of the following.

- The `date` in [template.info.txt](./template.info.txt), the
  [VERSION](./VERSION) file and the [changelog](./CHANGELOG.md) heading
- The annotated Git tag `YYYY-MM-DD` and GitHub release `vector YYYY-MM-DD`
- The installable `dokuwiki-template-vector-YYYY-MM-DD.zip` and the
  `lastupdate` field on
  [DokuWiki.org](https://www.dokuwiki.org/template:vector)

Use Git,
[releasing 8.1.0](https://github.com/foundata/releasing/blob/v8.1.0/docs/dokuwiki.md)
and disposable installations of DokuWiki Mort and Librarian. You can install the
release tool separately with `uv tool install releasing==8.1.0`. Publishing
requires push access, an authenticated GitHub CLI (`gh`) and permission to edit
the template page.

Run the commands in one shell from a clean `master` checkout. Stop if a command
fails. Keep the tested ZIP and its `artifacts.json` together outside the
checkout. If the commit changes, build and test again in a fresh directory.

## Template design<a id="design"></a>

Keep the desktop appearance of
[MediaWiki's Vector 2010](https://en.wikipedia.org/wiki/DokuWiki?useskin=vector),
including the sidebar, tabs and search controls. Adapt the layout for small
screens and keyboard use. Preserve configuration keys, HTML IDs used by plugins,
site overrides in `user/` and the style settings in `conf/tpl/vector/style.ini`.

Follow DokuWiki's starter and default templates for integration. Prefer the
installed DokuWiki component styles where they work on both supported releases.
Keep vector's layout and visual details in its own stylesheets. Use native
browser features and DokuWiki's existing asset pipeline. The template must
remain independently installable without new dependencies or a build step.

## Run regression tests<a id="regression"></a>

Use Linux with rootless Podman or Docker and Python 3.12 or newer.
Install [dokuwiki-testing](https://github.com/foundata/dokuwiki-testing)
with uv and run the checks from this extension's root.

```sh
uv tool install --python 3.12 dokuwiki-testing==1.0.0
dokuwiki-testing install-browser chromium
dokuwiki-testing test . \
  --dokuwiki 2026-07-14d --php 8.2 --output ../results-mort
dokuwiki-testing test . \
  --dokuwiki 2025-05-14b --php 8.4 --output ../results-librarian
```

GitHub Actions runs each stage separately. To repeat one job, add
`--check syntax` or `--check browser` to the test command.
Use `--engine docker` to match the hosted runner. On browser failures,
the workflow keeps screenshots for seven days and leaves logs private.

The runner uses a fresh wiki per command. Use trusted checkouts because
project browser tests run on the host. Review narrow layout and keyboard
observations in each output directory. Add `--screenshots` to capture
18 views at six widths. A screenshot difference alone does not fail a test.
Keep release ZIP installation and upgrade checks separate.

## Prepare and test<a id="prepare"></a>

1. **Choose the release date.** Review the unreleased changes. Replace the
   placeholder with a date later than the current template date.

   ```sh
   version="<CHANGEME YYYY-MM-DD>"
   release config check
   release changelog check
   release changelog show Unreleased
   release version bump "${version}"
   release changelog release "${version}"
   release version check --expect "${version}"
   release changelog show "${version}"
   git diff --check
   git diff
   ```

2. **Commit the reviewed files and build once.** The build reads the commit.
   Check that the ZIP contains the template under `vector/`, including the
   `.htaccess` files and the [customization examples](./user/) with their
   `.dist` suffixes.

   ```sh
   git add template.info.txt VERSION CHANGELOG.md
   git commit -m "release: prepare ${version}"
   revision="$(git rev-parse HEAD)"
   dist="../vector-${version}-${revision}"
   release build --out "${dist}" --expect "${version}"
   release artifacts verify "${dist}/artifacts.json"
   ```

3. **Test both DokuWiki releases.** The release tool checks package consistency.
   Run PHP lint and DokuWiki's coding standard checks against the committed
   checkout. Review any new diagnostics.

   Use the Extension Manager to install the ZIP on a fresh wiki and to upgrade a
   copy of the previous release. Before upgrading, add
   [site customizations](./README) such as `user/screen.css` and
   `user/tabs.php`. Verify that the upgrade preserves these files byte for byte
   and that the template still uses them.

   Select vector in Configuration Manager. Check the installed date and test
   sign-out, image details and print styles. Disable exports and check that
   other page actions still work. As a reader without edit access, open an old
   revision and check that Show source displays that revision.

   Try plugin actions and search suggestions in the navigation menu on a small
   screen. Compare narrow and wide layouts on a right-to-left page. With the
   optional translation plugin, check which sidebar a visitor and an editor can
   read. Enable `vector_donate` and verify that the donation button appears only
   when `vector_donate_url` is set.

## Publish and verify<a id="publish"></a>

1. **Publish the tested commit and files.** Use the same manifest to bind the
   tag to the tested revision and upload the verified ZIP. A dry run may still
   contact GitHub.

   ```sh
   release artifacts verify "${dist}/artifacts.json"
   release tag create "${version}" --manifest "${dist}/artifacts.json"
   release push "${version}"
   release forge release-create "${version}" --manifest "${dist}/artifacts.json"
   ```

2. **Check the public download.** Wait for both checks to pass. Copy the printed
   `lastupdate` and `downloadurl` into the template page in one edit. Update the
   compatibility list and version history with the releases you tested.

   ```sh
   release verify "${dist}/artifacts.json" --version "${version}"
   release status "${version}" --manifest "${dist}/artifacts.json"
   ```

If interrupted, recover `version` and `revision` from the saved manifest and set
`dist` to its directory. Check `release status` before retrying any step. Once
published, use a later date for corrections.
