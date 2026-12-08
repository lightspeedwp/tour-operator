/**
 * Term Featured Image block variation.
 *
 * An image bound to the term's `thumbnail` meta (the "Featured Image" field
 * on the edit term screen) through `lsx/term-meta`. The
 * `lsx-term-thumbnail-wrapper` class hides it when the term has no image.
 * Works on a term archive and inside a Terms Query.
 *
 * @since 2.3.0
 */

import { __ } from '@wordpress/i18n';
import {
    registerTermMetaSource,
    hasVariationClass,
    TERM_META_SOURCE,
} from '@utils/term-meta-source.js';

const binding = {
    source: TERM_META_SOURCE,
    args: { key: 'thumbnail' },
};

wp.domReady(() => {
    registerTermMetaSource();

    wp.blocks.registerBlockVariation('core/image', {
        name: 'lsx-tour-operator/term-featured-image',
        title: __('Term Featured Image', 'tour-operator'),
        category: 'lsx-tour-operator',
        icon: 'format-image',
        description: __(
            'Displays the featured image of a term, on its archive page or in a Terms Query.',
            'tour-operator'
        ),
        keywords: [
            __('featured image', 'tour-operator'),
            __('term', 'tour-operator'),
            __('taxonomy', 'tour-operator'),
            __('thumbnail', 'tour-operator'),
        ],
        scope: ['inserter', 'transform'],
        isActive: (blockAttributes, variationAttributes) =>
            hasVariationClass(
                blockAttributes.className,
                variationAttributes.className
            ),
        attributes: {
            metadata: {
                name: __('Term Featured Image', 'tour-operator'),
                bindings: {
                    id: binding,
                    url: binding,
                    alt: binding,
                },
            },
            sizeSlug: 'large',
            className: 'lsx-term-thumbnail-wrapper',
        },
    });
});
