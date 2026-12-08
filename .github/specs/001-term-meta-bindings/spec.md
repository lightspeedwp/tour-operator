# Feature Specification: Term meta block bindings

**Feature Branch**: `feat/blocks-term-meta-*` (stacked, see tasks.md)

**Created**: 2026-12-08

**Status**: Draft

**Linear**: [TSP-118](https://linear.app/lightspeedwp/issue/TSP-118/feat-tsp-plugin-bind-taxonomy-intro-headings-and-images) (blocks TSP-68)

**Input**: User description: "Tour Operator gets a term meta block binding and the blocks. tsp-plugin gets example block markup only. Tour Operator needs variations for the term 'Featured Image' and 'Tagline' fields shown on the edit term screen. The blocks must work inside the Terms Query block and on the single term (taxonomy archive) page. Like the post meta, the term meta wrapper should pick up any key from its wrapper class and test that term meta, so blocks can be written by hand without a variation."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Show a term's tagline and featured image on its archive page (Priority: P1)

A site builder edits a taxonomy template (for example *Accommodation Brand* or *Travel Style*) in the Site Editor, inserts the **Term Tagline** and **Term Featured Image** blocks, and saves. A visitor opening any term archive of that taxonomy sees that term's own tagline and featured image, as entered on the edit term screen.

**Why this priority**: This is the core value: term content entered in wp-admin finally reaches the front end through blocks. Every other story builds on the same binding.

**Independent Test**: Add both variations to `taxonomy-accommodation-brand.html`, open the archive for a brand that has a tagline and featured image (for example term 10997), and confirm both render with that term's values.

**Acceptance Scenarios**:

1. **Given** a term with a tagline, **When** its archive page loads, **Then** the Term Tagline block shows that tagline.
2. **Given** a term with a featured image, **When** its archive page loads, **Then** the Term Featured Image block shows that image with its alt text.
3. **Given** two terms of the same taxonomy with different values, **When** each archive loads, **Then** each page shows only its own term's values.

---

### User Story 2 - Show the tagline and featured image for each term in a Terms Query (Priority: P1)

A site builder places the same two blocks inside a core **Terms Query** › **Term Template**. Each repeated item shows the tagline and image of the term it represents, not those of the page or of the current archive term.

**Why this priority**: Term listings (travel styles, brands, "who" cards) are the second place the client needs these fields, and the binding must resolve the right term from block context.

**Independent Test**: On any page, add a Terms Query for `travel-style` containing both blocks and confirm each item shows its own term's values.

**Acceptance Scenarios**:

1. **Given** a Terms Query listing five terms, **When** the page renders, **Then** each item shows the tagline and image of its own term.
2. **Given** a Terms Query placed on a term archive page, **When** the page renders, **Then** items show their own term's values, not the archive term's.

---

### User Story 3 - Hide a wrapper when its term meta is empty (Priority: P1)

When a term has no value for a bound field, the block (or the group wrapping it) does not render at all, so the design shows no empty heading, empty paragraph or broken image.

**Why this priority**: Explicit acceptance check in TSP-118: "A missing heading or image hides only its own wrapper." Without it, empty terms produce visible gaps.

**Independent Test**: Use a term with a tagline but no featured image and confirm the image wrapper is absent from the HTML while the tagline still renders.

**Acceptance Scenarios**:

1. **Given** a term with no featured image, **When** the page renders, **Then** the element carrying `lsx-term-thumbnail-wrapper` is not output, and nothing else is removed.
2. **Given** a term with no tagline, **When** the page renders, **Then** the element carrying `lsx-term-tagline-wrapper` is not output.
3. **Given** the Tour Operator placeholder image setting is active, **When** a term has no featured image, **Then** the wrapper is still hidden (the placeholder does not count as a value).

---

### User Story 4 - Bind any term meta key by hand (Priority: P2)

A developer writes block markup by hand (in a theme template, a pattern, or tsp-plugin's example markup) using the `lsx/term-meta` source with any key, and the wrapper class `lsx-term-{key}-wrapper`, without needing a registered variation. This is how tsp-plugin binds `subheading` on `travel-style` and `page-image` / `page_image` on `travel-style` / `who`.

**Why this priority**: Project-specific fields must not require new Tour Operator code. It depends on Stories 1–3 being in place.

**Independent Test**: Paste the `subheading` and `page-image` example markup into the `travel-style` template and confirm the values render and the wrappers hide when empty, with no taxonomy-specific code in Tour Operator.

**Acceptance Scenarios**:

1. **Given** markup binding `key: subheading` on `travel-style`, **When** the archive renders, **Then** the subheading shows.
2. **Given** markup binding `key: page-image` on `travel-style` and `key: page_image` on `who`, **When** each archive renders, **Then** the image shows.
3. **Given** markup bound to a key on a taxonomy Tour Operator has never heard of, **When** it renders, **Then** it works with no allowlist change.

---

### User Story 5 - Recognisable blocks in the editor (Priority: P3)

In the Site Editor, the bound blocks show a readable label (for example "Term tagline") instead of an unexplained empty block, and the variations appear in the inserter under the Tour Operator category.

**Why this priority**: Editor clarity only; the front end works without it.

**Independent Test**: Insert both variations in a taxonomy template and inside a Term Template, and confirm each shows its label and is found by searching "tagline" or "featured image".

**Acceptance Scenarios**:

1. **Given** the Site Editor, **When** a user searches "term tagline", **Then** the Term Tagline variation is offered.
2. **Given** an inserted bound block, **When** viewed in the editor, **Then** it shows a placeholder label naming the bound key.

---

### Edge Cases

- A Terms Query on a single post page: the binding must use the Term Template's `termId` context, never the post.
- A term archive with no Terms Query: the binding falls back to the queried term.
- A page that is neither a term archive nor inside a Term Template: the binding returns no value and the wrapper hides.
- Meta stored under the hyphen or underscore form (`page-image` vs `page_image`): both resolve from either spelling of the key.
- Image meta that is a URL rather than an attachment ID: uses the attachment ID that CMB2 stores under `{key}_id` (either spelling of the key), and is empty when there is none. An ID whose attachment was deleted, or is not an image, is empty.
- The legacy placeholder filter returns `lsx-placeholder` or a placeholder ID for `thumbnail` and `banner`: must not count as a value.
- The existing `maybe_hide_varitaion()` matches `lsx-(.*?)-wrapper`, so `lsx-term-tagline-wrapper` would be read as post meta `term_tagline` and wrongly hidden: term wrappers must be excluded from it.
- WordPress 6.7–6.8 has no Terms Query block: archive-page use still works.
- Tagline values containing HTML: output is sanitised.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Tour Operator MUST register a block bindings source `lsx/term-meta` that returns a term's meta value for an `args.key`, for any registered taxonomy, with no taxonomy allowlist.
- **FR-002**: The source MUST resolve the term from block context (`termId`, `taxonomy`) first, then from the queried term on a taxonomy, category or tag archive, and otherwise return no value.
- **FR-003**: The source MUST read the key as given and, if empty, the hyphen/underscore alternative, so `page-image` and `page_image` both work.
- **FR-004**: For `core/image`, the source MUST return the attachment ID for `id`, its URL for `url`, and its alt text for `alt`, from an attachment ID stored in the meta. Values that are not a valid image attachment MUST be treated as empty.
- **FR-005**: Reads MUST bypass Tour Operator's placeholder image filter so placeholders never count as values.
- **FR-006**: Tour Operator MUST hide any `core/group`, `core/paragraph`, `core/heading` or `core/image` block whose class contains `lsx-term-{key}-wrapper` when the resolved term has no value for `{key}` (with the same hyphen/underscore fallback).
- **FR-007**: The existing post-meta wrapper logic (`maybe_hide_varitaion`) MUST ignore `lsx-term-*-wrapper` classes.
- **FR-008**: Tour Operator MUST ship a **Term Tagline** variation (`core/paragraph`, key `tagline`, class `lsx-term-tagline-wrapper`) and a **Term Featured Image** variation (`core/image`, key `thumbnail`, class `lsx-term-thumbnail-wrapper`).
- **FR-009**: Both variations MUST be insertable in templates, template parts, pages and patterns, including inside a Term Template.
- **FR-010**: The existing post **Tagline** variation, the hero cover `banner` handling and the term description MUST keep working unchanged.
- **FR-011**: Text values MUST be sanitised with `wp_kses_post()` before output; the returned value MUST be filterable (`lsx_to_term_meta_binding_value`).
- **FR-012**: Tour Operator MUST document example markup for hand-written bindings, including the tsp-plugin `subheading` and `page-image` / `page_image` cases.

### Key Entities

- **Term meta field**: a value stored against a term under a meta key. Text (`tagline`, `subheading`) or an attachment ID (`thumbnail`, `banner`, `page-image`, `page_image`).
- **Resolved term**: the term a block refers to, from block context or the queried archive.
- **Term wrapper**: any supported block carrying the class `lsx-term-{key}-wrapper`, shown only when `{key}` has a value.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: On the `travel-style`, `who` and `accommodation-brand` archives, 100% of terms with a value show it, and 0 terms without a value show an empty wrapper.
- **SC-002**: The binding works on at least three taxonomies with no taxonomy-specific code in Tour Operator.
- **SC-003**: In a Terms Query of 10 or more terms, every item shows its own term's values.
- **SC-004**: The existing single post templates, hero banner and term description render byte-identical HTML before and after the change for a sample of 5 pages.
- **SC-005**: A developer can bind a new term meta field by hand in under 5 minutes using the documented example markup.

## Assumptions

- tsp-plugin adds no variations of its own; it uses Tour Operator's `lsx/term-meta` source with example markup. This narrows TSP-118's "Agreed scope", which listed tsp-plugin variations; Linear should be updated to match.
- Wiring the blocks into the archive templates stays with the existing archive work (TSP-68).
- Image meta is stored as an attachment ID (confirmed on the local database for `thumbnail`, `page-image` and `page_image`).
- Terms Query support needs WordPress 6.9 or later; the plugin's minimum stays 6.7, where only archive-page use applies.
- A dedicated term variation is used rather than extending the post **Tagline** variation, because the post variation is bound to `lsx/post-meta`, uses the class `lsx-tagline-wrapper` that the post hide logic reads, and only registers for tours.
