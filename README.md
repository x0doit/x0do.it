<div align="center">

<img src="design/x0doit/img/favicon.svg" width="64" height="64" alt="x0do.it logo" />

# x0do.it

**Your work. Your website. Your infrastructure.**

A self-hosted portfolio and publishing engine built with PHP, MySQL, and a Material-inspired interface.

[![GitHub stars](https://img.shields.io/github/stars/x0doit/x0do.it?style=for-the-badge&logo=github&color=8152a3)](https://github.com/x0doit/x0do.it/stargazers)
[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge&logo=github)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0)
[![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8%2B-4479a1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Node.js](https://img.shields.io/badge/Node.js-20%2B-339933?style=for-the-badge&logo=node.js&logoColor=white)](https://nodejs.org/)

[English](README.md) · [Русский](docs/i18n/README.ru.md) · [Українська](docs/i18n/README.uk.md) · [Español](docs/i18n/README.es.md) · [Deutsch](docs/i18n/README.de.md) · [Français](docs/i18n/README.fr.md) · [简体中文](docs/i18n/README.zh-CN.md)

**[Download 0.2.0](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0)** · [Installation](#quick-start) · [Contributing](#contribute) · [License](LICENSE)

Created by **[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

<img src="docs/screenshots/en/portfolio.png" width="100%" alt="x0do.it portfolio home with expressive typography and a configurable accent palette" />

</div>

## Overview

x0do.it brings a personal portfolio, blog, accounts, comments and a dedicated control panel into one installable application. It runs on your own server, keeps content in your database, and stores uploaded media locally.

| Area | What you get |
| :--- | :--- |
| Portfolio | Project categories, cover images, screenshot carousels and project detail pages |
| Publishing | Blog posts, nested comments, editing and moderation |
| Design | Responsive layouts, Material-inspired controls, light/dark/system appearance, theme accents and subtle motion |
| Ownership | Owner-only site and profile settings, editable skills, socials and media |
| Administration | Content, user, message and comment management |
| Installation | Launch Studio with database preflight, field validation and media previews |
| Languages | English, Russian, Ukrainian, Spanish, German, French and Simplified Chinese, with [site content translations](docs/content-translations.md) |
| Updates | Signed engine packages, one-click installation and file rollback |

## Gallery

<table>
  <tr>
    <td width="50%"><a href="docs/screenshots/en/launch-studio.png"><img src="docs/screenshots/en/launch-studio.png" alt="Launch Studio setup wizard" /></a><br/><b>Launch Studio</b> · Guided or quick installation</td>
    <td width="50%"><a href="docs/screenshots/en/control-panel.png"><img src="docs/screenshots/en/control-panel.png" alt="Control panel overview" /></a><br/><b>Control panel</b> · Site health and content</td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/en/project.png"><img src="docs/screenshots/en/project.png" alt="Project details and screenshot gallery" /></a><br/><b>Project pages</b> · Technology, details and media</td>
    <td><a href="docs/screenshots/en/owner-settings.png"><img src="docs/screenshots/en/owner-settings.png" alt="Owner settings in the control panel" /></a><br/><b>Owner settings</b> · Centralized customization</td>
  </tr>
  <tr>
    <td colspan="2"><a href="docs/screenshots/en/blog.png"><img src="docs/screenshots/en/blog.png" alt="Blog with an article preview and category search" width="100%" /></a><br/><b>Blog</b> · Publishing and discussion</td>
  </tr>
</table>

<sub>Screenshots from an isolated demo installation. Each README language has its own gallery. Change the interface language from the menu without losing your scroll position; saved content is preserved.</sub>

## Quick start

### Requirements

- PHP 8.1+ with mysqli, mbstring, fileinfo and JSON.
- MySQL 8.0+ (the release is tested with MySQL 8).
- Apache with mod_rewrite, or equivalent Nginx routing and access rules.
- PHP write access to `core/config/` and the media directory `uploads/`.
- Node.js 20+ for the optional realtime service.
- cURL, Sodium, ZIP, Tokenizer and writable engine files for updates. No PHP CLI is required by Update Engine 2.1.

### Install

1. Download [x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip).
2. Extract its contents into an empty website document root.
3. Configure your web server to route application requests to `index.php` and installation requests to `install.php`. Deny direct HTTP access to `core/` and private dotfiles. Apache rules are included.
4. Open `/install` and follow Launch Studio. Choose guided setup or quick launch.
5. Sign in with the owner account you created. Visit `/cpanel` to manage the site.

No preconfigured accounts or production database are included.

## Architecture

```mermaid
flowchart LR
    Browser["Browser"] --> Engine["PHP engine"]
    Engine --> DB[("MySQL")]
    Engine --> Media["Local uploads"]
    Engine --> Theme["Templates and assets"]
    Studio["Launch Studio"] --> Engine
    Panel["Control panel"] --> Engine
    Browser <-->|Realtime| Socket["Socket.IO"]
    Socket --> DB
    Channel["Signed release channel"] --> Panel
```

```text
core/
  admin/       Content and account actions
  config/      Runtime bootstrap and realtime service
  cpanel/      Control panel data and rendering
  install/     Launch Studio and database schema
  modules/     Public site routes
  update/      Package verification and rollback
design/
  x0doit/      Public website theme
  cpanel/      Control panel
  install/     Launch Studio
  i18n/        Interface translations
```

### Realtime

Run the separate Socket.IO service after installing the site:

```bash
cd core/config/server
npm ci --omit=dev
npm start
```

For deployment, configure the public host, allowed origins and port using the service's environment variables, and serve realtime traffic over HTTPS when the site uses HTTPS.

### Updates

The primary owner can install signed packages from **Settings → Updates**. No GitHub token, PHP CLI or cron job is required. Update Engine 2.1 supports versioned, reversible database migrations. All 0.2.0 release candidates can upgrade directly to 0.2.0 without a schema change. Node.js is managed separately.

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · In **Settings → Translations**, the primary owner can save drafts, publish individual fields and review translations when the original changes. Test release candidates on an isolated copy. Stable sites do not receive previews by default.

> [!NOTE]
> The public delivery channel at `updates.x0do.it` is active. Update Engine 2.1 validates the candidate in a separate browser-driven HTTP request and rolls back an interrupted or failed update. Installations predating 0.2 require a one-time controlled base upgrade because their original updater cannot replace its own bootstrap.

Back up your database and media together before upgrading a production installation.

## Contribute

The project welcomes fixes, features, accessibility improvements and translations.

1. Fork the official repository on GitHub and create a focused branch.
2. Change the engine, retaining its attribution and license.
3. Verify your changes on a separate installation.
4. Open a [pull request](https://github.com/x0doit/x0do.it/pulls) with a clear description and test results.

**Upstream contribution is a condition of the license**, including AI-assisted changes. Submit completed engine modifications within the deadline in [section 3 of the license](LICENSE), before deploying them if deployment occurs earlier. Acceptance of your PR is not required. Keep site data, credentials and private configuration out of submissions. For security-sensitive changes, contact the author privately first.

Automated contributors should also read [AGENTS.md](AGENTS.md).

## License

Licensed under the [x0do.it Source-Available License 1.0](LICENSE).

Free to install, run and customize for your own website, including a professional portfolio. Engine resale, independent redistribution and competing hosted-engine services require written permission, subject to GitHub's terms and applicable law. Engine modifications must be shared upstream as specified in the license.

Copyright © 2026 **Daniel Chepela (x0doit)**. All rights reserved except those expressly granted. Third-party components retain their respective licenses.
