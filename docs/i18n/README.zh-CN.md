<div align="center">

# x0do.it

**你的作品，你的网站，你的基础设施。**

[English](../../README.md) · [Русский](README.ru.md) · [Українська](README.uk.md) · [Español](README.es.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [简体中文](README.zh-CN.md)

**[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0) [![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](../../LICENSE)

<img src="../screenshots/zh-CN/portfolio.png" alt="x0do.it portfolio" width="100%" />

</div>

x0do.it 是基于 PHP 和 MySQL 的自托管作品集与博客引擎，界面采用 Material Design 风格。通过独立管理后台管理项目、图片库、文章、评论、用户和网站外观。

## 功能

- 支持项目分类、图片库以及带嵌套评论的博客。
- 管理站点、个人资料、技能、社交链接和媒体。
- Launch Studio：写入前检查数据库连接、字段错误提示、图片预览。
- 独立 Socket.IO 实时服务（在 `core/config/server` 中运行 `npm ci --omit=dev` 和 `npm start`，需要 Node.js 20+）。

| Launch Studio | Control panel |
| --- | --- |
| ![Launch Studio](../screenshots/zh-CN/launch-studio.png) | ![Control panel](../screenshots/zh-CN/control-panel.png) |
| 项目 | 设置 |
| ![项目](../screenshots/zh-CN/project.png) | ![设置](../screenshots/zh-CN/owner-settings.png) |

![博客](../screenshots/zh-CN/blog.png)

界面支持英语、俄语、乌克兰语、西班牙语、德语、法语和简体中文。可在菜单中切换语言，已保存的内容保持不变。

## 安装

环境要求：PHP 8.1+（mysqli、mbstring、fileinfo、JSON）、MySQL 8+、启用 mod_rewrite 的 Apache 或等效的 Nginx 配置。PHP 需要对 `core/config/` 和 `uploads/` 具有写入权限。

1. 从正式版发布页面下载 ZIP 安装包。
2. 解压到空的网站根目录。禁止直接通过 HTTP 访问 `core/` 和私有隐藏文件。
3. 打开 `/install`，完成 Launch Studio 并创建所有者账号。
4. 登录后打开 `/cpanel` 管理网站。

**[x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip)**

## 更新

网站所有者可以在设置中安装已签名的更新包。需要 cURL、Sodium、ZIP、Tokenizer 和写入权限，无需 PHP CLI 或 cron。0.2.0 版本支持可回滚的迁移，本次更新不会更改现有数据库。Node.js 需单独更新。

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · 站点所有者可以保存翻译草稿、按字段发布译文，并在原文变更后复核翻译。请在独立的站点副本上测试预发布版本。稳定通道不提供预发布版本。

## 贡献与许可证

许可证允许安装和定制自己的站点，包括职业作品集。转售和独立分发引擎需要书面许可。所有已完成的引擎修改（包括 AI 辅助修改）必须在 14 天内或部署修改版本之前提交 PR，以较早者为准。不得提交密钥、私有配置或用户数据；安全漏洞请私下向作者报告。PR 无需被接受或合并。

[LICENSE](../../LICENSE) · [Pull requests](https://github.com/x0doit/x0do.it/pulls) · [AGENTS.md](../../AGENTS.md)

Copyright © 2026 Daniel Chepela (x0doit).

> 以英文许可证正文为准。
