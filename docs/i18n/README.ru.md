<div align="center">

# x0do.it

**Ваши проекты. Ваш сайт. Ваш сервер.**

[English](../../README.md) · [Русский](README.ru.md) · [Українська](README.uk.md) · [Español](README.es.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [简体中文](README.zh-CN.md)

**[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0) [![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](../../LICENSE)

<img src="../screenshots/ru/portfolio.png" alt="x0do.it portfolio" width="100%" />

</div>

x0do.it — автономный движок портфолио и блога на PHP и MySQL с интерфейсом в духе Material Design. Управляйте проектами, галереями, публикациями, комментариями, пользователями и оформлением из отдельной панели.

## Возможности

- Портфолио с категориями и галереями; блог с древовидными комментариями.
- Настройки сайта, профиля, навыков, соцсетей и медиа.
- Launch Studio: проверка БД до записи, ошибки у полей, предпросмотр изображений.
- Отдельный realtime-сервис Socket.IO (`npm ci --omit=dev` и `npm start` в `core/config/server`, Node.js 20+).

| Launch Studio | Control panel |
| --- | --- |
| ![Launch Studio](../screenshots/ru/launch-studio.png) | ![Control panel](../screenshots/ru/control-panel.png) |
| Проекты | Настройки |
| ![Проекты](../screenshots/ru/project.png) | ![Настройки](../screenshots/ru/owner-settings.png) |

![Блог](../screenshots/ru/blog.png)

Интерфейс доступен на английском, русском, украинском, испанском, немецком, французском и упрощённом китайском. Язык можно выбрать в меню, сохранённый контент при этом не меняется.

## Установка

Требования: PHP 8.1+ (mysqli, mbstring, fileinfo, JSON), MySQL 8+, Apache с mod_rewrite или эквивалентная конфигурация Nginx. PHP нужны права записи в `core/config/` и `uploads/`.

1. Скачайте установочный ZIP со страницы стабильного релиза.
2. Распакуйте архив в пустой корень сайта. Заблокируйте прямой HTTP-доступ к `core/` и скрытым служебным файлам.
3. Откройте `/install`, пройдите Launch Studio и создайте владельца.
4. Войдите в аккаунт и откройте `/cpanel`.

**[x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip)**

## Обновления

Владелец устанавливает подписанные пакеты в разделе **Настройки → Обновления**. Нужны cURL, Sodium, ZIP, Tokenizer и права записи. PHP CLI и cron не требуются. Версия 0.2.0 добавляет поддержку обратимых миграций без изменения текущей базы. Node.js обновляется отдельно.

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · В разделе **Настройки → Переводы** владелец может сохранять черновики, публиковать переводы отдельных полей и проверять их после изменения оригинала. Проверяйте пре-релизы на отдельной копии сайта. Стабильный канал их не предлагает.

## Участие и лицензия

Лицензия разрешает установку и настройку собственного сайта, в том числе профессионального портфолио. Перепродажа и самостоятельное распространение движка требуют письменного разрешения. Все завершённые изменения движка, в том числе сделанные ИИ, необходимо отправить через PR в течение 14 дней или до развёртывания изменённой версии, если это происходит раньше. Не включайте секреты, настройки и данные пользователей; уязвимости сообщайте автору приватно. Достаточно подать PR, его принятие не обязательно.

[LICENSE](../../LICENSE) · [Pull requests](https://github.com/x0doit/x0do.it/pulls) · [AGENTS.md](../../AGENTS.md)

Copyright © 2026 Daniel Chepela (x0doit).

> Юридически значимым является английский текст лицензии.
