---
description: "Task list for term meta block bindings (TSP-118, Tour Operator side)"
---

# Tasks: Term meta block bindings

**Input**: Design documents from `.github/specs/001-term-meta-bindings/`

**Prerequisites**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/term-meta-binding.md](contracts/term-meta-binding.md)

**Tests**: Included. TSP-118 has explicit acceptance checks, and the post wrapper collision and the placeholder filter (research D4, D6) need regression cover.

**Paths**: relative to the Tour Operator plugin root.

## PR stack

Each PR targets the branch above it; merge from the top.

| PR | Branch | Tasks |
|---|---|---|
| 1 | `feat/blocks-term-meta-source` → `develop` | Spec docs, T002–T010, T015 |
| 2 | `feat/blocks-term-meta-wrappers` → PR 1 | T017–T019 |
| 3 | `feat/blocks-term-meta-variations` → PR 2 | T011–T014, T022, T023 |
| 4 | `docs/blocks-term-meta-bindings` → PR 3 | T016, T020, T021, T024–T027 |

## Phase 1: Setup

- [x] T001 Create the stacked branches listed under "PR stack"
- [x] T002 [P] Create empty test file `tests/php/TermMetaBindingTest.php` following `tests/php/QueryLoopFeaturedCacheTest.php` (bootstrap, factory terms, attachment fixture)

---

## Phase 2: Foundational (blocks every story)

- [x] T003 Create `includes/classes/blocks/class-term-meta.php` (namespace `lsx\blocks`, class `Term_Meta`) with constructor hooking `init`, `register_block_type_args` and `render_block`
- [x] T004 Instantiate `Term_Meta` beside `Bindings` in `includes/classes/class-tour-operator.php` (around line 209); confirm the autoloader picks up the file, otherwise `require_once` it
- [x] T005 Implement `Term_Meta::resolve_term( $block_instance )` in `includes/classes/blocks/class-term-meta.php`: context `termId`/`taxonomy` first, then queried `WP_Term`, else `null` (data-model.md `ResolvedTerm.term_id`, `ResolvedTerm.taxonomy`)
- [x] T006 Implement `Term_Meta::get_raw( $term_id, $key )` in `includes/classes/blocks/class-term-meta.php`: read the `term_meta` object cache (prime with `update_meta_cache( 'term', [ $term_id ] )`), key as given then `-`↔`_` swap, never run `get_term_metadata` filters (data-model.md `TermMetaField.key`; research D3, D4)
- [x] T007 Implement `Term_Meta::add_term_context( $args, $name )` on `register_block_type_args`: append `termId`, `taxonomy` to `uses_context` for `core/group`, `core/paragraph`, `core/heading`, `core/image` (research D6)
- [x] T008 [P] Unit tests in `tests/php/TermMetaBindingTest.php` for `resolve_term()` (context wins over queried term; queried term on archive; none on a post) and `get_raw()` (both key spellings; through the real `wp_cache_get()` / `update_meta_cache()` path with the placeholder filter active, still returns empty)

**Checkpoint**: term resolution and raw reads are tested.

---

## Phase 3: User Story 1 — Tagline and featured image on the term archive (P1) 🎯 MVP

**Goal**: The two variations render the archive term's values.

**Independent test**: quickstart step 2.

- [x] T009 [US1] Register `lsx/term-meta` in `Term_Meta::register_source()` with label, `get_value_callback` and `uses_context => [ 'termId', 'taxonomy' ]`, guarded by `function_exists( 'register_block_bindings_source' )` in `includes/classes/blocks/class-term-meta.php`
- [x] T010 [US1] Implement `Term_Meta::get_value( $source_args, $block_instance, $attribute_name )`: text through `wp_kses_post()`; for `core/image` return `id` / `url` (with `args.size`, default `full`) / `alt`; invalid or non-image attachment returns `null`; apply `lsx_to_term_meta_binding_value` (data-model.md `TermMetaField.value`; contracts/term-meta-binding.md "Source")
- [x] T011 [P] [US1] Create `src/blocks/term-tagline/block.json` (`lsx-tour-operator/term-tagline`, category `lsx-tour-operator`, `editorScript: file:index.js`, UK English description)
- [x] T012 [P] [US1] Create `src/blocks/term-tagline/index.js`: `registerBlockVariation( 'core/paragraph', … )` with the markup from contracts/term-meta-binding.md "Term Tagline", `isActive` by `className`, no post type gate
- [x] T013 [P] [US1] Create `src/blocks/term-featured-image/block.json` (`lsx-tour-operator/term-featured-image`)
- [x] T014 [P] [US1] Create `src/blocks/term-featured-image/index.js`: `registerBlockVariation( 'core/image', … )` binding `id`, `url`, `alt` to key `thumbnail`, class `lsx-term-thumbnail-wrapper`, `sizeSlug: large`
- [x] T015 [US1] Tests in `tests/php/TermMetaBindingTest.php`: on a term archive (queried term, no block context), `get_value()` returns the term tagline for a paragraph and the attachment ID, URL and alt for an image. Full block rendering needs WordPress, so it is checked by quickstart step 2

**Checkpoint**: MVP: archive pages show term tagline and featured image.

---

## Phase 4: User Story 2 — Values per item in a Terms Query (P1)

**Goal**: Each Term Template item resolves its own term.

**Independent test**: quickstart step 3.

- [x] T016 [US2] Verified on the Studio site (WP 7.2 RC) rather than in the WordPress-free unit suite: render a `core/terms-query` block containing both variations for three terms and assert each item has its own values, including when the main query is a different term's archive

---

## Phase 5: User Story 3 — Hide empty wrappers (P1)

**Goal**: An empty key removes only its own wrapper.

**Independent test**: quickstart step 4.

- [x] T017 [US3] Add an early return to `Query_Loop::maybe_hide_varitaion()` in `includes/classes/blocks/class-query-loop.php` when `className` contains `lsx-term-` (research D6)
- [x] T018 [US3] Implement `Term_Meta::maybe_hide_term_wrapper( $content, $parsed_block, $block_obj )` in `includes/classes/blocks/class-term-meta.php`: match `lsx-term-([a-z0-9_-]+)-wrapper` on the four blocks, resolve the term from `$block_obj->context`, return `''` when `get_raw()` is empty or no term resolves; images valid only if `wp_attachment_is_image()` (data-model.md `TermWrapper.className`, `TermWrapper.state`)
- [x] T019 [US3] Tests in `tests/php/TermMetaBindingTest.php`: empty `thumbnail` hides only the image; empty `tagline` hides only the paragraph; placeholder setting on still hides; a `core/group` wrapper hides with its children; a term with a tagline keeps `lsx-term-tagline-wrapper` (guards T017)

---

## Phase 6: User Story 4 — Hand-written bindings for any key (P2)

**Goal**: tsp-plugin keys work with no Tour Operator code per key.

**Independent test**: quickstart step 5.

- [x] T020 [US4] Tests in `tests/php/TermMetaBindingTest.php` (added with PR 1 and 2): `subheading` in a `core/heading` on a `travel-style` term; `page-image` and `page_image` images, each requested by both spellings; a key on a taxonomy registered only inside the test
- [x] T021 [P] [US4] Write `docs/term-meta-bindings.md`: source args, resolution order, wrapper class rule, filter, and the example markup from contracts/term-meta-binding.md (including the tsp-plugin cases)

---

## Phase 7: User Story 5 — Editor clarity (P3)

**Goal**: Bound blocks show a readable label in the editor.

**Independent test**: spec US5 scenarios.

- [x] T022 [US5] In `src/js/term-meta-source.js` (imported by both variations), register the editor source with `wp.blocks.registerBlockBindingsSource( { name: 'lsx/term-meta', label, usesContext: [ 'termId', 'taxonomy' ], getValues } )` returning "Term {key}" placeholders; skip when the function is missing
- [x] T023 [P] [US5] Jest test in `tests/js/term-meta-source.test.js` that the source registers when available and is skipped when not

---

## Phase 8: Polish and cross-cutting

- [x] T024 [P] Add a changelog entry (≤250 characters, linked to the PR) in `changelog.md`
- [x] T025 Run `npm run build`, `npm run test:php:all`, `npm run test:unit`, PHPCS on the changed PHP files
- [x] T026 Regression pass from quickstart step 6 (post tagline, hero `banner`, term description unchanged) on the Studio site
- [ ] T027 Update TSP-118 in Linear: tsp-plugin gets example markup instead of variations; link the PR and `docs/term-meta-bindings.md`

---

## Dependencies

- Phase 1 → Phase 2 → US1 → (US2, US3 in parallel) → US4 → US5 → Polish.
- US2 needs only T009/T010 from US1. US3 needs T005–T007 and can start once US1's PHP (T009, T010) is in.
- US5 is independent of US2–US4 and can be dropped without affecting the front end.

## Parallel examples

- Phase 2: T008 alongside T007 once T005/T006 are in.
- US1: T011–T014 (four separate files) in parallel with T009/T010.
- US4: T021 docs in parallel with T020 tests.

## Implementation strategy

1. MVP: Phases 1–3 plus T017 (so the existing post rule cannot blank term blocks).
2. Then US3 (hiding) and US2 (Terms Query check): this meets every TSP-118 acceptance check.
3. US4 docs unblock the tsp-plugin markup; US5 is a nice-to-have.

## Summary

| Phase | Tasks |
|---|---|
| Setup | 2 |
| Foundational | 6 |
| US1 (P1) | 7 |
| US2 (P1) | 1 |
| US3 (P1) | 3 |
| US4 (P2) | 2 |
| US5 (P3) | 2 |
| Polish | 4 |
| **Total** | **27** |
