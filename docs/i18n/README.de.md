<div align="center">

# x0do.it

**Deine Arbeit. Deine Website. Deine Infrastruktur.**

[English](../../README.md) · [Русский](README.ru.md) · [Українська](README.uk.md) · [Español](README.es.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [简体中文](README.zh-CN.md)

**[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0) [![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](../../LICENSE)

<img src="../screenshots/de/portfolio.png" alt="x0do.it portfolio" width="100%" />

</div>

x0do.it ist eine selbst gehostete Portfolio- und Blog-Engine mit PHP, MySQL und einer von Material Design inspirierten Oberfläche. Projekte, Galerien, Beiträge, Kommentare, Benutzer und Gestaltung werden in einem eigenen Kontrollpanel verwaltet.

## Funktionen

- Portfolio mit Kategorien und Galerien; Blog mit verschachtelten Kommentaren.
- Einstellungen für Website, Profil, Fähigkeiten, soziale Netzwerke und Medien.
- Launch Studio: Datenbankprüfung vor Schreibzugriff, Feldfehler und Bildvorschau.
- Separater Socket.IO-Dienst (`npm ci --omit=dev`, `npm start` in `core/config/server`, Node.js 20+).

| Launch Studio | Control panel |
| --- | --- |
| ![Launch Studio](../screenshots/de/launch-studio.png) | ![Control panel](../screenshots/de/control-panel.png) |
| Projekte | Einstellungen |
| ![Projekte](../screenshots/de/project.png) | ![Einstellungen](../screenshots/de/owner-settings.png) |

![Blog](../screenshots/de/blog.png)

Die Oberfläche ist auf Englisch, Russisch, Ukrainisch, Spanisch, Deutsch, Französisch und vereinfachtem Chinesisch verfügbar. Die Sprache lässt sich im Menü wechseln; gespeicherte Inhalte bleiben unverändert.

## Installation

Voraussetzungen: PHP 8.1+ (mysqli, mbstring, fileinfo, JSON), MySQL 8+, Apache mit mod_rewrite oder eine gleichwertige Nginx-Konfiguration. PHP benötigt Schreibrechte für `core/config/` und `uploads/`.

1. Lade das Installations-ZIP der stabilen Version herunter.
2. Entpacke es in das leere Webverzeichnis. Sperre direkten HTTP-Zugriff auf `core/` und private versteckte Dateien.
3. Öffne `/install`, führe Launch Studio aus und erstelle das Inhaberkonto.
4. Melde dich an und öffne `/cpanel`.

**[x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip)**

## Updates

Der Inhaber kann signierte Updates in den Einstellungen installieren. Erforderlich sind cURL, Sodium, ZIP, Tokenizer und Schreibrechte, aber weder PHP CLI noch cron. Version 0.2.0 unterstützt rückgängig machbare Migrationen, ohne die bestehende Datenbank zu ändern. Node.js wird separat aktualisiert.

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · Der Eigentümer kann Entwürfe speichern, Übersetzungen für einzelne Felder veröffentlichen und sie bei Änderungen am Original prüfen. Testen Sie Vorabversionen auf einer isolierten Kopie. Der stabile Kanal bietet sie nicht an.

## Beiträge und Lizenz

Die Lizenz erlaubt die Installation und Anpassung der eigenen Website, auch eines beruflichen Portfolios. Weiterverkauf und eigenständige Weitergabe der Engine benötigen schriftliche Zustimmung. Jede abgeschlossene Engine-Änderung, auch KI-gestützte, muss innerhalb von 14 Tagen oder vor der Bereitstellung der geänderten Version als PR eingereicht werden, je nachdem, was zuerst eintritt. Keine Geheimnisse, privaten Konfigurationen oder Benutzerdaten einreichen; Sicherheitslücken privat melden. Eine Annahme des PR ist nicht erforderlich.

[LICENSE](../../LICENSE) · [Pull requests](https://github.com/x0doit/x0do.it/pulls) · [AGENTS.md](../../AGENTS.md)

Copyright © 2026 Daniel Chepela (x0doit).

> Maßgeblich ist der englische Lizenztext.
