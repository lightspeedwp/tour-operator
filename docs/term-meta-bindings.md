---
title: Term Meta Block Bindings
description: Show any term meta field in a block with the lsx/term-meta binding source, on a term archive or inside a Terms Query
category: Documentation
type: Guide
audience: Developers
date: 2026-12-08
---

# Term Meta Block Bindings

Tour Operator's `lsx/term-meta` block bindings source shows a term's meta in a paragraph, heading or image. It works for any taxonomy and any meta key, so a plugin or theme can bind its own term fields by writing the block markup, with no new PHP.

Related records: [TSP-118](https://linear.app/lightspeedwp/issue/TSP-118) and the spec in `.github/specs/001-term-meta-bindings/`.

## Which term is used

1. Inside a **Terms Query** › **Term Template**: the term of that item (block context `termId`).
2. Otherwise, on a taxonomy, category or tag archive: the term being viewed.
3. Anywhere else, nothing. The bound block shows its fallback content, and a term wrapper (below) is hidden.

Block context wins, so a Terms Query placed on a term archive still shows each item's own values. The Terms Query block needs WordPress 6.9 or later. On 6.7 and 6.8 the source works on term archives only.

## Binding arguments

| Argument | Required | Meaning |
| --- | --- | --- |
| `key` | Yes | The meta key. If it has no value, the key is tried again with hyphens and underscores swapped, so `page-image` and `page_image` both find either. |
| `size` | No | Image size for a bound `url`. Default `full`. |

What the source returns:

| Block | Attribute | Value |
| --- | --- | --- |
| `core/paragraph`, `core/heading` | `content` | The text, through `wp_kses_post()` |
| `core/image` | `id` | The attachment ID |
| `core/image` | `url` | The attachment URL at `size` |
| `core/image` | `alt` | The attachment's alt text |

Image fields must hold an attachment ID. If a field holds a URL, the source looks for the ID under `{key}_id`, which is how CMB2 file fields save it. Both spellings are tried, so `page_image` finds `page-image_id`. Anything that isn't a real image attachment counts as empty.

Values are read straight from the term meta cache. That skips Tour Operator's placeholder images, so an empty `thumbnail` really is empty.

## Hiding empty fields

Add the class `lsx-term-{key}-wrapper` to a group, paragraph, heading or image. It is hidden when the term has no value for `{key}`, and when no term can be found. The class works with or without a binding on the same block.

- With more than one such class on a block, every key needs a value.
- On an image block, the value must also be a real image attachment.
- The post rule (`lsx-{key}-wrapper`, which reads post meta) skips these classes.

## Variations

Two variations are in the inserter under **Tour Operator**:

| Variation | Block | Key | Class |
| --- | --- | --- | --- |
| Term Tagline | `core/paragraph` | `tagline` | `lsx-term-tagline-wrapper` |
| Term Featured Image | `core/image` | `thumbnail` | `lsx-term-thumbnail-wrapper` |

These are the **Tagline** and **Featured Image** fields on every Tour Operator taxonomy's edit term screen. The editor shows "Term tagline" as a placeholder, because term meta isn't available in the editor. The real values show on the front end.

## Example markup

### Term Tagline

```html
<!-- wp:paragraph {"metadata":{"name":"Term Tagline","bindings":{"content":{"source":"lsx/term-meta","args":{"key":"tagline"}}}},"className":"lsx-term-tagline-wrapper"} -->
<p class="lsx-term-tagline-wrapper"></p>
<!-- /wp:paragraph -->
```

### Term Featured Image

```html
<!-- wp:image {"metadata":{"name":"Term Featured Image","bindings":{"id":{"source":"lsx/term-meta","args":{"key":"thumbnail"}},"url":{"source":"lsx/term-meta","args":{"key":"thumbnail"}},"alt":{"source":"lsx/term-meta","args":{"key":"thumbnail"}}}},"sizeSlug":"large","className":"lsx-term-thumbnail-wrapper"} -->
<figure class="wp-block-image size-large lsx-term-thumbnail-wrapper"><img alt=""/></figure>
<!-- /wp:image -->
```

### A project field: The Safari Partners

tsp-plugin saves a `subheading` and a `page-image` on Safari Style terms, and a `page_image` on Who terms. It needs no variations:

```html
<!-- wp:group {"className":"lsx-term-subheading-wrapper","layout":{"type":"constrained"}} -->
<div class="wp-block-group lsx-term-subheading-wrapper">
	<!-- wp:heading {"metadata":{"name":"Subheading","bindings":{"content":{"source":"lsx/term-meta","args":{"key":"subheading"}}}}} -->
	<h2 class="wp-block-heading"></h2>
	<!-- /wp:heading -->
</div>
<!-- /wp:group -->

<!-- wp:image {"metadata":{"name":"Page Image","bindings":{"id":{"source":"lsx/term-meta","args":{"key":"page-image"}},"url":{"source":"lsx/term-meta","args":{"key":"page-image"}},"alt":{"source":"lsx/term-meta","args":{"key":"page-image"}}}},"sizeSlug":"large","className":"lsx-term-page-image-wrapper"} -->
<figure class="wp-block-image size-large lsx-term-page-image-wrapper"><img alt=""/></figure>
<!-- /wp:image -->
```

The same image markup works on Who terms: `page-image` finds the `page_image` field.

### In a Terms Query

```html
<!-- wp:terms-query {"termQuery":{"perPage":6,"taxonomy":"travel-style","order":"asc","orderBy":"name","hideEmpty":false}} -->
<div class="wp-block-terms-query">
	<!-- wp:term-template -->
		<!-- wp:term-name {"isLink":true} /-->
		<!-- Term Tagline and Term Featured Image markup from above -->
	<!-- /wp:term-template -->
</div>
<!-- /wp:terms-query -->
```

## Filter

`lsx_to_term_meta_binding_value` filters every value the source returns:

```php
add_filter(
	'lsx_to_term_meta_binding_value',
	function ( $value, $key, $term_id, $taxonomy, $attribute_name ) {
		if ( 'tagline' === $key && 'who' === $taxonomy && null === $value ) {
			return __( 'Find your perfect safari', 'my-theme' );
		}
		return $value;
	},
	10,
	5
);
```

A value returned this way is shown, but a term wrapper is still hidden if the stored meta is empty.

## Hooks used

| Hook | Method |
| --- | --- |
| `init` | `Term_Meta::register_source()` registers `lsx/term-meta` |
| `register_block_type_args` | `Term_Meta::add_term_context()` gives `core/group`, `core/paragraph`, `core/heading` and `core/image` the `termId` and `taxonomy` context |
| `render_block` | `Term_Meta::maybe_hide_term_wrapper()` hides empty term wrappers |
