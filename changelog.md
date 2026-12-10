# Changelog

## [Unreleased]

### Added

#### Block Bindings
- **`lsx/term-meta` block bindings source** - binds any term meta key on any taxonomy to a paragraph, heading or image, using the term of a Terms Query item or the term archive being viewed - TSP-118
- **Term wrappers** - a group, paragraph, heading or image with the class `lsx-term-{key}-wrapper` is hidden when the term has no value for that key, so hand-written blocks need no variation - TSP-118
- **Term Tagline and Term Featured Image variations** - paragraph and image variations bound to a term's Tagline and Featured Image fields, for taxonomy templates and Terms Query blocks - TSP-118

#### WP-CLI
- **`wp tour-operator normalise-relationships`** - converts relationship meta held across multiple rows into the single serialised array in bulk, for sites that would otherwise wait for every affected post to be re-saved. Supports `--dry-run` and `--key=<key>` - Issue [#1363](https://github.com/lightspeedwp/tour-operator/issues/1363)
#### Structured Data (JSON-LD)
- **Schema 2.2 graph pieces for Tour, Accommodation and Destination** - New `lsx\schema\pieces\Trip` (`TouristTrip`), `Accommodation` (`LodgingBusiness`) and `Destination` (`TouristDestination`) classes map the approved Schema 2.2 fields, with tourism facts that have no schema.org property output as `additionalProperty` `PropertyValue` nodes. The pieces join the Yoast SEO graph when Yoast is active and print a standalone JSON-LD block when it is not - Issue [#1143](https://github.com/lightspeedwp/tour-operator/issues/1143), PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148), TO-137
- **Shared schema helpers** - `lsx\schema\Helpers` provides price normalisation, ISO 8601 duration/date/time formatting, month labels and `PropertyValue` builders, covered by `tests/php/SchemaHelpersTest.php` - PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148)
- **Schema filters** - `lsx_to_schema_trip_data`, `lsx_to_schema_accommodation_data` and `lsx_to_schema_destination_data` filter each piece's output; `lsx_to_official_rating_types` controls which rating types map to `starRating` (TGCSA and Hotelstars Union by default); `lsx_to_schema_month_labels` overrides month labels - PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148)

#### FAQ
- **FAQ template part area** - Registers a `faq` template part area alongside `fast-facts` and `modals`, so FAQ template parts can be grouped in the Site Editor - TO-138

#### Filters
- **Breadcrumb Links Override** - added a `lsx_to_breadcrumb_links` filter in `Frontend::get_breadcrumb_links()`, applied to the final crumbs array before it is returned, to allow 3rd party plugins to alter or extend Tour Operator breadcrumb links.

### Fixed

#### Structured Data (JSON-LD)
- **HTML entities in schema names** - the Trip, Accommodation and Destination pieces took names from `get_the_title()`, which returns HTML, so a title such as "Samburu & Mara" was output as `Samburu &amp; Mara`. Names now come from `Helpers::post_title()`, which decodes entities and removes tags
- **Schema descriptions use the SEO description** - the Trip, Accommodation and Destination pieces used the excerpt, or else the start of the post content, where a heading ran into the next paragraph ("Where the Kalahari meets the water The Okavango Delta…"). The new `Helpers::post_description()` uses the SEO description saved for the post (Yoast SEO, or SEO Engine when Yoast is not active), then the excerpt, then the content with each heading ended as a sentence. The result can be changed with the new `lsx_to_schema_description` filter

#### Breadcrumbs
- **Destination breadcrumbs failed Google's Rich Results Test** - a destination's trail had a "Destinations" step with no link when the destination post type has no archive, and Google rejects a BreadcrumbList when any step before the last has no link. The continent step linked to a query-string address (`/?taxonomy=continent&term=africa`) because the continent taxonomy has no public archive. Steps without a link are now left out of the destination, accommodation, tour and archive trails, and the continent step is added only when the taxonomy is publicly viewable (new `lsx\legacy\Breadcrumb_Links` helper)
- **`Undefined property: lsx\legacy\Frontend::$breadcrumb_props_initialized` warning** - `init_breadcrumb_properties()` read a flag that was never declared on the class, so every page that built Yoast breadcrumbs logged a PHP warning (and a deprecation for the dynamic property on PHP 8.2+). The flag is now declared as `private bool $breadcrumb_props_initialized = false`

#### Modals
- **Forms inside Modal Button modals did not load** - `Modals::output_modal_contents()` ran every modal through `wpautop()` and printed it through `wp_kses()`, which encodes the text inside `<script>` tags (`&&` became `&amp;&amp;`). Gravity Forms' inline scripts then failed, so forms with conditional logic stayed hidden and other inline form scripts (such as filling hidden UTM fields) did not run. Template parts registered by `register_modal_content()` for the Modal Button block are now printed as rendered by `do_blocks()`, as WordPress prints any template part. Travel information modals and the connected-list detail modals keep their existing handling - TO-297, Issue [#1438](https://github.com/lightspeedwp/tour-operator/issues/1438)
- **Hidden forms in a modal never initialised** - `showModal()` only sets the dialog's `open` attribute, and Gravity Forms waits for a `class` or `style` change inside `<body>` before it initialises a form that loaded hidden. `modals.js` now adds an `is-open` class to the dialog when it opens and removes it when it closes - TO-297, Issue [#1438](https://github.com/lightspeedwp/tour-operator/issues/1438)
- **Modal close icon cropped** - `get_modal_allowed_html()` allowed `viewBox` on SVGs, but kses compares lower-case attribute names, so the close button's SVG lost its `viewBox`. `viewbox` is now allowed too - TO-297, Issue [#1438](https://github.com/lightspeedwp/tour-operator/issues/1438)

#### Structured Data (hAtom)
- **Tour Operator posts read as incomplete hAtom entries** - WordPress adds the `hentry` class to every post, so each tour, accommodation, destination and extension item in a query loop was reported by the Schema Markup Validator as an hAtom blog entry missing `entry-title`, `updated` and `author`. `hentry` is now removed from Tour Operator post types on the front end; their JSON-LD schema describes them instead. Other post types keep it, and the `lsx_to_remove_hentry` filter can keep it for a Tour Operator post

#### Post Connections
- **Fatal error when saving a post that drops a connection** - `remove_connected_id()` passed the raw result of `get_post_meta( $id, $key, true )` to `array_diff()`. Where the reciprocal relationship meta is stored as one row per connected ID rather than a single serialised array, that result is a string and PHP 8 raised `Uncaught TypeError: array_diff(): Argument #1 ($array) must be of type array, string given`, aborting the save and triggering WordPress recovery mode. Relationship meta is now read and written through a new `lsx\legacy\Relationship_Meta` helper that reads every row for a key and flattens both storage shapes - Issue [#1363](https://github.com/lightspeedwp/tour-operator/issues/1363)
- **Connections silently half-removed on multi-row meta** - disconnecting a post wrote the new list with a `$prev_value` argument, which restricts the update to rows matching the old value. On a key holding several rows only one was rewritten and the rest survived, leaving the connection partly in place. Relationship keys are now rewritten as a single serialised array, so a key in the older multi-row shape repairs itself the next time it is saved - Issue [#1363](https://github.com/lightspeedwp/tour-operator/issues/1363)
- **Warning when clearing every connection on a field** - the branch handling "all connections removed" iterated the previous values without the array normalisation applied elsewhere in `cpt_relations()`, warning `foreach() argument must be of type array|object` and skipping the cleanup when the meta was a scalar - Issue [#1363](https://github.com/lightspeedwp/tour-operator/issues/1363)
- **Editor showing only one connection on multi-row meta** - CMB2 reads meta as a single value, so a relationship field whose meta was stored as one row per connected ID displayed only the first connection, and saving wrote that one value over all the others. The connection fields now feed CMB2 every stored row via `cmb2_override_{$field_id}_meta_value` - Issue [#1363](https://github.com/lightspeedwp/tour-operator/issues/1363)
- **Row duplication on the edited post's own relationship key** - CMB2 saves with `update_post_meta()`, which rewrites every existing row for a key, so saving a post whose relationship meta was held across several rows produced that many rows each holding the full array. The key is now collapsed before CMB2 writes it - Issue [#1363](https://github.com/lightspeedwp/tour-operator/issues/1363)
#### Structured Data (JSON-LD)
- **Schema never joined the Yoast SEO graph** - the Yoast integration was gated on the `WPSEO_Graph_Piece` interface, which Yoast removed in version 14, so with Yoast active the plugin printed a second, separate JSON-LD block and the Tour lost its `provider` and `#primaryimage` reference. Yoast is now detected by `WPSEO_VERSION` and the pieces are registered directly on `wpseo_schema_graph_pieces`. The adapter wrapper has been removed, which also stops all three pieces sharing a single Yoast piece identifier. The primary image `@id` now uses Yoast's current `Schema_IDs` class via `Helpers::primary_image_hash()` - Issue [#1143](https://github.com/lightspeedwp/tour-operator/issues/1143), PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148), TO-137
- **Tour itinerary days missing from schema** - the itinerary repeatable group is stored as a single serialised row, but the Trip piece read it as one row per day, so no `subTrip` days (or their accommodation and destination stops) were output. It is now read as a single row - Issue [#1143](https://github.com/lightspeedwp/tour-operator/issues/1143), PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148), TO-137
- **Tour Duration and Ends in missing from schema** - the Trip piece appended Duration and Ends in to `additionalProperty`, then replaced the whole array with the remaining tour fields, so both values were dropped. The arrays are now merged - PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148), TO-137
- **Messy tour Highlights, Included and Not included values** - these WYSIWYG fields were output with raw line breaks, tabs, `&nbsp;` and nested-list whitespace. A new `Helpers::html_to_list()` splits them into clean items (one per list item, paragraph or line), output as a JSON array, or a plain string for a single item. `Helpers::strip_to_text()` now also collapses whitespace and separates paragraphs, which cleans up descriptions, group size and destination travel information - TO-137
- **`additionalProperty` not valid on `TouristTrip`** - schema.org does not define `additionalProperty` for `TouristTrip`, so tours with a price are now typed `["TouristTrip", "Product"]`. Tours without a price stay `TouristTrip`, because Google reports an error for a `Product` with no `offers`, `review` or `aggregateRating` - TO-137
- **Accommodation with no address missing from Google rich results** - an accommodation whose location had no address output a `LodgingBusiness` without `address`, which Google requires for a local business rich result. The address is now built from the attached destination as a `PostalAddress`: the top-level destination is the country, the attached destination the locality, and a middle level, if any, the region. A destination with an unpublished parent is not used, so a lower level is never output as the country. A new `Helpers::postal_address_from_places()` builds it, and the `lsx_to_schema_accommodation_destination_address` filter can change it. An address entered on the accommodation still takes priority - TO-28

#### Maps
- **Destination page Google Maps placeholder did not open** - clicking "Click here to display the map" fetched the Google Maps API and marker-cluster script ad hoc via `jQuery.getScript()`, racing with `maps.js`'s own script dependencies and frequently calling `google.maps.Map()` before the API had finished loading, so the map never rendered. The Google Maps API and marker-cluster scripts are now registered as proper dependencies of `lsx_to_maps` (`Maps::register_assets()`, hooked to `wp_enqueue_scripts`) and enqueued together via a single `wp_enqueue_script( 'lsx_to_maps' )` once `map_output()` actually renders a map, so WordPress loads and orders all three scripts itself; the placeholder's click handler now calls `LSX_TO_Maps.initThis()` directly instead of re-fetching the API - LS-4170
- **Map data attributes could be read from the wrong element** - the "Map Container" group and its inner "Map Details" group both carried the `lsx-map` class, so `maps.js` and `Bindings::render_map_block()`'s `class="lsx-map"` string rewrite could each target either element. The data-carrying element is now `.lsx-map-details`, scoped inside `.lsx-map`, and `maps.js` reads its `data-*` attributes from that nested selector; the class-string rewriting workaround in `render_map_block()` has been removed - LS-4170
- **Map details were briefly visible before the placeholder was clicked** - the hidden state depended on a `hidden` utility class applied through PHP string matching against the rendered block markup; the "Map Details" group now sets `display:none` directly, so hiding no longer depends on that PHP-side patch - LS-4170

#### Test tooling
- **`phpunit-simple.xml` ran no tests at all** - the suite pointed at a `<directory>` with no `suffix` attribute, and PHPUnit only discovers files ending in `Test.php`, whereas the files here were named `Test*.php`. Every run reported "No tests executed" and `composer test` passed without executing a single test, which is also why CI carried a hand-maintained list of test files. Test files now follow PHPUnit's `*Test.php` convention with class names to match, so discovery needs no workaround and collects only real test files - a new test file is picked up simply by being named correctly.
- **A test file could silently end a whole run having executed nothing** - `ItineraryEditorPerformanceTest` requires `includes/metaboxes/config-tour.php`, which opens with an `ABSPATH` guard that calls `exit`. Run on its own it terminated PHPUnit with exit code 0 and zero tests, reporting success; in a full run it only worked because another test file happened to define `ABSPATH` first, so anything queued after it could have been skipped just as silently. The shared stub these tests load now defines `ABSPATH` itself.
- **PHPUnit exited non-zero without a coverage driver** - `phpunit-simple.xml` configured coverage report output, which makes PHPUnit emit a runner warning and exit 1 when neither Xdebug nor PCOV is installed. Coverage is now requested on the command line by `composer test:coverage`.
- **CI and the composer scripts ran an enumerated file list** - both now run `phpunit-simple.xml`, so new test files need no edit here. This alone raised the standalone run from 29 tests to 33, because `QueryLoopFeaturedCacheTest` was standalone-capable but had never been in CI's list.
- **A `vendor` symlink could be committed** - `.gitignore` had `vendor/`, which does not match a symlink named `vendor`; sharing one Composer install across git worktrees is a normal pattern, so `/vendor` is now ignored too.

#### Data Integrity
- **Fatal error deleting any post that has meta** - `Query_Loop` registered its four-argument `maybe_flush_featured_cache_on_meta_change()` callback on the legacy `deleted_postmeta` hook, which passes only the meta IDs. WordPress therefore called a four-argument method with one argument, raising `ArgumentCountError: Too few arguments`. Every path reaching `delete_metadata_by_mid()` fatalled, `wp_delete_post()` included, so deleting a post with any postmeta was a hard fatal regardless of the meta key - the callback's own `$meta_key` guard is never reached, because the error happens on invocation. Now uses the canonical `deleted_post_meta`, which passes four arguments - Issue [#1370](https://github.com/lightspeedwp/tour-operator/issues/1370)
- **Featured cache not busted when the flag was first set** - the same block registered `added_postmeta`, which is not a WordPress hook at all, so the registration was a silent no-op. Writing `featured` for the first time on a post (`add_post_meta` rather than `update_post_meta`) left the cache generation unbumped, and the featured blocks kept serving a stale list until the TTL expired - exactly the staleness the caching work was added to prevent. Now uses `added_post_meta` - Issue [#1370](https://github.com/lightspeedwp/tour-operator/issues/1370)

#### Query Loops
- **Featured blocks rendered nothing** - The `Featured Tours`, `Featured Destinations` and `Featured Accommodation` variations (and `featured-review` / `featured-special` / `featured-team` in the add-ons) were stripped from the front end entirely — wrapper, heading and grid — since 2.2.0. The post-type-existence guard added in 2.2.0 ran against every key reaching the `default:` arm of `Query_Loop::maybe_hide_varitaion()`, but only `{$to}-related-{$from}` keys encode a post type in their first segment. `post_type_exists( 'featured-tours' )` is always false, so the block was always discarded. The guard is now scoped to `-related-` keys, preserving its original purpose of hiding related queries whose add-on plugin is deactivated - Issue [#1284](https://github.com/lightspeedwp/tour-operator/issues/1284)
- **Featured query returned every post when nothing was featured** - `Query_Loop::featured_query()` overwrote `meta_query` and wrapped its single clause in an `OR` relation. Once `Post_Visibility::filter_query_block_args()` appended its hide-from-listings group on the same filter, the query became "featured **OR** not-hidden", which matches everything. The corrupted query only executed when the featured set was empty (no `posts_pre_query` short-circuit), so an empty Featured block would have rendered the entire archive. The clause is now appended to any existing `meta_query` and joined with `AND` - Issue [#1284](https://github.com/lightspeedwp/tour-operator/issues/1284)
- **Featured blocks ignored "Hide from Listings"** - `find_featured_items()` snapshotted its result set on `query_loop_block_query_vars` at priority 1, before `Post_Visibility` appended its clause at priority 10, and `posts_pre_query` then served that snapshot. Items flagged *Hide from Listings* consequently still appeared in Featured blocks. `Query_Loop::query_args_filter()` now runs at priority 20 so the snapshot is built from the fully filtered query args - Issue [#1284](https://github.com/lightspeedwp/tour-operator/issues/1284)

#### Data Integrity
- **Itinerary featured image URL corruption** - CMB2's default sanitizer was overwriting a valid attachment URL/ID in the itinerary `featured_image` field on every save, corrupting it into a non-functional value. A dedicated sanitization callback now resolves and stores the correct URL and attachment ID instead.

#### Performance
- **Featured query loop re-scanned wp_postmeta on every render** - `find_featured_items()` ran its `meta_query` as a fresh, uncached `WP_Query` on every render of every Featured Tours/Destinations/Accommodation block variation, with no caching layer anywhere in the path. On a site with a non-trivial `wp_postmeta` table this multi-joins the table once per meta_query clause; observed on a production incident at ~2.1M rows examined per call, 2.0-2.8s each, hit on effectively every front-end page load. Now cached through WordPress transients (using the object cache when a persistent backend is configured, falling back to `wp_options` otherwise), keyed by the query args, with a persisted generation counter (an option, not a cache entry, so it survives an object-cache eviction/restart) bumped on the relevant meta/post-save events for near-immediate invalidation, plus a one-hour TTL as a backstop - Issue [#1327](https://github.com/lightspeedwp/tour-operator/issues/1327)

### Changed

#### Structured Data (JSON-LD)
- **Legacy schema output replaced** - `lsx\legacy\Schema` now only loads and registers the new graph pieces; the previous per-post-type schema classes in `includes/classes/legacy/schema/` (`LSX_TO_Schema_Graph_Piece`, `LSX_TO_Tour_Schema`, `LSX_TO_Accommodation_Schema`, `LSX_TO_Destination_Schema` and `lsx\legacy\Schema_Utils`) have been removed. The to-reviews, to-specials and to-team extensions only load their schema when `LSX_TO_Schema_Graph_Piece` exists, so they skip it rather than erroring; their schema is being updated separately - PR [#1148](https://github.com/lightspeedwp/tour-operator/pull/1148)

#### CI and dependency hygiene
- **Dependency updates moved from Dependabot to Renovate** - `.github/dependabot.yml` has been replaced by `renovate.json`, which keeps the same weekly Monday-morning schedule (Africa/Johannesburg), `area:dependencies` and `github_actions` labels, the six npm groups and the ignore on major `@babel/*` updates described below. Renovate also opens a weekly lock-file refresh PR so indirect dependencies stay current. Dependabot alerts and security updates stay on.
- **Grouped interdependent npm updates so peer conflicts stop recurring** - Dependabot opened a separate PR per package, so one member of a peer-linked toolchain could be bumped past its siblings and leave an unresolvable dependency tree that fails `npm ci` on every branch carrying it. That has broken CI four times (LS-1234, LS-2732, LS-2929, LS-3714), each a Babel package moving independently of `@babel/core`. `.github/dependabot.yml` now groups `@babel/*`, `@wordpress/*`, `eslint*`, `stylelint*`, `webpack*` and Playwright so each set moves as a unit, and ignores major updates for `@babel/*` specifically: Babel 8 only peer-accepts Babel 8 core, and this project's Babel setup comes from `@wordpress/babel-preset-default` via wp-scripts, so adopting it is a deliberate toolchain change rather than a dependency bump. Minor and patch updates still flow through the group.
- **CI now runs on pushes to `main`** - the `push` trigger covered `develop` and `2.1-trunk` only, so a dependency tree that could not install on `main` went unnoticed until someone opened a pull request against it and saw the install step fail.

#### Dependencies
- **Removed two unused devDependencies** - `@wordpress/eslint-plugin` was declared but nothing references it - there is no ESLint configuration anywhere in the repository, and `wp-scripts lint-js` supplies its own. `@wordpress/a11y` was declared but never imported. `eslint` itself is deliberately kept: removing it made npm satisfy a transitive peer requirement with a deprecated ESLint 9.39.5 at the root, so the declaration is what pins the root resolution to 10.9.1. Verified by re-running the full toolchain with them removed: `npm ci`, `npm run build`, `jest`, `lint:pkg-json` and `lint:version` all pass, and `lint:js` / `lint:css` report byte-identical pre-existing counts (676 and 218) to before the change. `webpack-cli` was also flagged as unused by `depcheck` but is genuinely required - the build prompts to install it when absent - so it stays.

#### Dead configuration files
- **Removed `.babel.config.cjs`** - Babel resolves `babel.config.js`, not `.babel.config.cjs`, so this file was never loaded. Confirmed with `babel.loadPartialConfig()`, which reports `babel.config.js` and zero plugins even under `envName: production`. Its `@wordpress/babel-plugin-makepot` step therefore never ran, and that package was not even declared as a dependency. POT generation is already handled by the `build:pot` script via `wp i18n make-pot`, so nothing is lost.
- **Removed `.stylelint.config.cjs`** - stylelint resolves `.stylelintrc.json` (and `stylelint.config.cjs`), not `.stylelint.config.cjs`. Confirmed with `stylelint --print-config`, which shows the rules from `.stylelintrc.json` and none of the BEM `selector-class-pattern` / `custom-property-pattern` rules this file defined. Those rules have never been enforced; adopting them is a deliberate change for a separate PR rather than a side effect of deleting a file nothing reads.

#### Compatibility
- **Tested up to WordPress 7.1** - WordPress 7.1 released 2026-08-19; `Tested up to` in the plugin header and `readme.txt` raised from 7.0 to 7.1. `Requires at least` stays at 6.7 (the minimum-supported floor, unaffected by a new release). No code changes required for compatibility.

#### Requirements
- **Minimum PHP version raised from 8.0 to 8.2** - PHP 8.0 and 8.1 have both reached end of life (2023-11-26 and 2025-12-31 respectively) and no longer receive security fixes. `Requires PHP` (plugin header, `composer.json`, `readme.txt`) now floors at 8.2, the earliest version still supported - matching what CI already tests against. `phpcs.xml.dist`'s PHPCompatibilityWP `testVersion` raised to match; confirmed no new compatibility findings from the change.

#### Versioning
- **All version sources reconciled on 2.2.0** - the plugin header and the readme `Stable tag` read `2.2`, `LSX_TO_VER` read `2.2.0`, and `package.json` was further behind still at `2.1.2`. Only `2.2.0` has ever existed as a git tag, and `10up/action-wordpress-plugin-deploy` derives the WordPress.org SVN tag from the git tag, so `Stable tag: 2.2` pointed at a tag that was never created. All four sources now read `2.2.0`.
- **Version drift now fails CI** - `npm run lint:version` (`scripts/check-version-sync.mjs`) asserts that the plugin header, the readme `Stable tag`, the version constant and `package.json` all agree, and runs on every push and pull request. It exits non-zero listing each source and its value, so these cannot drift apart again unnoticed.

#### Build toolchain
- **Node and npm requirements brought up to date** - `.nvmrc` pins Node 24.20.0 (the current Krypton LTS), and `engines` now requires `node >=24.20.0` to match it. `.nvmrc` says nothing about npm, so the npm floor is set separately, raised from `>=10.0.0` to `>=11.0.0`. A contributor on an older 24.x or on npm 10 is now told up front rather than finding out through a lockfile that will not reproduce.

### Security

#### Dependencies
- **All 9 Dependabot alerts cleared** - every one was a transitive dev dependency of `@wordpress/scripts` or `copy-webpack-plugin`, with no direct dependency to bump, so one-package-at-a-time updates could not close them: each moved a single lockfile entry that the next `npm install` resolved straight back. They are now constrained with `overrides` in `package.json`, so the constraint is declared once and holds across lockfile regeneration. The values below are caret ranges, not exact pins: they set a patched floor and let npm resolve upwards within the major.
  - `fast-uri ^3.1.6` - 4 high: SSRF via malformed IPv6 normalisation and via repeated hostname percent-decoding, host confusion via percent-encoded scheme normalisation and via skipped IDN canonicalisation.
  - `serialize-javascript ^7.0.5` - high RCE via `RegExp.flags` and `Date.prototype.toISOString()`, plus a moderate CPU-exhaustion DoS via crafted array-like objects.
  - `markdownlint-cli ^0.49.1` - `@wordpress/scripts` depends on `markdownlint-cli@^0.31.1`, which drags in `markdown-it@12` and `minimatch@3.0.8`. Overriding the parent clears the `markdown-it` smartquotes ReDoS and the `minimatch` `matchOne` backtracking alerts with a coherent tree, rather than forcing 2026 packages into a 2022-era parent. Nothing in this plugin runs `lint-md-docs`.
  - `sockjs > uuid ^11.1.1` - missing buffer bounds check in v3/v5/v6. Scoped to `sockjs` so the root `uuid` stays on 14.x for `@wordpress/blocks`.

#### Tooling
- **`npm run lint:css` runs again** - `.stylelintrc.json` extended `@humanmade/stylelint-config`, which is not installed, so stylelint aborted with a `ConfigurationError` before linting a single file. It now extends `@wordpress/stylelint-config`, already a dev dependency. The pre-existing rule violations this exposes are untouched and remain non-blocking, as `ci.yml` documents.

## [[2.2.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/2.2.0) - 2026-07-30

### Fixed

#### Performance
- **Tour itinerary edit screen load time** - Itinerary day rows now render collapsed (`'closed' => true`) and their WYSIWYG (TinyMCE) editors initialise lazily the first time a day is expanded, instead of all editors initialising on page load. Previously a tour with many days spawned one TinyMCE instance per WYSIWYG field per day at once (e.g. a 15-day tour = 45 editors), each re-fetching the full editor asset bundle and pushing edit-screen load times into the minutes. Load cost no longer scales with the number of itinerary days. All three itinerary WYSIWYG fields (Description, Included, Excluded) remain full rich-text editors.

### Added

#### Visibility Controls
- **Hide from Listings Toggle** - Added "Hide from Listings and Search" toggle in block editor Post Status sidebar for tour, accommodation, and destination post types. Hidden posts are excluded from category archives, taxonomy pages, search results, and Query Block custom queries. Hidden accommodation in day-by-day itineraries display title only without "View More" buttons in modals. Uses custom REST API endpoints for reliable meta updates and deletions - Issue [#TBD](https://github.com/lightspeedwp/tour-operator/issues/TBD)
- **Featured Toggle REST API** - Migrated Featured toggle to use the same REST API endpoints for consistent and reliable meta handling across all post types

#### Query Loops & Ordering
- **Custom Order Checkbox** - Added "Custom Order" checkbox control to Query block settings panel, allowing queries to preserve the exact order from multiselect fields or `post__in` arrays. Works with all query variations (tours, destinations, accommodations, reviews) - [Documentation](docs/query-ordering.md)
- **Custom Order Support for Slider Query** - Extended custom ordering functionality to the slider query block, enabling user control over post ordering in sliders
- **Query Ordering Documentation** - Added comprehensive documentation (`docs/query-ordering.md`) explaining two methods for custom ordering: checkbox control and automatic query variations

#### Filters
- **Block Visibility** - added in a `lsx_to_maybe_hide_variation_override` to allow 3rd party plugins to control the visibility.
- **Post Connections** - added in a `lsx_to_post_connections_value` allowing you to alter the data before it is returned to the block render function. (e.g strip out the tags).
- **Itinerary Meta** - added in a `lsx_to_itinerary_field_value` allowing you to alter the data before it is returned to the block render function. (e.g strip out the tags).
- **FacetWP Indexing** - added in a `lsx_to_facetwp_index_skip_row` to allow the user to skip certain items from being indexed.
- **Itinerary Room Basis Label** - added in a `lsx_to_room_basis_label` filter to allow 3rd party plugins to override the room basis label on itinerary items.
- **Itinerary Drinks Basis Label** - added in a `lsx_to_drinks_basis_label` filter to allow 3rd party plugins to override the drinks basis label on itinerary items.
- **Multi-Field Wrapper Groups** - added a `lsx_to_multi_field_wrappers` filter so 3rd party plugins can register their own "hide wrapper unless one of these meta fields has content" groups in Query Loop rendering, alongside the built-in `travel-information` group.
- **Map Location Override** - added a `lsx_to_has_maps_location` filter, applied per map type (tour, destination, continent archive) in `lsx_to_has_map()`, to allow 3rd party plugins to alter the location/connections data used to build a map before it is cached.
- **Custom Field Group Debugging** - added a `qm/debug` action around custom field binding lookups in `Bindings::get_custom_field_value()` to aid 3rd party plugins/debugging when building custom field groups (temporary debug output was removed before release).

#### Query Loops
- **Additional CPT Query Loop Support** - Added `featured-review`, `featured-special`, `featured-team`, `review-related-review`, `special-related-special`, and `team-related-team` query loop variations, extending featured/related query support beyond tour, accommodation, and destination to the review, special, and team content types.
- **Additional Map Attribute Keys** - Query Loop visibility checks for map blocks now also recognise the hyphenated `wetu-map` and `google-map` attribute keys, in addition to the existing `wetu_map`/`google_map`/`location` keys.

### Fixed

#### Editor & Navigation

- **Navigation Link variation labels for CPTs and taxonomies** - Added missing `item_link` and `item_link_description` labels plus explicit `show_in_nav_menus` support for Tour Operator content models and related taxonomies so they appear correctly in Navigation Link variations and link pickers - Issue [#922](https://github.com/lightspeedwp/tour-operator/issues/922), Issue [#923](https://github.com/lightspeedwp/tour-operator/issues/923)
- **Breadcrumb links priority and hierarchical structure** - Comprehensive breadcrumb improvements for Tour Operator content:
  - Increased Yoast SEO breadcrumb filter priority from 20 to 200 to ensure Tour Operator breadcrumb customisations take precedence over other plugins
  - Enhanced destination single page breadcrumbs to properly build hierarchical paths: Home → Destinations → Continent → Parent Destination → Current Destination
  - Added post type archive breadcrumbs for destination, accommodation, and tour archives with proper Home → Archive structure
  - Expanded taxonomy breadcrumb support from continent-only to include accommodation-brand, travel-style, and accommodation-type taxonomies, each linking to their respective post type archives
  - Renamed `continent_breadcrumb_links()` to `taxonomy_breadcrumb_links()` for better semantic clarity and added switch logic for multiple taxonomy types
  - Created new `archive_breadcrumbs_links()` method to handle post type archive breadcrumb generation
  - Fixed timing issue by moving `get_post_type_archive_link()` calls from constructor to `wpseo_breadcrumb_links` filter callback via new `init_breadcrumb_properties()` method, ensuring post types are registered and permalink structure is ready before generating archive URLs

#### Blocks

- **Wetu Map block variation** - Removed className from Wetu Map block variation to prevent style conflicts and reverted build version in index.asset.php for consistency

#### Maps

- **Map data caching** - Refactored `lsx_to_map()`/`lsx_to_has_map()` in `includes/template-tags/maps.php` to resolve and cache the fully-built map render args (not just raw location data) in the `_location` transient, reducing duplicate arg-building work across tour, destination, region, and continent map contexts
- **Destination map zoom for auto-clustered maps** - `Bindings::get_wetu_map_link()` now sets an explicit zoom when a destination's accommodation cluster resolves to a single point, rather than relying on the map auto-calculating around a single marker
- **Destination default map zoom** - Increased the default zoom for the generic map binding from 5 to 15 for a closer initial view
- **Custom field group debug statements** - Removed temporary `qm/debug` calls added while building the 3rd-party custom field group support

#### Layout & Styling

- **Archive query loop padding** - Added top and bottom default padding to archive query loops and taxonomy archives for consistent spacing
- **Card text clipping** - Fixed text clipping issues in cards to ensure all content is visible
- **Booking validity wrapping** - Fixed booking validity text to wrap to next row when needed for better mobile responsiveness
- **Slider width in collapsed mobile sections** - Refreshed Slick slider layout after opening collapsed mobile sections so slide widths recalculate correctly instead of rendering at zero width.
- **Sticky menu overflow** - Fixed overflowing sticky menu to prevent layout issues
- **Sticky menu offset selector positioning** - Fixed sticky menu overlap with additional sticky headers by applying the configured offset selector height to the sticky menu top position at runtime
- **Fast facts rating display** - Fixed rating display in fast facts section and ensured dots are properly rendered as circles in the slider
- **Social sharing alignment** - Vertically aligned social sharing toolbar for consistent positioning
- **Destination button styles** - Ensured core WordPress button styles are loaded on single destination pages for consistent button appearance
- **Accommodation rating display** - Wrapped rating stars in a div container for better styling control in accommodation template
- **Accommodation price display** - Added price information to single accommodation template with improved layout for better presentation
- **Rating stars styling** - Added new styles for rating stars display with improved spacing and alignment in accommodation info section

#### Itinerary

- **Itinerary connected field term list** - Fixed term list retrieval in `lsx_to_itinerary_connected_field()` by normalising the data array with `array_values()` before extracting the first element, ensuring `get_the_term_list()` always receives a valid post ID rather than a potentially non-zero-indexed array offset

#### Query Loops & Filtering

- **Query Block Class Detection** - Improved reliability of query block class detection by checking `innerHTML` instead of `attrs['className']`, ensuring custom classes like `on-sale`, `parents-only`, and `custom-order` are properly detected even when applied via block variations or programmatically
- **Post__in Ordering Filter** - Added new `lsx_to_query_orderby_post__in` filter hook and `enable_post_in_ordering()` method to allow third-party control over when queries should preserve `post__in` order
- **On sale query loops** - Fixed query loop filtering to properly detect and display tours marked as "on sale". Changed the checkbox functionality for adding/removing the on-sale class. - PR [#1008](https://github.com/lightspeedwp/tour-operator/pull/1008)
- **Filter by On Sale visibility** - Restricted "Filter by On Sale" checkbox to only display in query loop settings when post type is set to 'tour'. - PR [#1009](https://github.com/lightspeedwp/tour-operator/pull/1009)
- **Terms Query slider support** - Extended slider block controls and frontend slider initialisation to support the Terms Query block (`core/terms-query`) and term templates, while keeping tour-only on-sale behaviour limited to Query Loop.
- **Multi-field wrapper visibility** - Generalised the "hide wrapper unless a meta field has content" logic in `Query_Loop::render_query_loop_dynamic()` from a hard-coded `travel-information` check into a filterable, reusable `lsx_to_multi_field_wrappers` map

#### Facets & Filtering

- **Destination facet HTML rendering** - Guarded `destination_facet_html()` against a missing `$params['facet']['source']` key before checking it against the registered facet sources
- **Destination facet depth/parent hierarchy** - `destination_facet_render()` now rebuilds each facet value's `depth`/`parent_id` from the actual post hierarchy (and continent taxonomy, when the continent filter is enabled) instead of trusting FacetWP's indexed values, fixing incorrectly nested continent/country/region facet options
- **Facet depth comparisons** - Normalised `depth`/`parent_id` comparisons in `get_regions()`/`get_countries()` to consistent `(int)`/`(string)` casts, fixing sibling-depth matches that could fail due to mixed string/int types from FacetWP

### Enhancements

#### Frontend
- **Tour summary information** - Added price info and title in the tour summary section for better visibility
- **Block gap consistency** - Adjusted block gap spacing for improved visual consistency across templates
- **Travel information cards** - Increased padding for travel information cards to improve readability

#### Backend
- **Post Type Permalinks** - Extended the Taxonomy permalinks to handle Post Type Permalinks for the single and archive slugs.

#### Code Quality
- **Breadcrumb text and URL refactoring** - Extracted repeated breadcrumb text strings and post type archive URLs to class properties (`$home_text`, `$home_url`, `$destinations_text`, `$destinations_url`, `$tours_text`, `$tours_url`, `$accommodation_text`, `$accommodation_url`) initialized in the constructor. Improves code maintainability by declaring values once and reduces repeated function calls for better performance.
### Changed

#### Code Quality & Architecture

- **Content Model Loading Refactored** - Streamlined content model loading system to use JSON files more efficiently, improving data handling and initialisation process
- **Content Model Class Cleanup** - Removed unused methods and filters from `Content_Model` class, reducing codebase complexity and improving maintainability (removed 310+ lines of unused code)
- **JSON Initializer Removed** - Eliminated deprecated `Content_Model_JSON_Initializer` class and related loader files, consolidating functionality into `Content_Model_Manager` for a cleaner architecture
- **Permalink Handler Updated** - Updated permalink handling to work with refactored content model structure

### Removed

- **Review-related query loop blocks** - Removed the `review-related-accommodation`, `review-related-destination`, and `review-related-tour` blocks; this functionality has been migrated to the TO Reviews plugin

### Known Issues

- **Map zoom field type mismatch** - The `disable_auto_zoom` destination field renders as a checkbox when a Google Maps API key is configured, but as a numeric 0-15 select when it isn't, while the same stored meta value is read as a single consistent zoom by `maps.php`/`class-bindings.php`. Saving a destination with no API key configured can persist `0` and force the map to render fully zoomed out - needs a fix before release.
- **Wetu map blank on parent destinations and non-destination archives** - `Bindings::get_wetu_map_link()`'s accommodation-cluster case now reuses cached map connection data that can hold region/destination IDs rather than accommodation IDs (on parent destinations), and routes any post type archive into the same cluster path even though `lsx_to_has_map()` only builds cluster data for destination archives - needs a fix before release.
- **Empty continent archive map** - `lsx_to_has_map()`'s continent-archive branch doesn't fall back to `false` when no countries are found, so a continent with zero destinations still renders an empty cluster map rather than hiding it - needs a fix before release.

## [[2.1.1]](https://github.com/lightspeedwp/tour-operator/releases/tag/2.1.1) - 2026-01-05

### Fixed

#### Build & Deployment

- **Sticky Menu Block Filter File in Production** - Renamed `render.php` to `filters.php` in sticky-menu block and configured webpack to copy it to build folder using CopyWebpackPlugin. This ensures the mobile section headers filter is available in production releases (which only include the build/ folder). Added `function_exists()` check to prevent redeclaration errors - PR [#834](https://github.com/lightspeedwp/tour-operator/pull/834)

## [[2.1.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/2.1.0) - 2025-12-19

### Added

#### Build & Pattern Infrastructure

- **Pattern Registration Infrastructure** - Established directory structure and registration system for tour operator patterns with proper categorization and template support - PR[#803](https://github.com/lightspeedwp/tour-operator/pull/803), Issue [#795](https://github.com/lightspeedwp/tour-operator/issues/795)
- **Spacing Variables with Theme Inheritance** - Added CSS spacing variables (`--wp--preset--spacing--10` through `--wp--preset--spacing--80`) with zero-specificity fallbacks using `:where()` selector to ensure theme values take precedence while providing consistent rem-based fallback values for patterns and templates when theme doesn't define them PR [#818](https://github.com/lightspeedwp/tour-operator/pull/818)

#### Patterns

- **Section Header Pattern** - Added reusable section header pattern (`lsx-tour-operator/section-header`) with centered heading text flanked by horizontal separators for consistent section dividers across templates. Includes pattern overrides binding for easy customization - [#809](https://github.com/lightspeedwp/tour-operator/pull/809), Issue [#796](https://github.com/lightspeedwp/tour-operator/issues/796)
- **Review Card Pattern** - Added review card pattern for displaying review content with quotation icons and consistent formatting - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798), PR [#814](https://github.com/lightspeedwp/tour-operator/pull/814)

#### Template Parts

- **Template Parts Infrastructure** - Added `Template_Parts` registration class for auto-discovery and registration of template parts from the `parts/` directory with proper metadata, i18n support, and area assignment - [#809](https://github.com/lightspeedwp/tour-operator/pull/809), Issue [#796](https://github.com/lightspeedwp/tour-operator/issues/796)
- **Fast Facts Template Parts** - Created fast facts template parts for tour, accommodation, and destination single templates with comprehensive information display including duration, price, facilities, location, and quick reference details - [#809](https://github.com/lightspeedwp/tour-operator/pull/809), Issue [#796](https://github.com/lightspeedwp/tour-operator/issues/796)
  - `fast-facts-tour.html` - Tour information including duration, price, group size, booking validity, destinations, travel styles, and enquiry button
  - `fast-facts-accommodation.html` - Accommodation details including rating, number of rooms, facilities, check-in/out times, location, and accommodation type
  - `fast-facts-destination.html` - Destination overview including country, travel styles, and best time to visit
- **Modal Template Parts** - Created modal template parts for preview functionality across tour operator post types with customizable content display - [#809](https://github.com/lightspeedwp/tour-operator/pull/809), Issue [#796](https://github.com/lightspeedwp/tour-operator/issues/796)
  - `modal-tour.html` - Tour preview modal with featured image, title, tagline, excerpt, and destinations
  - `modal-accommodation.html` - Accommodation preview modal with featured image, title, tagline, excerpt, location, and facilities
  - `modal-destination.html` - Destination preview modal with featured image, title, and excerpt
  - `modal-enquiry.html` - Enquiry form modal placeholder for contact functionality

#### New Blocks

- **Icons Block** - Added new icons block for improved icon management and display capabilities - [#547](https://github.com/lightspeedwp/tour-operator/pull/547), Issue [#548](https://github.com/lightspeedwp/tour-operator/issues/548)
- **Banner Cover Block** - New block that pulls the image set in the Banner Image custom field for dynamic banner display - [#604](https://github.com/lightspeedwp/tour-operator/pull/604)
- **Tagline Block** - New block that pulls text from the Tagline custom field for consistent branding - [#604](https://github.com/lightspeedwp/tour-operator/pull/604)
- **Sticky Menu Block** - Added sticky navigation menu block with desktop and mobile navigation support for single post templates, includes anchor support and section group functionality - [#684](https://github.com/lightspeedwp/tour-operator/pull/684), Issue [#496](https://github.com/lightspeedwp/tour-operator/issues/496)
- **TO Videos Block** - Added YouTube video gallery block for displaying videos on tours, accommodation, and destination templates in a professional gallery layout - [#598](https://github.com/lightspeedwp/tour-operator/pull/598), Issue [#397](https://github.com/lightspeedwp/tour-operator/issues/397)
- **Check-in/Checkout Time Icon Blocks** - Added icon-based blocks (replacing images) for check-in and checkout times with filters to display only on relevant post types (accommodation) and related templates - [#645](https://github.com/lightspeedwp/tour-operator/pull/645)
- **Unit Blocks** - Added comprehensive unit blocks functionality with refined assets and WordPress coding standards alignment - [#815](https://github.com/lightspeedwp/tour-operator/pull/815)

#### Features & Integrations

- **Tour Expiration with Action Scheduler** - Integrated Action Scheduler to automatically expire tours and set them to draft status. Works with any plugin using Action Scheduler as a vendor including WooCommerce, PublishPress, and Action Scheduler plugin - [#490](https://github.com/lightspeedwp/tour-operator/pull/490)
- **Modal Support for Blocks** - Added modal functionality support to various blocks for enhanced user interaction - Issue [#488](https://github.com/lightspeedwp/tour-operator/issues/488)
- **Related Post Connections** - Added CMB2 metaboxes for related post connections to single posts, enabling better content relationships - [#596](https://github.com/lightspeedwp/tour-operator/pull/596), Issue [#595](https://github.com/lightspeedwp/tour-operator/issues/595)
- **Terms Query Block** - Allowing the use of the permalink and featured image blocks inside the Terms Query -  - [#776](https://github.com/lightspeedwp/tour-operator/pull/776)

#### Filters & Extensibility

- **Core Featured Image Block Integration** - Added comprehensive filtering system for core/post-featured-image block to support taxonomy images. New filters: `lsx_to_taxonomy_images_featured_image_id`, `lsx_to_taxonomy_images_featured_image_size`, `lsx_to_taxonomy_images_featured_image_attr`, and `lsx_to_taxonomy_images_featured_image_html` to enable complete customization of taxonomy-based featured image display with support for term meta 'thumbnail' field - [#776](https://github.com/lightspeedwp/tour-operator/pull/776)
- **Destinations Filtering** - Added filter `lsx_to_{$key}_include_destinations` to allow disabling of destinations when searching for related content - [BH-74](https://www.bugherd.com/projects/430995/tasks/74)
- **Facility Block Links Control** - Added filter `lsx_to_accommodation_facilities_should_link` to optionally disable facility block links - [#608](https://github.com/lightspeedwp/tour-operator/pull/608)
- **Query Block Ordering** - Added filter to allow ordering of query blocks by `post__in` parameter for custom content ordering - [#653](https://github.com/lightspeedwp/tour-operator/pull/653), Issue [#123](https://github.com/lightspeedwp/tour-operator/issues/123)
- **Travel Information Filters** - Added filter `lsx_travel_information_excerpt_length` to control character length for travel information excerpts - [#663](https://github.com/lightspeedwp/tour-operator/pull/663)
- **Travel Information Modal Control** - Added filter `lsx_travel_information_modal_enable` to optionally disable travel information modal functionality - [#663](https://github.com/lightspeedwp/tour-operator/pull/663)
- **Query Loop Arguments** - Added filter `lsx_to_query_loop_query_args_{$key}` to allow third-party plugins and themes to alter query arguments in Query_Loop class - [#675](https://github.com/lightspeedwp/tour-operator/pull/675)

### Enhancements

#### Template Refactoring

- **Complete Template System Modernization** - Refactored all archive and single templates to use patterns and template parts instead of hardcoded HTML, enabling full Site Editor customization - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798), PR [#814](https://github.com/lightspeedwp/tour-operator/pull/814)
  - Updated `single-tour.html` with pattern-based sections (sticky menu, itinerary, gallery, reviews)
  - Updated `single-accommodation.html` with pattern-based layout (units, gallery sections)
  - Updated `single-destination.html` with travel information and gallery patterns
  - Updated `single-country.html` and `single-region.html` templates
  - Updated all archive templates (`archive-tour.html`, `archive-accommodation.html`, `archive-destination.html`, `archive-review.html`)
  - Replaced hardcoded inline styles with WordPress CSS variables (`var(--wp--preset--*)`)
  - Implemented responsive spacing using WordPress spacing scale
  - Added placeholder image fallback for posts without featured images
  - Improved sticky menu behavior with proper sticky positioning
  - Fixed travel information section visibility (hides when no cards are visible)
  - Cleaned up queryIDs and local development paths from templates

#### Block System Improvements
- **Fast-Facts Meta Display Enhancement** - Implemented single-line display for fast-facts and meta data blocks with bold prefixes for improved clarity. Enhanced 20+ blocks including duration, travel styles, accommodation type, check-in/out times, ratings, and language blocks with consistent prefix formatting and responsive layout improvements - [#802](https://github.com/lightspeedwp/tour-operator/pull/802), Issue [#514](https://github.com/lightspeedwp/tour-operator/issues/514), Issue [#433](https://github.com/lightspeedwp/tour-operator/pull/433)
- **Sticky Menu Mobile UX** - Improved mobile user experience by opening the first section by default on mobile devices for better initial content visibility - [#817](https://github.com/lightspeedwp/tour-operator/pull/817)
- **Sticky Menu Positioning** - Enhanced sticky menu width constraints to match default section width and improved scroll spy computing for more accurate section-to-menu item synchronization - [#817](https://github.com/lightspeedwp/tour-operator/pull/817)
- **Block List Modernization** - Updated block structure by breaking out monolithic blocks from assets folder into individual files with dedicated block.json files for better organization and maintainability - [#489](https://github.com/lightspeedwp/tour-operator/pull/489)
- **Conditional Block Registration** - Extracted conditional block registration logic to a separate utility file for easier maintainability and reusability - [#696](https://github.com/lightspeedwp/tour-operator/pull/696)
- **Tour Blocks Metadata** - Enhanced tour-related blocks with comprehensive metadata, improved internationalization, descriptions, keywords, and custom SVG icons for better searchability - [#696](https://github.com/lightspeedwp/tour-operator/pull/696), [#667](https://github.com/lightspeedwp/tour-operator/pull/667)
- **Destination Blocks Metadata** - Enhanced destination block variations with comprehensive metadata and conditional registration for destination-specific posts/pages - [#697](https://github.com/lightspeedwp/tour-operator/pull/697), [#656](https://github.com/lightspeedwp/tour-operator/pull/656), Issue [#691](https://github.com/lightspeedwp/tour-operator/issues/691)
- **Accommodation Blocks Metadata** - Enhanced accommodation related blocks (Rating, Special Interests, Spoken Languages, Suggested Visitor Types, Minimum Child Age) with comprehensive metadata, improved internationalization, descriptions, keywords, and schema compliance - [#763](https://github.com/lightspeedwp/tour-operator/pull/763), [#625](https://github.com/lightspeedwp/tour-operator/pull/625), Issue [#692](https://github.com/lightspeedwp/tour-operator/issues/692), Issue [#624](https://github.com/lightspeedwp/tour-operator/issues/624)
- **Block Icons Update** - Updated block icons for various block variations with custom SVGs for: dress, facilities, health, ends-in, departs-from, climate, transport - [#579](https://github.com/lightspeedwp/tour-operator/pull/579), Issue [#563](https://github.com/lightspeedwp/tour-operator/issues/563)
- **Itinerary Block Refactoring** - Refactored itinerary block registration logic and integrated day-by-day block functionality directly into the itinerary block for better maintainability and functionality - Issue [#783](https://github.com/lightspeedwp/tour-operator/issues/783)
- **Google Map Block Enhancements** - Enhanced Google Map block with improved localization support, better example content, and refined block metadata for consistent international display - Issue [#783](https://github.com/lightspeedwp/tour-operator/issues/783)
- **Number of Rooms Block Metadata** - Enhanced Number of Rooms block with comprehensive metadata, improved examples, and better internationalization support for accommodation templates
- **Permalink Button and More Link Blocks** - Fixed registration issues for permalink-button and more-link blocks to ensure proper functionality and consistent behavior across templates
- **Block Structure Standardization** - Standardized all block variations to use consistent registration patterns, examples, and metadata structure for improved maintainability and better user experience in the block editor - Issue [#770](https://github.com/lightspeedwp/tour-operator/issues/770)
- **Conditional Block Registration System** - Refactored all destination, accommodation, and tour blocks to use the conditional registration utility, ensuring blocks appear only in relevant post type contexts for cleaner editor experience - Issue [#583](https://github.com/lightspeedwp/tour-operator/issues/583)
- **Internationalization Improvements** - Enhanced all block definitions with proper i18n support using `@wordpress/i18n` for consistent translation handling across the entire block system - Issue [#583](https://github.com/lightspeedwp/tour-operator/issues/583)
- **Block Metadata Cleanup** - Cleaned up block.json files and registration code across 80+ blocks, removing unused dependencies and improving asset loading efficiency - Issue [#770](https://github.com/lightspeedwp/tour-operator/issues/770)
- **Banner Block** - Allowing the user of the banner block on the terms archive, and it falls back to the terms featured image if non is found. - [#776](https://github.com/lightspeedwp/tour-operator/pull/776)

#### Feature Updates

- **Modal System Refactoring** - Refactored modal system to use template parts instead of hardcoded PHP templates, enabling customization through Site Editor. Added automatic default modal template selection for tour, accommodation, and destination post types with support for custom modal template parts in the 'modals' area - [#809](https://github.com/lightspeedwp/tour-operator/pull/809), Issue [#796](https://github.com/lightspeedwp/tour-operator/issues/796)
- **Itinerary Departure Day Logic** - Updated departure day to rely on the previous day's Location and Accommodation values to mimic WETU layout for better data consistency - [#491](https://github.com/lightspeedwp/tour-operator/pull/491), Issue [#481](https://github.com/lightspeedwp/tour-operator/issues/481)
- **Gallery Render Block** - Updated Gallery render block to return blank string if gallery field is empty, preventing display of empty galleries - [#608](https://github.com/lightspeedwp/tour-operator/pull/608)
- **Unit Block** - The unit block was merged into the Units Block [#766](https://github.com/lightspeedwp/tour-operator/pull/766)

### Removed

- **Bootstrap File Consolidation** - Removed `tour-operator-bootstrap.php` and merged its logic into `tour-operator.php` for a cleaner, more maintainable plugin structure - Issue [#787](https://github.com/lightspeedwp/tour-operator/issues/787)
- **Search Template Removal** - Removed non-functional search page template - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Sticky Header Template** - Removed custom sticky header in favor of WordPress default header behavior - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Outdated Admin Assets** - Removed outdated admin pages and assets: add-ons.php, help.php, and welcome.php - [#553](https://github.com/lightspeedwp/tour-operator/pull/553), Issue [#549](https://github.com/lightspeedwp/tour-operator/issues/549)
- **Block Settings** - Removed deprecated block settings functionality - [#493](https://github.com/lightspeedwp/tour-operator/pull/493)
- **Unused CSS** - Audited and cleaned out unused CSS files from /assets/css directory reducing plugin size and improving performance - [#574](https://github.com/lightspeedwp/tour-operator/pull/574), Issue [#533](https://github.com/lightspeedwp/tour-operator/issues/533)
- **Destination Restrictions** - Removed the condition restriction for 3-tier destinations for regions, allowing more flexible region hierarchies - [#654](https://github.com/lightspeedwp/tour-operator/pull/654), Issue [#330](https://github.com/lightspeedwp/tour-operator/issues/330)
- **Outdated Testing Icons** - Removed outdated testing icons and replaced with correct icons from the design system - [#575](https://github.com/lightspeedwp/tour-operator/pull/575), Issue [#554](https://github.com/lightspeedwp/tour-operator/issues/554)
- **Day-by-Day Block** - Removed standalone day-by-day block and integrated its functionality directly into the itinerary block for better maintainability and reduced code complexity - Issue [#783](https://github.com/lightspeedwp/tour-operator/issues/783)
- **Block Registration Cleanup** - Removed legacy block registration patterns and unused dependencies across all block definitions to improve loading performance and code maintainability - Issue [#770](https://github.com/lightspeedwp/tour-operator/issues/770)

### Fixed

- **Icon System Compliance** - Replaced outdated testing icons with correct icons from the design system, ensuring consistent 20px sizing and "currentColor" styling for all icons - [#575](https://github.com/lightspeedwp/tour-operator/pull/575), Issue [#554](https://github.com/lightspeedwp/tour-operator/issues/554)
- **Template Part Registration** - Fixed template part registration to work correctly with current theme context - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Card Image Styling** - Removed border-radius from card images for consistent design - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Pattern Variables** - Fixed WordPress CSS variable usage in patterns for proper theme integration - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Itinerary and Units Display** - Fixed conditional display logic to properly show itinerary and units sections when data exists - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Sticky Menu Colors** - Fixed color scheme for sticky menu to match theme design system - Issue [#798](https://github.com/lightspeedwp/tour-operator/issues/798)
- **Location Field Visibility** - Fixed issue where "location" custom field and related JavaScript were shown even when Google Maps API key was missing. Now properly hides location field and excludes relevant JS when API key is not configured - [#659](https://github.com/lightspeedwp/tour-operator/pull/659), Issue [#657](https://github.com/lightspeedwp/tour-operator/issues/657)
- **Modal Button Block Styling** - Fixed Modal Button block where styling support was incorrectly applying to wrapper instead of button element, added missing border controls - [#674](https://github.com/lightspeedwp/tour-operator/pull/674), Issue [#666](https://github.com/lightspeedwp/tour-operator/issues/666)
- **Null Safety in Slotfills** - Added comprehensive null safety checks for meta attributes in slotfills to prevent JavaScript errors with missing data - [#762](https://github.com/lightspeedwp/tour-operator/pull/762)
- **Travel Style Read More** - Enhanced and fixed read more functionality for travel style taxonomy descriptions to properly handle long content - [#660](https://github.com/lightspeedwp/tour-operator/pull/660), Issue [#332](https://github.com/lightspeedwp/tour-operator/issues/332)
- **Special Interests Key** - Fixed special-interests key issue in accommodation blocks metadata - Multiple commits in [#763](https://github.com/lightspeedwp/tour-operator/pull/763)
- **Block isActive Selector** - Fixed isActive selector for blocks to properly highlight active block variations in the editor - [#696](https://github.com/lightspeedwp/tour-operator/pull/696)
- **Dialog Attribute Handling** - Fixed dialog open attribute handling in allowed HTML tags for proper KSES compatibility - Multiple commits, Issue [#69](https://github.com/lightspeedwp/tour-operator/issues/69)
- **Block Translation Consistency** - Fixed missing translatable strings and inconsistent i18n implementation across block definitions, ensuring all block titles, descriptions, and keywords are properly translatable - Issue [#770](https://github.com/lightspeedwp/tour-operator/issues/770)
- **Array to String Conversion Warnings** - Fixed PHP warnings in `lsx_to_custom_field_query()` helper function by filtering out non-scalar values (nested arrays, objects) before implode operation to prevent "Array to string conversion" errors when debug mode is enabled - PR [#803](https://github.com/lightspeedwp/tour-operator/pull/803)
- **Show prices only when set** - Fixed prices that were showing up when a currency was set, but no price value (or value of 0) - PR [#814](https://github.com/lightspeedwp/tour-operator/pull/814)

### Security

- **WordPress Compatibility** - Tested and verified compatibility with WordPress 6.8.1+ for secure operation on latest platform
- **PHP Version Requirements** - Dropped support for older PHP versions and fixed version mismatches to align with modern WordPress standards - Issue [#469](https://github.com/lightspeedwp/tour-operator/issues/469)
- **PHPCS Standards Compliance** - Updated to WordPress Coding Standards 3.x for improved code security and quality standards - [#577](https://github.com/lightspeedwp/tour-operator/pull/577), Issue [#556](https://github.com/lightspeedwp/tour-operator/issues/556)
- **Null Safety Improvements** - Added comprehensive null safety checks for meta attributes in slotfills to prevent potential errors and improve stability - [#762](https://github.com/lightspeedwp/tour-operator/pull/762)
- **Input Sanitization** - Enhanced input sanitization and output escaping throughout the plugin following WordPress security best practices


### Documentation

- **Changelog Updates** - Multiple comprehensive changelog updates documenting travel style read more functionality, travel information filters, and other feature additions - [#661](https://github.com/lightspeedwp/tour-operator/pull/661), [#663](https://github.com/lightspeedwp/tour-operator/pull/663), Issue [#332](https://github.com/lightspeedwp/tour-operator/issues/332)
- **Code Documentation** - Improved inline documentation and comments throughout codebase for better developer experience
- **Block Metadata Documentation** - Enhanced block.json files with comprehensive descriptions, keywords, and i18n support for better discoverability - Multiple PRs [#625](https://github.com/lightspeedwp/tour-operator/pull/625), [#667](https://github.com/lightspeedwp/tour-operator/pull/667), [#656](https://github.com/lightspeedwp/tour-operator/pull/656), [#697](https://github.com/lightspeedwp/tour-operator/pull/697), [#763](https://github.com/lightspeedwp/tour-operator/pull/763), [#764](https://github.com/lightspeedwp/tour-operator/pull/764), [#765](https://github.com/lightspeedwp/tour-operator/pull/765)

### Deprecated

- **Legacy Admin Pages** - The add-ons.php, help.php, and welcome.php admin pages are deprecated and removed - [#553](https://github.com/lightspeedwp/tour-operator/pull/553), Issue [#549](https://github.com/lightspeedwp/tour-operator/issues/549)

### Performance

- **Query Block Optimization** - Fixed query block pagination to properly inherit query variables, reducing redundant database queries and improving page load times - [#608](https://github.com/lightspeedwp/tour-operator/pull/608)
- **Block Registration Efficiency** - Standardized block metadata across 50+ blocks for more efficient block registration and loading, reducing memory footprint - [#625](https://github.com/lightspeedwp/tour-operator/pull/625), Issue [#624](https://github.com/lightspeedwp/tour-operator/issues/624)
- **CSS Optimization** - Removed unused CSS from /assets/css directory, reducing total plugin size and improving frontend load times - [#574](https://github.com/lightspeedwp/tour-operator/pull/574), Issue [#533](https://github.com/lightspeedwp/tour-operator/issues/533)
- **Conditional Block Registration** - Implemented conditional block registration to only load blocks when needed, improving initial page load performance - [#696](https://github.com/lightspeedwp/tour-operator/pull/696)
- **Block Asset Optimization** - Optimized block asset dependencies and loading patterns across 80+ blocks, reducing JavaScript bundle sizes and improving editor loading times - Issue [#770](https://github.com/lightspeedwp/tour-operator/issues/770)


## [[2.0.2]](https://github.com/lightspeedwp/tour-operator/releases/tag/2.0.2) - 2025-05-06

### Added
- The Itinerary Included and Excluded field handling and block output.
- `lsx_to_wetu_map_url_params` filter to allow 3rd party plugins to change the WETU map attributes and what shows.
- Permalink Settings fields, to allow the URL change for Travel Styles, Accommodation Type, and Brands.
- The user can now alter the taxonomy slugs using the "Permalink" settings in WordPress.

### Fixed
- Fixed the output of the Special Interests - [BH-77](https://www.bugherd.com/projects/430995/tasks/77)
- Drinks Basis labels outputting "Drinks Basis" - [BH-80](https://www.bugherd.com/projects/430995/tasks/80)
- The Archive redirects and single redirects now use the correct post type arg parameters to disable the relevant option. #367
- The version number display on the welcome page. - #482

### Enhancements Added
- `lsx_to_wetu_map_url_params` filter to allow 3rd party plugins to change the WETU map attributes. [7364e48
](https://github.com/lightspeedwp/tour-operator/commit/7364e48dbbe8ac9130a6de1afc3eb4a63e1937f4)
- Adding in a "none" option for the "Special Interests" and the "Friendly" custom field selections. [edd55f3
](https://github.com/lightspeedwp/tour-operator/commit/edd55f3ccb06e285146db23d3e21df25cc66920b)

### Additional
- Removed commented out code.
- Removed unused template tags.
- Changed the label "LSX Tour Operator" to "Tour Operator" in all files.

### Security
- Tested with WordPress 6.8.1

## [[2.0.1]](https://github.com/lightspeedwp/tour-operator/releases/tag/2.0.1) - 2025-01-24

### Added
- A "Parents Only" checkbox to the TO query block settings, allowing you to select only the parent items for a query. (the WordPress parent field does not accept a 0 value).
- The Google Map, map block for Tour Operator, bringing back the various maps shows on the pages. [#477](https://github.com/lightspeedwp/tour-operator/pull/477)

### Fixed
- Fixes to the post relation fields and when they save, detected via the TO Reviews plugin.
- Fixed the Slider not detecting the amount of columns set on the block. [a6e0ea](https://github.com/lightspeedwp/tour-operator/commit/a6e0eafb508532dc7c137aedc30a17c5856a0309)
- Fixed the Related Content dection, we check to see if the posts exist before trying to display them [b20f879](https://github.com/lightspeedwp/tour-operator/commit/b20f879da7e9abfced7623f7e5348737af064db3)

### Removed
- Unused icons and placeholders from previous versions. [#477](https://github.com/lightspeedwp/tour-operator/pull/477)
- Removed the SVG Uploader Code causing a security issue. [c972c84](https://github.com/lightspeedwp/tour-operator/commit/c972c84224e2b51564fddc04d547ea6d204a356d)

### Integrations
- Fixed the Destinations Facet dropdowns using the Fselect field. [8e4cfc](https://github.com/lightspeedwp/tour-operator/commit/8e4cfcb08333c342e9d41fd9fad3fe4f9c31e4c8)

## [[2.0.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/2.0.0) - 2025-01-10

### New Features

#### Backend/Block Editor
- **Revamped Settings Page**: Updated the settings interface to align with WordPress standards, reduced unused settings, and streamlined functionality. [#331](https://github.com/lightspeedwp/tour-operator/issues/331)
- **CMB2 Custom Fields Migration**: Upgraded to CMB2 for custom fields, ensuring REST API integration and streamlined field usage. [#333](https://github.com/lightspeedwp/tour-operator/issues/333)
- **Custom Fields Meta Panel**: Grouped custom fields into dedicated panels for Tours, Destinations, and Accommodation, enhancing admin usability. [#350](https://github.com/lightspeedwp/tour-operator/issues/350)
- **Block Options Sidebar**: Added a sidebar meta panel for essential fields like price, duration, and custom taxonomies to enhance user experience. [#349](https://github.com/lightspeedwp/tour-operator/issues/349)
- **Sticky Post Renaming**: Renamed "Sticky Post" functionality to "Featured" for clarity and consistent use across post types. [#399](https://github.com/lightspeedwp/tour-operator/issues/399)
- **Custom Block Inserter Category**: Grouped all Tour Operator blocks under a custom category for better discoverability in the Block Editor. [#403](https://github.com/lightspeedwp/tour-operator/issues/403)

#### Frontend
- **Fast Facts Blocks**: Added Fast Facts block variations for Tours, Accommodation, and Destinations, dynamically displaying key information with conditional field checks. [#385](https://github.com/lightspeedwp/tour-operator/issues/385), [#387](https://github.com/lightspeedwp/tour-operator/issues/387), [#388](https://github.com/lightspeedwp/tour-operator/issues/388)
- **Clickable Cover Block**: Introduced a custom Cover block variation, making the entire block clickable for better UX. [#422](https://github.com/lightspeedwp/tour-operator/issues/422)
- **Travel Information Section**: Designed and implemented a responsive travel information carousel for Single Country templates, dynamically populated from custom fields. [#383](https://github.com/lightspeedwp/tour-operator/issues/383)
- **Regions Section**: Created a carousel to display child regions in the Single Country template. Hidden if no regions are associated. [#384](https://github.com/lightspeedwp/tour-operator/issues/384)

#### Plugin Code
- **New Templates**: Updated Single Post templates for Tours, Accommodation, Destinations, and more to match the Tour Operator Design System. [#334](https://github.com/lightspeedwp/tour-operator/issues/334)
- **Custom Query Loops**: Introduced variations for dynamically displaying related content (e.g., related tours, accommodation) based on specific criteria. [#431](https://github.com/lightspeedwp/tour-operator/issues/431)
- **Custom Block Dashicons**: Added a custom compass icon for branding consistency. [#401](https://github.com/lightspeedwp/tour-operator/issues/401)

#### Wetu Integration
- **Wetu Map Embed Block**: Created a block to display Wetu maps in the Single Tour template. [#365](https://github.com/lightspeedwp/tour-operator/issues/365)
- **Simplified Wetu Importer Settings**: Reduced complexity in the Wetu Importer settings, added image controls, and improved UI based on Figma designs. [#173](https://github.com/lightspeedwp/wetu-importer/issues/173)

### Compatibility & Integration
- **Theme & Page Builder Compatibility:**  
  Increased compatibility with popular WordPress themes and page builders, minimizing styling conflicts and ensuring consistent front-end rendering. ([#229](https://github.com/lightspeedwp/tour-operator/pull/229), [#204](https://github.com/lightspeedwp/tour-operator/issues/204))
- **Translation & Localization Updates:**  
  Added missing translation strings and updated `.pot` files, improving internationalization support and making it easier to localize the plugin. ([#217](https://github.com/lightspeedwp/tour-operator/pull/217))

### Email & Notification Templates
- **Email Template System Improvements:**  
  Integrated a refined email templating structure that supports dynamic placeholders for tour details, booking confirmations, and reminders. ([#240](https://github.com/lightspeedwp/tour-operator/pull/240))

### Updates
- Defined consistent image sizes across single posts, featured images, and archive pages, with custom aspect ratios. [#392](https://github.com/lightspeedwp/tour-operator/issues/392)
- Updated plugin requirements to PHP 8.0 and WordPress 6.7 for improved compatibility and performance. [#406](https://github.com/lightspeedwp/tour-operator/issues/406)
- Registered custom fields for post types using JSON for better data handling and display. [#407](https://github.com/lightspeedwp/tour-operator/issues/407)
- **Admin UI & UX Improvements:**  
  Refined the admin interface for managing tours, bookings, and availability. Updated field layouts, improved navigation, and clearer labeling for a more intuitive experience. ([#225](https://github.com/lightspeedwp/tour-operator/pull/225), [#237](https://github.com/lightspeedwp/tour-operator/issues/237))
- **Checkout & Payment Flow Adjustments:**  
  Enhanced integration with WooCommerce and other payment gateways, providing more reliable data handling and reducing the chance of failed booking entries at checkout. ([#231](https://github.com/lightspeedwp/tour-operator/pull/231))
- **Performance Optimizations:**  
  Further optimized database queries, improving load times on large tour catalogs and ensuring smoother browsing experiences. ([#215](https://github.com/lightspeedwp/tour-operator/pull/215))
---
  
### Fixes
- **Resolved Seasonal Pricing Bugs:**  
  Addressed incorrect display of overlapping seasonal rates and ensured accurate calculation of discounted or peak-season prices. ([#199](https://github.com/lightspeedwp/tour-operator/issues/199))
- **Checkout Data Handling:**  
  Fixed issues where certain checkout fields failed to render or process correctly, ensuring customers’ booking details are recorded consistently. ([#203](https://github.com/lightspeedwp/tour-operator/issues/203))
- Fixed issues with setting featured images for custom taxonomies, ensuring proper saving and display. [#419](https://github.com/lightspeedwp/tour-operator/issues/419)
- Resolved syncing issues in the Wetu Importer, addressing a PHP fatal error and spinner loading problem. [#444](https://github.com/lightspeedwp/tour-operator/issues/444)
- Ensured blocks are hidden when related custom fields are empty, preventing display of incomplete content. [#372](https://github.com/lightspeedwp/tour-operator/issues/372)

### Removed
- UIX vendor library handling the TO Settings and refactored the settings code - (PR #332)[https://github.com/lightspeedwp/tour-operator/pull/332]
- Various settings which are now handled by Block and Site Editor options. - (PR #332)[https://github.com/lightspeedwp/tour-operator/pull/332]
- Removed unused settings and legacy PHP code from the plugin to align with new block-based functionality. [#331](https://github.com/lightspeedwp/tour-operator/issues/331)

### Notes for Upgrading
- **Backups & Settings Review:**  
  Before upgrading, back up your site. After update, review and re-save your booking and pricing settings to ensure that seasonal rules and availability data are correctly applied.

### Security
- General testing to ensure compatibility with latest WordPress version (6.7).

## [[1.4.10]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.10) - 2024-

### Fixes
- Fixed the multiple select2 box bloat, causing slow pageloads.

## [[1.4.9]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.9) - 2023-08-09

### Fixes
- Fixing the Single Specials "read more" spacing.

### Added
- Adding in suport for the read more block while using the Block Editor.

### Security
- General testing to ensure compatibility with latest WordPress version (6.3).

## [[1.4.8]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.8) - 2023-04-20

### Added
- Adding in the - `lsx_to_disable_dynamic_gallery` filter

### Fixed
- A conflict with WooCommerce and select2

### Security
- General testing to ensure compatibility with latest WordPress version (6.2).

## [[1.4.7]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.7) - 2022-12-23

### Added
- A parameter to the `to_banner_navigation` shortcode to allow changing the element selector.
- A filter to allowing the overwritting of the `banner_navigation` shortcode.  `to_banner_navigation_atts`
- Added in an option to switch the itinerary to the destination images instead of the accommodation images.
- A filter to allow the use of destination pins in the map, for rail and boat tours. `lsx_to_get_itinerary_ids_meta_key`
- A function to allow you to include the parent images in the itinerary pool. `lsx_to_itinerary_append_parent_destinations`

### Fixed
- The banner easing navigation.
- The output of the Mobile Tours destinations.
- A fatal error with maps outputting on the travel style archives.

### Security
- General testing to ensure compatibility with latest WordPress version (6.1.1).

## [[1.4.6]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.6) - 2022-09-22

### Fixed
- An issue causing the LSX TO Widget slider pagination to break.

## [[1.4.5]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.5) - 2022-09-21

### Added

#### General
- Added a size parameter to `lsx_to_itinerary_thumbnail()` to allow selecting of different size images.
- Added the slider breakpoints and tablet slider amounts to the `lsx_to_js_params` params
- Fixing the return of `lsx_to_itinerary_title`

#### Destinations
- Added the option to disable the countries regions only.

#### Tours
- Allowing the return of `lsx_to_itinerary_title`
- Allowing the return of `lsx_to_itinerary_destinations`
- Allowing the return of `lsx_to_itinerary_accommodation`
- Allowing the selection of the meta key in `lsx_to_itinerary_thumbnail`

### Fixed

- Fixed the impropper escaping of the months to visit function.
- Fixed the PHP error on taxonomies - missing add_expert_form_field

### Security
- General testing to ensure compatibility with latest WordPress version (6.0.2).

## [[1.4.4]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.4) - 2022-05-25

### Security
- General testing to ensure compatibility with latest WordPress version (6.0).

### Added
 - An `items` parameter to the `lsx_to_connected_panel_query` allowing you to specify tours to find.

## [[1.4.3]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.3) - 2021-07-20

### Added
 - Missing string translations.

### Fixed
- Styling Issue with Destination Map on Various Pages
- Fixed Placeholder Image not filling space
- Fixed Breadcrumbs width on search pages

### Security
- General testing to ensure compatibility with latest WordPress version (5.8).

## [[1.4.2]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.2) - 2021-01-15

### Added

- Added support for native Lazy-loading images on WordPress 5.5 version.
- Added banner functionality to the core plugin, to deprecate the usage of LSX Banners
- Enabled the ability to switch to the block editor on TO post types

### Fixed

- Fixing the map placeholder, so it can assign placeholders for each type of posts.
- Fixed LSX Search styling issues
- Fixed Map placement issues.

### Changed

- Changed the label "Tour Operator" to "LSX Tour Operator"
- Merged the Dashboard Help and Add-ons page.

### Security
- General testing to ensure compatibility with latest WordPress version (5.6).

## [[1.4.1]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4.1) - 2020-03-30

### Added

- Added in a filter `lsx_to_maps_tour_connections` to allow 3rd party filters of the tour itinerary map connections.
- Adding in the `lsx_to_get_tour_itinerary_ids` to fix the order of the map IDS.
- Updating the `lsx_to_to_widget_item_size()` function to be more specific.

### Fixed

- Fixed a few typos.
- Making sure the if conditions for the maps are strict.
- Fixing the departure day not using the tours featured image.
- Fix output escaping issues.
- Fixed issue `PHP Deprecated: dbx_post_advanced is deprecated since version 3.7.0! Use add_meta_boxes instead`.
- Fixed Slick slider bug.
- Fixed PHP error `Undefined variable: connection`.
- Fixed PHP error `preg_match() expects parameter 2 to be string, array given`.
- Fixed PHP error `Undefined variable: accommodation_id`.
- Fixed PHP error `Undefined variable: temp_id`.

### Security

- Sanitizing widget fields.
- Updating dependencies to prevent vulnerabilities.
- General testing to ensure compatibility with latest WordPress version (5.4).
- General testing to ensure compatibility with latest LSX Theme version (2.7).

## [[1.4.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.4) - 2019-12-19

### Added

- Added in a parameter to lsx_to_enquire_modal() to allow a form_id to be specified.
- Allowing the modal to be disabled in lsx_to_enquire_modal via a parameter.
- Adding in an \$args parameter to lsx_to_gallery(), allowing you to specify what 'gallery_ids' to use to build the gallery.
- Styles for single team page if banner is disabled.
- Set the region archive map to a zoom level of 10.
- Enabled the sorting of Gallery images.
- Added in a sticky order field to destinations to allow sticky posts functionality.
- Added in a "lsx_to_post_type_widget_query_args" to allow 3rd Party plugins to alter the queries.
- Added in an "orderby" parameter to the "lsx_to_connected_panel_query" helper function.
- Added in a 'lsx_to_js_params' filters which allows you to alter the JS params of the slick slider JS.
- Added a filter `lsx_to_map_placeholder_enabled` for the maps placeholder to enable 3rd parties to change the toggle.
- Added in a filter to `lsx_to_has_map()` to allow 3rd party functions to disable the map `lsx_to_disable_map`
- Added in a filter to allow the disabling of the map JS `lsx_to_disable_map_js`.
- Adding hierarchy for the Destination sitemap section.

### Changed

- Changing the Destination Region to show the connected accommodation in the map instead of just a pin.

### Fixed

- Added in a function to clear the term cache when ordering, so the order reflects immediately.
- Fixing the returning variables of the destinations template tags.
- Fixed the Tour Itinerary not using the featured image for the departure day.
- Fixed the map JS file url.
- Restricted the map JS enqueue to only TO allowed pages.
- Removing the "wp-editor" dependency from the TO Block register function.
- Removing the flag-icons vendor CSS and Images.
- Fix for 'Content wider than screen' Google Console issue.
- Fixed the undefined notice when using and array of post types with WP_Query
- Moving the description text on main Archive pages above the filters.

## [[1.3.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.3.0) - 2019-10-02

### Added

- Added in a view more disable for the post type widget.
- Adding the .gitattributes file to remove unnecessary files from the WordPress version.
- Added in a 'lsx_to_maps_args' to allow plugins to alter the map arguments before output.
- Added in a 'lsx_to_has_maps_location' to allow plugins to alter the map arguments before output.
- Added lazyloading for the TO Slick sliders.
- Added in a 'lsx_to_map_override' to allow 3rd party plugins to overrider the map before it generates.
- Added the possibility to call the form set on the options of each post type if the archive page requires it.
- Updated the compatible version notice.
- Added in the Schema for accommodation / destinations / tours, using the Yoast API.

### Changed

- Changing the single template width.

### Fixed

- Fixed the Post Type enquiry dropdown.
- Fix for the reviews thumbnails.
- Making 'Best Time' show only if it has content.
- Updating the gallery thumbnail image size.
- Fixing PHP issue 'Invalid argument supplied for foreach()'.
- Changing the priority of the enqueued assets.

## [[1.2.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.2.0) - 2019-08-06

### Added

- Made sure the regions also move the map to the banner when the setting is activated.
- PHP Class updates.
- Removing old templates.
- Integrated the TO Maps plugin into TO Core.
- Added in an option to disable the maps.
- Added in a desktop and mobile map placeholder setting.
- Added in the bot blocker function for google maps requests.
- Integrated the TO Videos plugin into TO Core.
- Added in the region taxonomy for housing the Continent Sub Regions.

### Fixed

- Hiding the banner title on regions when the map is set to output there.
- Fixed the Room Section not collapsing on mobile.
- Fixed the collapse section title colour on mobile.

## [[1.1.5]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.1.5) - 2019-07-03

### Changed

- Updated the help page.
- Updated the Add-Ons page.

## [[1.1.4]](https://github.com/lightspeedwp/tour-operator/releases/tag/1.1.4) - 2019-06-14

### Added

- Added in WPForms Lite as a list of forms to choose for your enquiry.
- Added in the destinations to the Accommodation and Tour breadcrumbs.
- Changed the widgets and shortcodes images sizes from 'lsx-thumbnail-single' to 'lsx-thumbnail-wide'.
- Added in a filter to allow the extending of fields via 3rd party plugins and themes - 'lsx_to_tours_itinerary_fields'.
- Converted the Shortcode in to a block.
- Updated default text for block and fixing travis issues.
- Changed the attributes from Numbers to strings.
- Added the taxonomy block and updates.

### Fixed

- Fixed tours and destinations collapsible tabs on mobile issue.
- Adding the list of Envira Gallery tags to the wp_kses_post allowed filter method.

## [[1.1.3]]()

### Security

- Cleaning code to meet more Wordpress Standards

## [[1.1.2]]()

### Added

- Added in an option to disable the collapse function on single posts.

### Changed

- Updated "Tested up to" WordPress version.
- Renamed the Object abstract class to Frame.

### Fixed

- Fixed archive excerpt display when there is not post content.
- Changing the "id" to avoid cached sites pulling through the same gallery for each destination.
- Upgraded the `mb_strtolower` to `strtolower` for newer PHP versions.

## [[1.1.1]](https://github.com/lightspeedwp/tour-operator/releases/tag/v1.1.1) - 2017-11-07

### Added

- Added compatibility with LSX Videos

### Fixed

- Removed the "prepare" statement from the destinations "filter_countries" function.
- Fixed extra spacing on Included and Not-Included items list.
- Crop huge excerpts o archive and widget items.
- Fixed Post Type Widget specific IDs front-end.
- TO Maps undefined function removed.
- Fixed PHP notice related to call is_singular() function.

## [[1.1.0]](https://github.com/lightspeedwp/tour-operator/releases/tag/v1.1.0) - 2017-10-07

### Added

- New totally awesome version! The visual was fully redesigned.
- Added compatibility with LSX 2.0.
- New project structure.
- UIX updated + Fixed issue with sub tabs click (settings).
- Added in a filter to call the Tours Featured image for the Departure Day.
- Added the accommodations room images to the pool of possible itinerary day images.
- Allowing the to_country_regions() to be ordered by the menu order or any other valid WP_Query order.

### Fixed

- Fixed scripts/styles loading order
- Fixed many small issues

## [[1.0.8]](https://github.com/lightspeedwp/tour-operator/releases/tag/v1.0.8) - 2017-06-14

### Fixed

- LSX tabs working integrated with TO tabs (dashboard settings).
- Fixed admin styles (help and add-on pages).
- UIX framework saving all tabs.

## [[1.0.7]](https://github.com/lightspeedwp/tour-operator/releases/tag/v1.0.7) - 2017-06-08

### Added

- Added .editorconfig file to help developers to maintain consistent coding styles between different editors and IDEs.
- LSX Customizer SASS selector extended to new FacetWP selectors.
- Make the team image displays square.
- Enable BS sliders on all small breakpoints.
- New slider code for: Widgets, Regions (destination archive), and Related items section.
- CMB updated (copied from LSX Banners).
- Changing the archives and widgets to show only the countries.
- Added in a filters for the itinerary image so 3rd party plugins and themes can overwrite it if they want to.
- Added in a filter for the destinations facets, so they only display the countries.
- Add .editorconfig file to help developers to maintain consistent coding styles between different editors and IDEs.
- Add RTL styles option.
- New folder structure for CSS files.
- New folder structure for JS files.
- Adds the FontAwesome fonts if the theme is not LSX Theme or if it isn’t loaded by another plugin/theme.
- Adding in the LSX sharing support.
- Added in the ability to queue your imports.
- Adding in support for the TO reviews section.
- Added compatibility (styles) with different column order on single team extension.

### Changed

- Restructure metabox.
- Update all NPM packages and re-structure Gulp’s tasks.

### Deprecated

- Removed from accommodation archive the brands slider.

### Fixed

- Removed "read more" from regions excerpt widgets on destination archive page.
- Small fix on TO custom post type (single template - CSS) for small breakpoints.
- Added in a filter to fix the API tab not showing when certain LSX Extensions are enabled.
- Removed "read more" from regions excerpt widgets on destination archive page.
- Small fix on TO custom post type (single template - CSS) for small breakpoints.
- Removed the locations taxonomy.
- Restricting the amount of accommodation allowed to be attached to an itinerary to 1.
- Allowing the itineraries to display other images from and accommodations gallery.
- Fixed the selecting of the general enquiry form.
- Ordering the destinations by the title, allowing all of the destinations to be pulled through to the destination archive.
- Fixed settings page header.
- Fixed settings page tabs.
- Trigger was triggered before defining the hook.
- Make save a real button and add saved indicator.
- Refactor loading.
- Globalize initializer for backwards compatibility.
- Wrapper reference for tour_operator().
- Tidy inline docs and add missing property declarations.
- Inline docs cleanup WIP.
- Architecture: Overhaul organization of plugin.
- Architecture: Class files should not have functions.
- Fixed up the style for the save changes button.
- Fixed the display of the metaboxes with other plugins active.
- Correct cols count for price to fix tabs.
- Fixed the selecting of the enquiry forms.
- Adding in a test to the settings page.
- Getting the API key inline with the rest of the extensions.
- Fixed the General Tab display.
- Fixed the API key settings tab.
- Removing the enqueue for the metabox js and css.
- Fixed the cropping options.
- Declaring the \$tour_operator variable for the archive destinations work properly.
- Fixed lsx thumbnails parameter for single image size.
- Help page updated with the current plugin version and WordPress requirement.
- Travis CI file.

## [[1.0.6]]()

### Added

- Added en_US language file.
- Changed the "Insert into Post" button text from media modal to "Select featured image".
- Added in the Day inclusions fields along with the styling.
- Added in "full" as an option to be replaced.
- Removing the destinations, accommodation and the tour dependencies on the TO Galleries.
- Standardized the Gallery fields across the post types. Allowing the TO Videos to always inject after.

### Fixed

- Load correctly the translations/language files.
- Fixed the read more when you click it removes the formatting.
- Fixed the display of the destination galleries.

## [[1.0.5]]()

### Added

- Added TO Search as subtab on LSX TO settings page.
- Styles from TO Search addon moved to it.
- Made the function lsx_to_archive_entry_top function test all active post types, not only the three core post types.
- Replaced body and post (TO post type) classes by same classes using prefix "lsx-to-POST_TYPE".
- Added swiper JS library for sliders.
- Added extra class to all sliders (lsx-to-slider).
- Metadata: calendar info moved to the next line.
- Metadata: term "price" change to "price from".
- Metadata: term “duration” added to duration meta.
- New fields from Wetu Importer.

### Fixed

- Fixed global variable (LSX TO) to enable/disable slider on mobile.
- Fixed (back-end) checkbox to display map on destination archive.
- Fixed menu navigation improved.
- Fixed the default pagination from LSX.
- Facilities without child items can't display.
- Fixed styles from post meta details on banner.
- Fixed fideos 16x9.
- Mysterious Man PNG image.
- Internal banner on small devices.
- Small fixes on front-end fields.
- Made Google Maps works on back-end.
- Fixed content_part filter for plugin and add-ons.
- Removed general contact fields from post types.

## [[1.0.4]]()

### Added

- Removed the last of the LSX_TO_POSTEXPIRATOR_TYPES constants.
- Added generic business contact details for enquire call to action.
- Best time to visit added to destination (copied from tour).
- Enabled compatibility with LSX Blog Customizer (categories carousel).

### Fixed

- Fixed an issue with empty post meta (depart from, end point).

### Deprecated

- Removed Certain Travis CI code sniffers.

## [[1.0.3]]()

### Added

- Added in a compatability check for all versions below PHP 7.
- Hid the "Contact Details" custom field panel from Accommodation, these fields don't output to the frontend yet.
- Updated the readme.txt content.

### Fixed

- Fixed PHP errors when activating the plugin with a non LSX theme.

## [[1.0.2]]()

### Added

- Added a test to avoid the plugin activate with older versions from PHP than 5.6.
- Added a warning for users that have the plugin activated in older versions from PHP than 5.6.

### Fixed

- Fixed a conflict with some plugins using https://github.com/humanmade/Custom-Meta-Boxes.

## [[1.0.1]]()

### Added

- Allowing the placeholder to overwrite any empty image on all post types.

### Fixed

- Fixed PHP warning notice, removed the constant LSX_TO_POSTEXPIRATOR_TYPES.
- Fixed the PHP warning with the post order class.
- Fixed the selecting of the global default placeholders.
- Fixed PHP compatibility errors.

## [[1.0.1]]()

### Added

- First Version
