# Research: Term meta block bindings

**Feature**: [spec.md](spec.md) | **Date**: 2026-12-08

## Findings from the code

| Finding | Where | Consequence |
|---|---|---|
| `lsx/post-meta` always reads `get_post_meta( get_the_ID() )` and rewrites `-` to `_` in the key | `includes/classes/blocks/class-bindings.php:242` | Cannot serve terms; its key rewrite would break `page-image`. |
| `maybe_hide_varitaion()` matches `(lsx\|facts)-(.*?)-wrapper` on `core/group` and `core/paragraph`, then checks post meta | `includes/classes/blocks/class-query-loop.php:119` | A class `lsx-term-tagline-wrapper` would match, look up post meta `term_tagline`, find nothing, and blank the block. Must be excluded. |
| The placeholder class filters `get_term_metadata` for `thumbnail` and `banner` on the front end and returns `lsx-placeholder` or a placeholder ID when empty | `includes/classes/legacy/class-placeholders.php:74,245` | `get_term_meta()` and `get_metadata_raw()` (which still runs the filter) never report `thumbnail` as empty. |
| Term `tagline` and `thumbnail` are added to every Tour Operator taxonomy's edit screen | `includes/classes/legacy/class-admin.php:102,350,394` | These are the two TO-owned fields the variations target. |
| The hero cover reads term `banner`/`thumbnail` itself, only for cover blocks bound to `lsx/post-meta` | `class-bindings.php:1140` | Untouched by this work; regression check only. |
| Post Tagline variation: `core/paragraph`, `lsx/post-meta` key `tagline`, class `lsx-tagline-wrapper`, registered only for tours | `src/blocks/tagline/index.js` | Not reusable for terms without changing its class and source. |
| Variations ship as a `src/blocks/{name}/` folder with a `block.json` (`editorScript: file:index.js`) and an `index.js` calling `registerBlockVariation` | `includes/classes/blocks/class-registration.php:33` | New variations follow the same pattern; no webpack change. |
| Core `core/term-template` passes `termId` and `taxonomy` context; `core/term-name` declares `usesContext` | `wp-includes/blocks/term-*/block.json` (WP 7.2 RC locally) | Binding source must declare `uses_context` so paragraph/image blocks receive it. |
| Local data: `tagline` on travel-style, who, continent, budget; `thumbnail` 21 rows; `page-image` 13 (travel-style); `page_image` 5 (who); `subheading` 13 (travel-style). All image values are attachment IDs. | `wp_termmeta` | Confirms ID storage and both key spellings. |

## Decisions

### D1. New source `lsx/term-meta`, not a term mode on `lsx/post-meta`

- **Decision**: Register a separate source in a new `Term_Meta` class.
- **Rationale**: TSP-118's agreed scope asks for one shared term binding. A separate source is explicit in the markup, avoids changing the meaning of thousands of existing `lsx/post-meta` blocks, and lets a term block sit on a single post template without ambiguity.
- **Alternatives**: Make `lsx/post-meta` term-aware on `is_tax()` (rejected: ambiguous inside a Terms Query on a post page, and its `-`→`_` rewrite breaks `page-image`).

### D2. Term resolution order

- **Decision**: `$block_instance->context['termId']` (+ `taxonomy`) → `get_queried_object()` when it is a `WP_Term` → none.
- **Rationale**: Covers both places named in the issue (Terms Query and single term page) with one rule.
- **Implementation note**: register the source with `'uses_context' => array( 'termId', 'taxonomy' )`.

### D3. Key lookup

- **Decision**: Read `args.key` verbatim; if empty, try the hyphen/underscore swap. No other rewriting.
- **Rationale**: tsp-plugin stores `page-image` on travel-style and `page_image` on who.

### D4. Raw reads that skip the placeholder filter

- **Decision**: Read from the term meta cache (`wp_cache_get( $term_id, 'term_meta' )`, primed with `update_meta_cache( 'term', array( $term_id ) )` on a miss).
- **Rationale**: Every public getter runs `get_term_metadata`, which the placeholder class hooks. Reading the cache avoids removing and re-adding someone else's filter mid-render.
- **Alternatives**: `remove_filter()` around the read (fragile, depends on the instance); comparing with the placeholder ID (breaks if a real image equals it).

### D5. Images

- **Decision**: For `core/image`, the callback's third argument (`$attribute_name`) decides the return: `id` → int, `url` → `wp_get_attachment_image_url( $id, $size )` with `args.size` (default `full`), `alt` → `_wp_attachment_image_alt`. A value is valid only if `wp_attachment_is_image()`.
- **Rationale**: Core image bindings accept `id`, `url`, `alt`, `title`, `caption`; binding `id` keeps srcset and size classes working.

### D6. Hiding empty wrappers

- **Decision**: `Term_Meta::maybe_hide_term_wrapper()` on `render_block` checks `core/group`, `core/paragraph`, `core/heading` and `core/image` for `lsx-term-([a-z0-9_-]+)-wrapper`, resolves the term (D2, using `$block_obj->context`), and returns `''` when the key (D3, D4) is empty. `Query_Loop::maybe_hide_varitaion()` returns early for any `lsx-term-` class.
- **Rationale**: Linear leaves "extend `maybe_hide_varitaion` or add a term equivalent" open. A separate method keeps the post logic, its multi-field wrappers and its taxonomy branch unchanged, and a single early return removes the collision. Adding `core/heading` and `core/image` covers tsp-plugin's subheading and page image.
- **Context for wrappers**: A block only receives context keys it declares, and a `core/group` wrapper has no binding to declare them. Add `termId` and `taxonomy` to `uses_context` for `core/group`, `core/paragraph`, `core/heading` and `core/image` with the `register_block_type_args` filter, so every wrapper inside a Term Template knows its term.

### D7. Tagline: new term variation, not an extension of the post Tagline

- **Decision**: Add `lsx-tour-operator/term-tagline` in `src/blocks/term-tagline/`.
- **Rationale**: The post variation is identified by class `lsx-tagline-wrapper` (read by post hide logic), bound to `lsx/post-meta`, and registered only for tours. Changing it risks every tour template.

### D8. Editor registration and preview

- **Decision**: Register both variations unconditionally in the editor (no post type gate), since a Terms Query can sit on any page or template. Register a client source `lsx/term-meta` with `registerBlockBindingsSource` whose `getValues` returns a label such as "Term tagline" so blocks are not blank.
- **Rationale**: Term meta is not exposed in REST, so real values in the editor would need new REST fields; out of scope.

### D9. Branch name

- **Decision**: a stack of `feat/blocks-term-meta-*` branches plus `docs/blocks-term-meta-bindings` (see tasks.md "PR stack").
- **Rationale**: The LightSpeed branch rule is `{type}/{scope}-{title}`; Linear's suggested `feature/tsp-118-…` uses a type that is not on the allowed list.
