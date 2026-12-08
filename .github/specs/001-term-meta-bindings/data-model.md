# Data Model: Term meta block bindings

**Feature**: [spec.md](spec.md) | No new storage. This feature reads existing `wp_termmeta` rows.

## TermMetaField

| Field | Type | Rules |
|---|---|---|
| `key` | string | Any meta key. Lookup order: as given, then `-`↔`_` swapped (research D3). Never otherwise rewritten. |
| `value` (text) | string | Empty string, `null` or whitespace only = empty. Output through `wp_kses_post()`. |
| `value` (image) | int (attachment ID) | Empty unless `absint( value ) > 0` and `wp_attachment_is_image()` is true. A URL string falls back to the ID under `{key}_id` (either key spelling); with no valid ID it is empty. |

Fields known today:

| Key | Owner | Taxonomies | Kind |
|---|---|---|---|
| `tagline` | Tour Operator | all TO taxonomies | text |
| `thumbnail` | Tour Operator | all TO taxonomies | image |
| `banner` | Tour Operator | all TO taxonomies | image (hero only, unchanged) |
| `subheading` | tsp-plugin | `travel-style` | text |
| `page-image` | tsp-plugin | `travel-style` | image |
| `page_image` | tsp-plugin | `who` | image |

## ResolvedTerm

| Field | Type | Rules |
|---|---|---|
| `term_id` | int | From block context `termId`, else queried `WP_Term`, else none. |
| `taxonomy` | string | From block context `taxonomy`, else the queried term's taxonomy. Not validated against an allowlist. |

## TermWrapper

| Field | Type | Rules |
|---|---|---|
| `blockName` | string | One of `core/group`, `core/paragraph`, `core/heading`, `core/image`. |
| `className` | string | Contains `lsx-term-{key}-wrapper`; `{key}` matches `[a-z0-9_-]+`. |
| state | shown / hidden | Hidden (renders `''`) when `TermMetaField.value` for `{key}` on `ResolvedTerm` is empty, or no term resolves. |
