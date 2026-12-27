# Translating site content

## 0.3 preview

Under **Settings → Languages**, the primary owner can choose the default language, reorder the switcher, disable languages, configure browser detection and choose how untranslated detail pages behave. The default is the assumed source language. Set the original language of individual projects and posts in their translation editor when it differs.

Open **Translations → Overview** as the primary owner. Coverage counts original fields and current published or dictionary translations. A draft does not replace a live translation. The page count covers the home page and individual projects and posts eligible for localized indexing, not listing pages or search results. Click a count to filter materials. Recent drafts in the current session appear first.

**Translations → Content** opens the side-by-side editor. Choose a section, document and target language. Autosave runs after 1.5 seconds of inactivity. Wait for confirmation before closing the tab. If a draft save is interrupted, keep the tab open. The editor retries when the connection returns or after short delays, and you can retry manually with the save button. It never retries publishing or discarding automatically. Unsaved edits live in the open tab, not on disk. A concurrent edit blocks overwriting it: keep your local text and compare it with the latest version before resuming.

Select individual fields before publishing or discarding drafts. Publishing an empty value removes the stored translation after confirmation. A matching dictionary entry can then reappear. If the original changes, review the field or edit it before publishing. Keep placeholders such as `{sname}` and paired `[accent]` markers intact.

**Preview** renders the current document's saved, up-to-date drafts in a private, read-only view. It uses the public theme with mobile and desktop widths and independent light and dark modes. For a project, switch between the detail page and the catalog card. Other documents use their published content. Preview does not create a public URL or change the sitemap.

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
