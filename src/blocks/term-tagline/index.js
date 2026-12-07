/**
 * Term Tagline block variation.
 *
 * A paragraph bound to the term's `tagline` meta through `lsx/term-meta`.
 * The `lsx-term-tagline-wrapper` class hides it when the term has no tagline.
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

wp.domReady(() => {
    registerTermMetaSource();

    wp.blocks.registerBlockVariation('core/paragraph', {
        name: 'lsx-tour-operator/term-tagline',
        title: __('Term Tagline', 'tour-operator'),
        category: 'lsx-tour-operator',
        icon: 'text-page',
        description: __(
            'Displays the tagline of a term, on its archive page or in a Terms Query.',
            'tour-operator'
        ),
        keywords: [
            __('tagline', 'tour-operator'),
            __('term', 'tour-operator'),
            __('taxonomy', 'tour-operator'),
            __('slogan', 'tour-operator'),
        ],
        scope: ['inserter', 'transform'],
        isActive: (blockAttributes, variationAttributes) =>
            hasVariationClass(
                blockAttributes.className,
                variationAttributes.className
            ),
        attributes: {
            metadata: {
                name: __('Term Tagline', 'tour-operator'),
                bindings: {
                    content: {
                        source: TERM_META_SOURCE,
                        args: { key: 'tagline' },
                    },
                },
            },
            className: 'lsx-term-tagline-wrapper',
        },
        example: {
            attributes: {
                content: __('Beach & Relaxation', 'tour-operator'),
            },
        },
    });
});
