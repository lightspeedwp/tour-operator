# Quickstart: verify term meta bindings

Run on the Studio site (`studio status` for the URL).

1. Build: `npm run build` in `wp-content/plugins/tour-operator`. Steps 2–5 need the whole stack checked out (source, wrappers and variations: the top branch, `docs/blocks-term-meta-bindings`). The source PR alone has no variations and no wrapper hiding.
2. **Archive page (US1)**: In Site Editor › Templates › *Accommodation Brand*, insert **Term Tagline** and **Term Featured Image**. Save. Open the archive for term 10997 and confirm both values match its edit screen.
3. **Terms Query (US2)**: On a draft page, add a Terms Query for `travel-style` and put both variations in the Term Template. Confirm each item shows its own tagline and image.
4. **Empty values (US3)**: Find a term with no `thumbnail` (query the table directly: the placeholder filter makes `get_term_meta()` report a value):
   ```bash
   studio wp db query "SELECT t.term_id, t.slug FROM wp_terms t JOIN wp_term_taxonomy tt ON tt.term_id = t.term_id WHERE tt.taxonomy = 'travel-style' AND t.term_id NOT IN (SELECT term_id FROM wp_termmeta WHERE meta_key = 'thumbnail' AND meta_value <> '') AND t.term_id IN (SELECT term_id FROM wp_termmeta WHERE meta_key = 'tagline' AND meta_value <> '')"
   ```
   Open its archive and confirm `lsx-term-thumbnail-wrapper` is absent from the HTML and the tagline still shows.
5. **Hand-written (US4)**: Paste the subheading and page image markup from [contracts/term-meta-binding.md](contracts/term-meta-binding.md) into the *Travel Style* template, and the `page_image` markup into a `who` archive. Confirm values render and wrappers hide when empty.
6. **Regression**: Open a single tour, a destination and a travel-style archive; confirm the post tagline, hero banner and term description are unchanged.
7. Tests: `npm run test:php -- --filter TermMetaBinding` and `npm run test:unit`.
