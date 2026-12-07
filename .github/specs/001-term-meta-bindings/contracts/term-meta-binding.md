# Contract: `lsx/term-meta` binding source and term wrappers

## Source

| Item | Value |
|---|---|
| Name | `lsx/term-meta` |
| Label | Term Meta |
| `uses_context` | `termId`, `taxonomy` |
| Args | `key` (required, string), `size` (optional, image size for `url`, default `full`) |
| Returns | text: sanitised string; image `id`: int; image `url`: string; image `alt`: string; `null` when nothing resolves |
| Filter | `lsx_to_term_meta_binding_value( $value, $key, $term_id, $taxonomy, $attribute_name )` |

## Wrapper class

`lsx-term-{key}-wrapper` on `core/group`, `core/paragraph`, `core/heading` or `core/image` hides that block when `{key}` is empty for the resolved term. It works with or without a binding on the same block.

## Tour Operator variations

### Term Tagline — `lsx-tour-operator/term-tagline`

```html
<!-- wp:paragraph {"metadata":{"name":"Term Tagline","bindings":{"content":{"source":"lsx/term-meta","args":{"key":"tagline"}}}},"className":"lsx-term-tagline-wrapper"} -->
<p class="lsx-term-tagline-wrapper"></p>
<!-- /wp:paragraph -->
```

### Term Featured Image — `lsx-tour-operator/term-featured-image`

```html
<!-- wp:image {"metadata":{"name":"Term Featured Image","bindings":{"id":{"source":"lsx/term-meta","args":{"key":"thumbnail"}},"url":{"source":"lsx/term-meta","args":{"key":"thumbnail"}},"alt":{"source":"lsx/term-meta","args":{"key":"thumbnail"}}}},"sizeSlug":"large","className":"lsx-term-thumbnail-wrapper"} -->
<figure class="wp-block-image size-large lsx-term-thumbnail-wrapper"><img alt=""/></figure>
<!-- /wp:image -->
```

## tsp-plugin example markup (no variations)

### Travel Style subheading

```html
<!-- wp:heading {"level":2,"metadata":{"name":"Subheading","bindings":{"content":{"source":"lsx/term-meta","args":{"key":"subheading"}}}},"className":"lsx-term-subheading-wrapper"} -->
<h2 class="wp-block-heading lsx-term-subheading-wrapper"></h2>
<!-- /wp:heading -->
```

### Travel Style page image (`page-image`)

```html
<!-- wp:image {"metadata":{"name":"Page Image","bindings":{"id":{"source":"lsx/term-meta","args":{"key":"page-image"}},"url":{"source":"lsx/term-meta","args":{"key":"page-image"}},"alt":{"source":"lsx/term-meta","args":{"key":"page-image"}}}},"sizeSlug":"large","className":"lsx-term-page-image-wrapper"} -->
<figure class="wp-block-image size-large lsx-term-page-image-wrapper"><img alt=""/></figure>
<!-- /wp:image -->
```

### Who page image (`page_image`)

Same as above with `"key":"page_image"` and class `lsx-term-page_image-wrapper`. Either spelling resolves either stored key.

### Hiding a whole section

```html
<!-- wp:group {"className":"lsx-term-subheading-wrapper","layout":{"type":"constrained"}} -->
<div class="wp-block-group lsx-term-subheading-wrapper">
  <!-- heading bound to subheading, plus any decoration -->
</div>
<!-- /wp:group -->
```
