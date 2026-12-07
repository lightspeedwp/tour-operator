/**
 * Editor side of the `lsx/term-meta` block bindings source.
 *
 * The server registers the source and its context. This adds a `getValues`
 * so bound blocks show a readable placeholder, such as "Term tagline", in
 * the editor instead of an empty block. Term meta is not in the REST API,
 * so real values only show on the front end.
 *
 * @since 2.3.0
 */

import { __, sprintf } from '@wordpress/i18n';

export const TERM_META_SOURCE = 'lsx/term-meta';

/**
 * Attributes that hold text, and so can show a placeholder.
 *
 * Image attributes (`id`, `url`, `alt`) are left empty, so the image block
 * shows its own placeholder.
 */
const TEXT_ATTRIBUTES = ['content', 'text'];

/**
 * Builds the placeholder values for a block's bindings.
 *
 * @param {Object} bindings Bound attributes and their source arguments.
 * @return {Object} Placeholder values keyed by attribute.
 */
export function getPlaceholderValues(bindings = {}) {
    const values = {};

    Object.entries(bindings).forEach(([attribute, binding]) => {
        if (!TEXT_ATTRIBUTES.includes(attribute)) {
            return;
        }

        const key = binding?.args?.key;
        values[attribute] = key
            ? /* translators: %s: term meta key, such as "tagline". */
              sprintf(__('Term %s', 'tour-operator'), key)
            : __('Term meta', 'tour-operator');
    });

    return values;
}

/**
 * Registers the editor source once.
 *
 * Several variation scripts call this, so it does nothing when the source
 * already has a `getValues`. A source the server registered arrives in the
 * editor without one, and is completed here.
 *
 * @return {boolean} True when the source was registered by this call.
 */
export function registerTermMetaSource() {
    const blocks = window.wp?.blocks;

    if (!blocks || 'function' !== typeof blocks.registerBlockBindingsSource) {
        return false;
    }

    const existing =
        'function' === typeof blocks.getBlockBindingsSource
            ? blocks.getBlockBindingsSource(TERM_META_SOURCE)
            : undefined;

    if (existing?.getValues) {
        return false;
    }

    const source = {
        name: TERM_META_SOURCE,
        getValues: ({ bindings }) => getPlaceholderValues(bindings),
        canUserEditValue: () => false,
    };

    // The label and context come from the server when it registered the source.
    if (!existing) {
        source.label = __('Term Meta', 'tour-operator');
        source.usesContext = ['termId', 'taxonomy'];
    }

    blocks.registerBlockBindingsSource(source);

    return true;
}

/**
 * Whether a block's class names include a variation's class.
 *
 * @param {string} blockClassName     Block class names.
 * @param {string} variationClassName Variation class.
 * @return {boolean} True when the class is present.
 */
export function hasVariationClass(blockClassName, variationClassName) {
    if (!blockClassName || !variationClassName) {
        return false;
    }

    return blockClassName.split(/\s+/).includes(variationClassName);
}
