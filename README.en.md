<div align="center">
  <img src="docs/logo.svg" width="92" height="92" alt="VNav">
  <h1>VNav</h1>
  <p><strong>An open-source start page that gets out of the way</strong><br>
  Your everyday sites on one screen. One PHP directory, one SQLite file — upload it and it runs.</p>
  <p>
    <img alt="Version" src="https://img.shields.io/badge/version-1.2.8-blue">
    <img alt="PHP" src="https://img.shields.io/badge/PHP-8.1%2B-777bb4">
    <img alt="SQLite" src="https://img.shields.io/badge/SQLite-single%20file-003b57">
    <img alt="Build step" src="https://img.shields.io/badge/build%20step-none-brightgreen">
    <a href="https://github.com/the-shop/mitnc"><img alt="License" src="https://img.shields.io/badge/License-MITNC--1.0-red"></a>
  </p>
  <p><a href="https://home.000018.xyz/"><strong>Live demo →</strong></a></p>
  <p><sub><a href="README.md">简体中文</a> · <strong>English</strong></sub></p>
</div>

No Docker, no MySQL, no Node — if PHP runs, this runs. A backup is one file: copy `data/home.db` away, copy it back on another machine.

<p align="center"><img src="docs/home-atlas.png" alt="VNav home page">
  <br>
  <sub>Default theme Atlas: groups on the left, cards on the right, four to a row</sub>
</p>

## Why

Commercial start pages are cluttered with ads and promotions; you click through to a screen of marketing before reaching anything useful. The open-source alternatives are not much better: most make you sign in, then add links one at a time, edit groups, fix the order — several pages of work for a small change. Some charge for it.

So this one was written around a single rule: **if it can be dragged, it should not be a form; if it takes one step, do not split it into three.** It was pleasant enough to use that it got open-sourced, and anyone can take it.

One more thing: a start page should stay a start page. Clocks and weather are one tap away on a phone; there is no reason to repeat them here. The page does one job — lay the links out, click one, leave.

## Features

- **Single-user or multi-user** — choose at install time, switch any time in the admin; no data is lost either way. See [Single-user and multi-user](#single-user-and-multi-user) below.
- **Paste to save** — copy a URL, press `Ctrl` + `V` on the home page: title, description and icon are fetched and stored for you, no admin form. If the server cannot reach a site, the icon is fetched by your own browser instead.
- **Drag to sort** — in edit mode, hold a card and drag it. Across groups, or onto a group name in the sidebar to move it whole. Release and it is saved.
- **Bulk actions** — tick several cards, then move them to a group, fetch icons, pull metadata or delete them in one go.
- **Preset data** — 11 groups and 73 well-known sites, ready the moment you install; one button clears them if you want your own.
- **Almost no external requests** — icons are cached locally and the search-engine logos and fonts are self-hosted, so the page loads no third-party resources and works offline (search aside). The one exception is a site your server cannot reach: that single icon is loaded from the source by your own browser.
- **One zip, three jobs** — the same archive is the installer, the upgrade package and the recovery package. Upload it in the admin to upgrade, and version rollback is allowed.
- **Light** — with 316 sites the first-paint HTML is 108 KB uncompressed, 16 KB gzipped. Rendered on the server, so it still browses with JavaScript disabled.
- **Safe by default** — login with captcha and lockout, per-user data isolation on every write endpoint, hop-by-hop redirect validation when fetching external URLs, and a full set of security headers.

## Single-user and multi-user

Same program. **You choose when installing**, and you can change it later under Mode in the admin — **nothing is deleted**.

### Single-user: just you

For a site you host yourself and want to open from any machine.

- **Everything is visible without signing in**: links, groups and layout are public; the page is complete on open.
- **Only you can sign in and change things**: sign-up is closed, and any other account already in the database is refused at login (the data stays; switch back to multi-user and it returns). Visitors can only read.
- **Hidden links**: a few links you would rather not show can be marked hidden while editing or pasting; only you see them once signed in.
- **Hidden groups**: hide a whole group from visitors with one click on the eye — in the home page sidebar while editing, or on the group row in the admin (open eye = visible, slashed eye = hidden). Every link inside goes with it; once signed in, hidden groups carry a crossed-out eye badge, and while editing the slashed-eye button plus a dashed outline.
- **One library only**: the sidebar no longer offers “site library / my library” — with one person there is only one library. Data lives in your account, and if that is still empty the site default is used, so an upgrade or a mode switch never leaves you staring at a blank page.
- The admin also hides Users and the library switcher — one person does not need them.

### Multi-user: shared with others (default)

Each account gets its own links, groups and appearance, fully separate — and **the site still works without signing in**:

- **Guests are first-class**: browse the default sites without an account, and add, delete or drag links and groups just like a signed-in user. That is what edit mode open to everyone means.
- **Guest changes stay local**: they are kept in that browser only (localStorage), never written to the server. Switch machine or browser and they are gone — the upside is trying out your own arrangement without signing up.
- **Import on sign-up**: once you register or sign in, the page offers to import the N links you saved as a guest into your account, after which they follow you across devices.

The hidden-link switch appears in single-user mode only; in multi-user mode each person's links are already private, so neither the home page nor the admin shows it.

## Interface

Two parallel design languages — not one layout with a different palette.

| Theme | Idea | Light / dark |
| :--- | :--- | :--- |
| **Atlas** (default) | Black on white, hairline rules, rounded corners, generous air | Light / dark / follow system |
| **Workbench** (Frame) | The whole app sits inside one rounded, bordered frame; top bar, sidebar and main area side by side | Light / dark |

Four layouts: cards, rows, compact, icons. Groups sit in a column on the left and can collapse into a 68px icon strip.

<p align="center"><img src="docs/home-menu.png" alt="Row layout">
  <br>
  <sub>Atlas · rows: links as one line of pills — the least vertical space</sub>
</p>

<br>

<p align="center"><img src="docs/home-compact.png" alt="Compact layout">
  <br>
  <sub>Atlas · compact: dense single-column rows, name followed by description</sub>
</p>

<br>

<p align="center"><img src="docs/home-frame.png" alt="Workbench theme">
  <br>
  <sub>Workbench: the app inside a frame, three panes side by side</sub>
</p>

## Install

### Requirements

| Item | Requirement |
| :--- | :--- |
| PHP | 8.1 or newer |
| Extensions | `pdo_sqlite` and `mbstring` are required; `curl` for fetching titles and icons |
| Database | None. Everything lives in one SQLite file |
| Hosting | Shared hosting, VPS, NAS, Raspberry Pi — anything with PHP |

```bash
php -m | grep -E 'pdo_sqlite|mbstring'
```

### Four steps

1. **Upload** — put the whole directory in your web root, or any subdirectory.
2. **Install** — open `install.php`, pick the interface language (Chinese / English), then single- or multi-user mode, a site title and an admin username and password. Both the mode and the language can be changed later in the admin.
3. **Tidy up** — delete `install.php` once installed.
4. **Fetch icons** — in the admin under Links, click “Refresh titles, descriptions and icons” once.

Fetching needs outbound access from PHP. Without it everything still works — just type titles and URLs by hand.

### Upgrade

No reinstall. The System upgrade page in the admin can upgrade online: click Check for updates to ask GitHub for the latest official release, then pick Upgrade now to download it and replace program files automatically. You can also leave the auto-check switch on, or upload a zip as before. Only program files are replaced, `data/` and `inc/config.php` are skipped, so links, groups and accounts are untouched. Upload the older zip to roll back.

### Run it locally

```bash
git clone https://github.com/izyw/VNav.git
cd VNav
php -S 127.0.0.1:8848 -t .
# open http://127.0.0.1:8848/install.php
```

Full Nginx / Apache configuration, permissions and the security checklist are in **[部署说明.md](部署说明.md)** (Chinese).

## FAQ

### Fetching fails with `unable to get local issuer certificate`

Missing CA bundle — nothing to do with the install. Download <https://curl.se/ca/cacert.pem> and point both `curl.cainfo` and `openssl.cafile` at it in `php.ini`.

### Many cards show only a letter block after installing

The preset data carries groups, titles, URLs and descriptions — not icons. Those are each site's favicon, trademarks belong to their owners, and they are not part of the archive. One click on “Refresh all” fetches them.

## Backup and migration

All data lives in `data/`: the SQLite database, the icon cache and sessions. Copy it away to back up, copy it back to migrate. No external service involved.

## Layout

```
VNav/
├── index.php        Home page, rendered on the server
├── login.php        Sign-in (captcha, lockout)
├── admin.php        Admin: links / groups / appearance / analytics / security / upgrade / changelog / guide
├── api.php          JSON write API
├── install.php      One-shot installer — delete it afterwards
├── inc/             Bootstrap, schema, fetching, compression, geo database, upgrades, seed data
├── inc/lang/en.php  Chinese → English dictionary for the interface
├── assets/          Plain CSS / JS, no build step, no framework
└── data/            SQLite database and icon cache (not in git)
```

## Docs

- **[部署说明.md](部署说明.md)** — upload, permissions, wizard, security checklist (Chinese)
- **[docs/设计说明.md](docs/设计说明.md)** — the reasoning behind each design decision, and the bugs met on the way (Chinese)

## License

Code is under the [MITNC-1.0 license](LICENSE) ([MIT + NO CLAUDE](https://github.com/the-shop/mitnc)): MIT-style terms for everyone except Anthropic, PBC and its affiliates, who are outside the grant. The license text is taken from [the-shop/mitnc](https://github.com/the-shop/mitnc) with only the copyright line changed to name this project's author. Site names and icons shown in the documentation belong to their respective owners and are used as examples only.
