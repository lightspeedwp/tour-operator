# Implementation Plan: Term meta block bindings

**Branch**: `feat/blocks-term-meta-*` (stacked, see tasks.md) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `.github/specs/001-term-meta-bindings/spec.md`

## Summary

Add a `lsx/term-meta` block bindings source to Tour Operator that reads any term meta key for the term in block context (Terms Query) or the queried term (taxonomy archive), with no taxonomy allowlist. Add a term wrapper rule (`lsx-term-{key}-wrapper`) that hides a block when its term meta is empty, and stop the existing post wrapper rule from claiming those classes. Ship two editor variations, **Term Tagline** and **Term Featured Image**, and document hand-written markup that tsp-plugin uses for `subheading` and `page-image` / `page_image`.

## Technical Context

**Language/Version**: PHP 8.2+, JavaScript (ES2020, `@wordpress/scripts`)

**Primary Dependencies**: WordPress Block Bindings API (`register_block_bindings_source`, 6.5+; `uses_context`), `core/terms-query` / `core/term-template` (6.9+), `registerBlockVariation`, `registerBlockBindingsSource` (editor, 6.7+)

**Storage**: Existing `wp_termmeta`; no schema change

**Testing**: PHPUnit (`tests/php`, `phpunit.xml`), Jest (`tests/js`), manual checks on the Studio site

**Target Platform**: WordPress 6.7+ (Terms Query use needs 6.9+), tested on 7.2 RC locally

**Project Type**: WordPress plugin (block variations + PHP render filters)

**Performance Goals**: No extra queries per block after the first read of a term's meta (meta cache)

**Constraints**: Must not change output of existing `lsx/post-meta` blocks, the hero banner, or term description; UK English in strings and docs

**Scale/Scope**: 1 new PHP class, 2 new variation folders, 1 editor source script, a 1-line guard in `class-query-loop.php`, tests and docs

## Constitution Check

| Gate | Status |
|---|---|
| Branch `{type}/{scope}-{title}` with an allowed type | Pass: `feat/blocks-term-meta-*` (stacked, see tasks.md) (Linear's `feature/…` is not an allowed type) |
| UK English, accessibility, security | Pass: alt text bound from the attachment; text output through `wp_kses_post()`; no new input paths |
| Spec quality (8 dimensions) | Pass: see [checklists/requirements.md](checklists/requirements.md) |
| Changelog entry ≤250 characters, linked | Planned: task T024 |
| No duplicated central guidance | Pass: docs live in the plugin's `docs/` |

Re-checked after design: no violations.

## Project Structure

### Documentation (this feature)

```text
.github/specs/001-term-meta-bindings/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/term-meta-binding.md
├── checklists/requirements.md
└── tasks.md
```

### Source Code (plugin root)

```text
includes/classes/blocks/
├── class-term-meta.php        # NEW: source, value callback, wrapper hiding, context filter
├── class-query-loop.php       # EDIT: early return for lsx-term-* in maybe_hide_varitaion()
└── class-bindings.php         # unchanged (regression only)
includes/classes/class-tour-operator.php          # EDIT: instantiate Term_Meta next to Bindings (line ~209)
src/blocks/
├── term-tagline/              # NEW: block.json + index.js (core/paragraph variation)
└── term-featured-image/       # NEW: block.json + index.js (core/image variation)
src/js/blocks/general.js       # EDIT: editor registerBlockBindingsSource('lsx/term-meta')
tests/php/
└── TermMetaBindingTest.php    # NEW
docs/
└── term-meta-bindings.md      # NEW: usage and example markup
changelog.md                   # EDIT
```

**Structure Decision**: Follow the existing pattern: block classes in `includes/classes/blocks/`, one folder per variation in `src/blocks/` (auto-registered by `Registration::register_block_json_files()`), tests in `tests/php/`.

## Design

1. **`Term_Meta` class** (`includes/classes/blocks/class-term-meta.php`)
   - `register_source()` on `init`: `register_block_bindings_source( 'lsx/term-meta', [ 'label', 'get_value_callback', 'uses_context' => [ 'termId', 'taxonomy' ] ] )`.
   - `resolve_term( $block_instance )`: research D2.
   - `get_raw( $term_id, $key )`: research D3 + D4.
   - `get_value( $source_args, $block_instance, $attribute_name )`: research D5; text through `wp_kses_post()`; `apply_filters( 'lsx_to_term_meta_binding_value', … )`.
   - `add_term_context( $args, $name )` on `register_block_type_args` for the four wrapper blocks.
   - `maybe_hide_term_wrapper( $content, $parsed_block, $block_obj )` on `render_block` (priority 10): research D6.
2. **Guard** in `Query_Loop::maybe_hide_varitaion()`: return `$block_content` unchanged when the class contains `lsx-term-`.
3. **Variations**: copy the `tagline` folder pattern; no conditional registration; `isActive` by class.
4. **Editor source**: `wp.blocks.registerBlockBindingsSource( { name: 'lsx/term-meta', label, usesContext: [ 'termId', 'taxonomy' ], getValues } )` returning `Term {key}` placeholders, guarded by `typeof registerBlockBindingsSource === 'function'`.

## Risks

| Risk | Mitigation |
|---|---|
| Post wrapper rule blanks term wrappers | Guard (Design 2) plus a test that `lsx-term-tagline-wrapper` survives on a term with a tagline |
| Placeholder image counts as a value | Cache read (D4) plus a test with the placeholder setting on |
| Adding context to core blocks has side effects | Only adds two context keys; core ignores unused context. Test a page with no Terms Query |
| WP < 6.9 sites | Source still works on archives; Terms Query simply unavailable |

## Complexity Tracking

None.
