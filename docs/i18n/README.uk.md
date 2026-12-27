<div align="center">

# x0do.it

**Ваші проєкти. Ваш сайт. Ваш сервер.**

[English](../../README.md) · [Русский](README.ru.md) · [Українська](README.uk.md) · [Español](README.es.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [简体中文](README.zh-CN.md)

**[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0) [![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](../../LICENSE)

<img src="../screenshots/uk/portfolio.png" alt="x0do.it portfolio" width="100%" />

</div>

x0do.it — автономний рушій портфоліо й блогу на PHP та MySQL з інтерфейсом у стилі Material Design. Керуйте проєктами, галереями, публікаціями, коментарями, користувачами та оформленням через окрему панель.

## Можливості

- Портфоліо з категоріями й галереями; блог із вкладеними коментарями.
- Налаштування сайту, профілю, навичок, соцмереж і медіа.
- Launch Studio: перевірка БД до запису, помилки біля полів, попередній перегляд зображень.
- Окремий realtime-сервіс Socket.IO (`npm ci --omit=dev`, `npm start` у `core/config/server`, Node.js 20+).

| Launch Studio | Control panel |
| --- | --- |
| ![Launch Studio](../screenshots/uk/launch-studio.png) | ![Control panel](../screenshots/uk/control-panel.png) |
| Проєкти | Налаштування |
| ![Проєкти](../screenshots/uk/project.png) | ![Налаштування](../screenshots/uk/owner-settings.png) |

![Блог](../screenshots/uk/blog.png)

Інтерфейс доступний англійською, російською, українською, іспанською, німецькою, французькою та спрощеною китайською. Мову можна змінити в меню; збережений вміст не змінюється.

## Встановлення

Вимоги: PHP 8.1+ (mysqli, mbstring, fileinfo, JSON), MySQL 8+, Apache з mod_rewrite або еквівалентна конфігурація Nginx. PHP потребує права запису в `core/config/` та `uploads/`.

1. Завантажте інсталяційний ZIP зі сторінки стабільного випуску.
2. Розпакуйте в порожній корінь сайту. Закрийте прямий HTTP-доступ до `core/` і прихованих службових файлів.
3. Відкрийте `/install`, пройдіть Launch Studio та створіть власника.
4. Увійдіть до облікового запису й відкрийте `/cpanel`.

**[x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip)**

## Оновлення

Власник встановлює підписані пакети в розділі **Налаштування → Оновлення**. Потрібні cURL, Sodium, ZIP, Tokenizer і права запису. PHP CLI та cron не потрібні. Версія 0.2.0 додає підтримку зворотних міграцій без змін у поточній базі. Node.js оновлюється окремо.

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · У розділі **Налаштування → Переклади** власник може зберігати чернетки, публікувати переклади окремих полів і перевіряти їх після зміни оригіналу. Тестуйте попередні версії на окремій копії сайту. Стабільний канал їх не пропонує.

## Участь і ліцензія

Ліцензія дозволяє встановлення та налаштування власного сайту, зокрема професійного портфоліо. Перепродаж і незалежне поширення рушія потребують письмового дозволу. Усі завершені зміни рушія, включно зі змінами за допомогою ШІ, необхідно подати через PR протягом 14 днів або до розгортання зміненої версії, якщо це станеться раніше. Не додавайте секрети, налаштування та дані користувачів; про вразливості повідомляйте автору приватно. Достатньо подати PR, його прийняття не обов'язкове.

[LICENSE](../../LICENSE) · [Pull requests](https://github.com/x0doit/x0do.it/pulls) · [AGENTS.md](../../AGENTS.md)

Copyright © 2026 Daniel Chepela (x0doit).

> Юридично чинним є англійський текст ліцензії.
