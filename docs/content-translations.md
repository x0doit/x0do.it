# Translating site content

The public site reads the selected language from the same switch as the interface.
The editor always works with the originals. No external service is called and the
engine does not generate translations.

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
