<div align="center">

# x0do.it

**Votre travail. Votre site. Votre infrastructure.**

[English](../../README.md) · [Русский](README.ru.md) · [Українська](README.uk.md) · [Español](README.es.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [简体中文](README.zh-CN.md)

**[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0) [![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](../../LICENSE)

<img src="../screenshots/fr/portfolio.png" alt="x0do.it portfolio" width="100%" />

</div>

x0do.it est un moteur de portfolio et de blog auto-hébergé en PHP et MySQL, avec une interface inspirée de Material Design. Gérez projets, galeries, articles, commentaires, utilisateurs et apparence depuis un panneau dédié.

## Fonctionnalités

- Portfolio avec catégories et galeries ; blog avec commentaires imbriqués.
- Paramètres du site, du profil, des compétences, des réseaux sociaux et des médias.
- Launch Studio : vérification de la base avant écriture, erreurs par champ et aperçus d'images.
- Service Socket.IO séparé (`npm ci --omit=dev`, `npm start` dans `core/config/server`, Node.js 20+).

| Launch Studio | Control panel |
| --- | --- |
| ![Launch Studio](../screenshots/fr/launch-studio.png) | ![Control panel](../screenshots/fr/control-panel.png) |
| Projets | Paramètres |
| ![Projets](../screenshots/fr/project.png) | ![Paramètres](../screenshots/fr/owner-settings.png) |

![Blog](../screenshots/fr/blog.png)

L'interface est disponible en anglais, russe, ukrainien, espagnol, allemand, français et chinois simplifié. La langue se change dans le menu ; le contenu enregistré reste inchangé.

## Installation

Prérequis : PHP 8.1+ (mysqli, mbstring, fileinfo, JSON), MySQL 8+, Apache avec mod_rewrite ou une configuration Nginx équivalente. PHP doit pouvoir écrire dans `core/config/` et `uploads/`.

1. Téléchargez le ZIP d'installation de la version stable.
2. Décompressez-le à la racine vide du site. Bloquez l'accès HTTP direct à `core/` et aux fichiers cachés privés.
3. Ouvrez `/install`, suivez Launch Studio et créez le compte du propriétaire.
4. Connectez-vous et ouvrez `/cpanel`.

**[x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip)**

## Mises à jour

Le propriétaire peut installer les paquets signés dans les paramètres. cURL, Sodium, ZIP, Tokenizer et des droits en écriture sont requis. Ni PHP CLI ni cron ne sont nécessaires. La version 0.2.0 prend en charge les migrations réversibles sans modifier la base actuelle. Node.js se met à jour séparément.

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · Le propriétaire peut enregistrer des brouillons, publier les traductions champ par champ et les réviser lorsque le texte source change. Testez les préversions sur une copie isolée du site. Le canal stable ne les propose pas.

## Contributions et licence

La licence permet d'installer et de personnaliser votre propre site, y compris un portfolio professionnel. La revente et la redistribution indépendante du moteur nécessitent une autorisation écrite. Toute modification achevée du moteur, même assistée par IA, doit faire l'objet d'une PR dans les 14 jours ou avant le déploiement de la version modifiée, selon la première échéance. Ne transmettez pas de secrets, de configuration privée ni de données utilisateur ; signalez les vulnérabilités en privé à l'auteur. L'acceptation de la PR n'est pas nécessaire.

[LICENSE](../../LICENSE) · [Pull requests](https://github.com/x0doit/x0do.it/pulls) · [AGENTS.md](../../AGENTS.md)

Copyright © 2026 Daniel Chepela (x0doit).

> Le texte anglais de la licence fait foi.
