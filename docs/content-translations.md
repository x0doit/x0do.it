# Translating site content

## 0.3 preview

Under **Settings → Languages**, the primary owner can choose the default language, reorder the switcher, disable languages, configure browser detection and choose how untranslated detail pages behave. The default is the assumed source language. Set the original language of individual projects and posts in their translation editor when it differs.

Open **Settings → Translations** to review coverage. Choose a language or select missing, draft or outdated fields to open a list of documents. Original fields count toward coverage. The editor keeps drafts private and can publish a field independently. A change to the original invalidates its old translation until reviewed.

An explicit URL such as `/fr/post/12` takes precedence over browser preferences. Unprefixed links still resolve. Only the original and translated pages with current title and body (for projects, the nonempty description fields) qualify for localized search links. A title alone is insufficient. Untranslated detail pages use the configured fallback: show the available text with noindex, or redirect to an available version. Check the site URL before submitting `/sitemap.xml`. Configure the web server to pass this path as well as localized routes to the front controller.

## File dictionaries

Published database translations take priority over dictionaries. Dictionaries are optional and remain supported on both 0.2 and 0.3. No external service is called and the engine does not generate translations.

Create `core/config/content/<locale>.json` on the installed site, using UTF-8
without a BOM. Supported names: `en`, `ru`, `uk`, `de`, `es`, `fr`, `zh-CN`.
Keep direct web access to `core/` disabled. Back up this directory with the
database. It is not part of an engine update.

Example `ru.json` for a site whose original content is in English:

```json
{
  "owner": {
    "hero_greeting": {"source": "Hello,", "translation": "Привет,"}
  },
  "settings": {
    "title": {"source": "Portfolio | {sname}", "translation": "Портфолио | {sname}"}
  },
  "services": {
    "9": {"title": {"source": "Development", "translation": "Разработка"}}
  },
  "projects": {
    "42": {
      "descr": {"source": "Plan a route", "translation": "Построить маршрут"}
    }
  },
  "posts": {
    "7": {"text": {"source": "First post", "translation": "Первая запись"}}
  },
  "categories": {
    "projects": {"Maps": "Карты"},
    "posts": {"Notes": "Заметки"}
  },
  "gallery": {
    "42": {"/uploads/projects/42/route.png": "Маршрут на карте"}
  }
}
```

Use **the stored value** for `source`, including punctuation and any stored
entities. Use plain text for `translation`. Preserve `{sname}` in metadata and
`[accent]...[/accent]` in slogans. The original can be in any language.
CRLF and LF are equivalent. A changed source, missing key, blank translation
or unreadable file falls back to the original or the built-in default for
that field. Replace files atomically after checking their JSON.

| Section | Fields |
| --- | --- |
| `settings` | `title`, `descr`, `keywords`, `contact_location`, `contact_slogan_title`, `contact_slogan_text`, `footer_title`, `footer_made_before`, `footer_made_after`, `footer_copyright_text` |
| `owner` | `hero_greeting`, `hero_intro_prefix`, `hero_intro_suffix`, `hero_role_line_1`, `hero_role_line_2`, `intro_text`, `about_link_text`, `scroll_hint`, `services_title`, `theme_chips_label`, `portfolio_title`, `portfolio_button_text`, `contact_title`, `contact_subtitle`, `contact_name_label`, `contact_email_label`, `contact_message_label`, `contact_submit_text` |
| `services.<id>` | `title`, `descr` |
| `stats.<id>` | `label`, `suffix` |
| `projects.<id>` | `title`, `descr`, `full_descr`, `category` |
| `posts.<id>` | `title`, `text`, `category` |

Use actual database IDs, not list positions. Shared category labels are keyed
by the original category and take precedence over a record's category translation.
Gallery captions are keyed by project ID and the exact image path stored in the
gallery, not the filename. These two maps use plain strings.

For older dictionaries, a plain string in a non-English record field is matched
against the original string at the same key in `en.json`. Prefer independent
source/translation pairs for new content. Never publish site dictionaries,
credentials, private messages or account records to the engine repository.
