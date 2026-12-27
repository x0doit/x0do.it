<div align="center">

# x0do.it

**Tu trabajo. Tu sitio. Tu infraestructura.**

[English](../../README.md) · [Русский](README.ru.md) · [Українська](README.uk.md) · [Español](README.es.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [简体中文](README.zh-CN.md)

**[Daniel Chepela (x0doit)](https://github.com/x0doit)** · [x0do.it](https://x0do.it)

[![Release](https://img.shields.io/badge/release-0.2.0-8152a3?style=for-the-badge)](https://github.com/x0doit/x0do.it/releases/tag/v0.2.0) [![License](https://img.shields.io/badge/license-source--available-30343b?style=for-the-badge)](../../LICENSE)

<img src="../screenshots/es/portfolio.png" alt="x0do.it portfolio" width="100%" />

</div>

x0do.it es un motor autohospedado de portafolio y blog en PHP y MySQL, con una interfaz inspirada en Material Design. Gestiona proyectos, galerías, publicaciones, comentarios, usuarios y diseño desde un panel independiente.

## Funciones

- Portafolio con categorías y galerías; blog con comentarios anidados.
- Configuración del sitio, perfil, habilidades, redes sociales y archivos multimedia.
- Launch Studio: verificación previa de la base de datos, errores por campo y vistas previas de imágenes.
- Servicio Socket.IO independiente (`npm ci --omit=dev`, `npm start` en `core/config/server`, Node.js 20+).

| Launch Studio | Control panel |
| --- | --- |
| ![Launch Studio](../screenshots/es/launch-studio.png) | ![Control panel](../screenshots/es/control-panel.png) |
| Proyectos | Ajustes |
| ![Proyectos](../screenshots/es/project.png) | ![Ajustes](../screenshots/es/owner-settings.png) |

![Blog](../screenshots/es/blog.png)

La interfaz está disponible en inglés, ruso, ucraniano, español, alemán, francés y chino simplificado. Puedes cambiar el idioma desde el menú; el contenido guardado no cambia.

## Instalación

Requisitos: PHP 8.1+ (mysqli, mbstring, fileinfo, JSON), MySQL 8+, Apache con mod_rewrite o una configuración equivalente de Nginx. PHP necesita permisos de escritura en `core/config/` y `uploads/`.

1. Descarga el ZIP de instalación de la versión estable.
2. Extrae el archivo en la raíz vacía del sitio. Bloquea el acceso HTTP directo a `core/` y a los archivos ocultos privados.
3. Abre `/install`, completa Launch Studio y crea la cuenta del propietario.
4. Inicia sesión y visita `/cpanel`.

**[x0do.it-v0.2.0.zip](https://github.com/x0doit/x0do.it/releases/download/v0.2.0/x0do.it-v0.2.0.zip)**

## Actualizaciones

El propietario puede instalar paquetes firmados desde los ajustes. Se requieren cURL, Sodium, ZIP, Tokenizer y permisos de escritura, sin PHP CLI ni cron. La versión 0.2.0 admite migraciones reversibles sin modificar la base de datos actual. Node.js se actualiza por separado.

**[0.3.0-rc.1](https://github.com/x0doit/x0do.it/releases/tag/v0.3.0-rc.1)** · El propietario puede guardar borradores, publicar traducciones por campo y revisarlas cuando cambia el original. Prueba las versiones preliminares en una copia aislada del sitio. El canal estable no las ofrece.

## Contribuciones y licencia

La licencia permite instalar y personalizar tu propio sitio, incluido un portafolio profesional. La reventa y la redistribución independiente del motor requieren autorización escrita. Todo cambio finalizado del motor, incluido el asistido por IA, debe enviarse mediante PR en un máximo de 14 días o antes de desplegar la versión modificada, lo que ocurra primero. No envíes secretos, configuración privada ni datos de usuarios; comunica vulnerabilidades al autor en privado. No es necesario que el PR sea aceptado.

[LICENSE](../../LICENSE) · [Pull requests](https://github.com/x0doit/x0do.it/pulls) · [AGENTS.md](../../AGENTS.md)

Copyright © 2026 Daniel Chepela (x0doit).

> El texto vinculante de la licencia está en inglés.
