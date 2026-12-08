<?php
/**
 * Term meta block bindings.
 *
 * @package lsx
 */

namespace lsx\blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `lsx/term-meta` block bindings source.
 *
 * The source reads any term meta key for any taxonomy. The term comes from
 * block context (a Term Template inside a Terms Query) or, failing that, from
 * the queried term on a taxonomy, category or tag archive.
 *
 * @package lsx
 * @author  LightSpeed
 * @since   2.3.0
 */
class Term_Meta {

	/**
	 * Name of the block bindings source.
	 *
	 * @var string
	 */
	const SOURCE = 'lsx/term-meta';

	/**
	 * Blocks that can carry a term binding or a term wrapper class, and so
	 * need the term context passed down to them.
	 *
	 * @var string[]
	 */
	const WRAPPER_BLOCKS = array(
		'core/group',
		'core/paragraph',
		'core/heading',
		'core/image',
	);

	/**
	 * Block context keys the source reads.
	 *
	 * @var string[]
	 */
	const CONTEXT_KEYS = array( 'termId', 'taxonomy' );

	/**
	 * Hooks the source in.
	 *
	 * Tour Operator builds its classes on `init` priority 9, so the context
	 * filter is in place before core registers its blocks on priority 10.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_source' ) );
		add_filter( 'register_block_type_args', array( $this, 'add_term_context' ), 10, 2 );
		add_filter( 'render_block', array( $this, 'maybe_hide_term_wrapper' ), 10, 3 );
	}

	/**
	 * Registers the `lsx/term-meta` block bindings source.
	 *
	 * @return void
	 */
	public function register_source() {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		register_block_bindings_source(
			self::SOURCE,
			array(
				'label'              => __( 'Term Meta', 'tour-operator' ),
				'get_value_callback' => array( $this, 'get_value' ),
				'uses_context'       => self::CONTEXT_KEYS,
			)
		);
	}

	/**
	 * Passes the term context to the blocks that can use it.
	 *
	 * A block only receives the context keys it declares. A group used as a
	 * wrapper has no binding of its own to declare them, so they are added here.
	 *
	 * @param array  $args       Block type arguments.
	 * @param string $block_type Block type name.
	 * @return array
	 */
	public function add_term_context( $args, $block_type ) {
		if ( ! in_array( $block_type, self::WRAPPER_BLOCKS, true ) ) {
			return $args;
		}

		$uses_context = array();
		if ( isset( $args['uses_context'] ) && is_array( $args['uses_context'] ) ) {
			$uses_context = $args['uses_context'];
		}

		$args['uses_context'] = array_values( array_unique( array_merge( $uses_context, self::CONTEXT_KEYS ) ) );

		return $args;
	}

	/**
	 * Returns the bound value for a block attribute.
	 *
	 * @param array     $source_args    Binding arguments: `key` (required) and `size` (images only).
	 * @param \WP_Block $block_instance Block being rendered.
	 * @param string    $attribute_name Bound attribute, for example `content`, `id`, `url` or `alt`.
	 * @return mixed|null Null when no term resolves or the key has no value.
	 */
	public function get_value( $source_args, $block_instance, $attribute_name = '' ) {
		if ( ! is_array( $source_args ) || empty( $source_args['key'] ) || ! is_string( $source_args['key'] ) ) {
			return null;
		}

		$key  = $source_args['key'];
		$term = $this->resolve_term( $this->get_block_context( $block_instance ) );
		if ( null === $term ) {
			return null;
		}

		$raw = $this->get_raw( $term['term_id'], $key );

		if ( 'core/image' === $this->get_block_name( $block_instance ) ) {
			$value = $this->get_image_value( $term['term_id'], $key, $raw, $attribute_name, $source_args );
		} else {
			$value = $this->get_text_value( $raw );
		}

		/**
		 * Filters the value the `lsx/term-meta` source returns.
		 *
		 * @since 2.3.0
		 *
		 * @param mixed  $value          The value, or null when there is none.
		 * @param string $key            Meta key from the binding arguments.
		 * @param int    $term_id        Resolved term ID.
		 * @param string $taxonomy       Resolved taxonomy.
		 * @param string $attribute_name Bound block attribute.
		 */
		return apply_filters( 'lsx_to_term_meta_binding_value', $value, $key, $term['term_id'], $term['taxonomy'], $attribute_name );
	}

	/**
	 * Hides a term wrapper whose term meta is empty.
	 *
	 * Any group, paragraph, heading or image with the class
	 * `lsx-term-{key}-wrapper` renders only when the resolved term has a value
	 * for `{key}`, so blocks can be written by hand without a variation. With
	 * several such classes, every key needs a value. An image block also needs
	 * a valid image attachment. Nothing renders when no term resolves.
	 *
	 * @param string         $block_content Rendered block.
	 * @param array          $parsed_block  Parsed block.
	 * @param \WP_Block|null $block_obj     Block instance.
	 * @return string
	 */
	public function maybe_hide_term_wrapper( $block_content, $parsed_block, $block_obj = null ) {
		if ( ! isset( $parsed_block['blockName'] ) || ! in_array( $parsed_block['blockName'], self::WRAPPER_BLOCKS, true ) ) {
			return $block_content;
		}

		$keys = $this->get_wrapper_keys( isset( $parsed_block['attrs']['className'] ) ? $parsed_block['attrs']['className'] : '' );
		if ( empty( $keys ) ) {
			return $block_content;
		}

		$term = $this->resolve_term( $this->get_block_context( $block_obj ) );
		if ( null === $term ) {
			return '';
		}

		foreach ( $keys as $key ) {
			$raw = $this->get_raw( $term['term_id'], $key );

			if ( 'core/image' === $parsed_block['blockName'] ) {
				$has_value = 0 !== $this->get_attachment_id( $term['term_id'], $key, $raw );
			} else {
				$has_value = null !== $raw;
			}

			if ( ! $has_value ) {
				return '';
			}
		}

		return $block_content;
	}

	/**
	 * Returns the meta keys named by `lsx-term-{key}-wrapper` classes.
	 *
	 * @param mixed $class_name Block class names.
	 * @return string[]
	 */
	public function get_wrapper_keys( $class_name ) {
		if ( ! is_string( $class_name ) || false === strpos( $class_name, 'lsx-term-' ) ) {
			return array();
		}

		if ( ! preg_match_all( '/(?:^|\s)lsx-term-([a-z0-9_-]+?)-wrapper(?=\s|$)/', $class_name, $matches ) ) {
			return array();
		}

		return array_values( array_unique( $matches[1] ) );
	}

	/**
	 * Works out which term a block refers to.
	 *
	 * Block context (a Term Template item) wins over the queried term, so a
	 * Terms Query placed on a term archive still shows each item's own values.
	 *
	 * @param array $context Block context.
	 * @return array{term_id: int, taxonomy: string}|null
	 */
	public function resolve_term( $context ) {
		if ( is_array( $context ) && ! empty( $context['termId'] ) && 0 < absint( $context['termId'] ) ) {
			return array(
				'term_id'  => absint( $context['termId'] ),
				'taxonomy' => isset( $context['taxonomy'] ) && is_string( $context['taxonomy'] ) ? $context['taxonomy'] : '',
			);
		}

		return $this->get_queried_term();
	}

	/**
	 * Reads a term meta value without running the `get_term_metadata` filters.
	 *
	 * Tour Operator's placeholder images hook that filter and return a
	 * placeholder for an empty `thumbnail` or `banner`, so an empty field would
	 * otherwise never look empty. The key is read as given, then with hyphens
	 * and underscores swapped, so `page-image` and `page_image` both resolve.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Meta key.
	 * @return mixed|null Null when the key has no value.
	 */
	public function get_raw( $term_id, $key ) {
		$meta = $this->get_meta_cache( $term_id );

		foreach ( $this->get_key_variants( $key ) as $variant ) {
			if ( ! isset( $meta[ $variant ][0] ) ) {
				continue;
			}

			$value = maybe_unserialize( $meta[ $variant ][0] );
			if ( ! $this->is_empty_value( $value ) ) {
				return $value;
			}
		}

		return null;
	}

	/**
	 * Returns the meta keys to try, in order.
	 *
	 * @param string $key Meta key.
	 * @return string[]
	 */
	public function get_key_variants( $key ) {
		$variants = array( $key );

		if ( false !== strpos( $key, '-' ) ) {
			$variants[] = str_replace( '-', '_', $key );
		} elseif ( false !== strpos( $key, '_' ) ) {
			$variants[] = str_replace( '_', '-', $key );
		}

		return array_values( array_unique( $variants ) );
	}

	/**
	 * Whether a raw meta value counts as empty.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public function is_empty_value( $value ) {
		if ( null === $value || false === $value ) {
			return true;
		}

		if ( is_string( $value ) ) {
			return '' === trim( $value );
		}

		if ( is_array( $value ) ) {
			return empty( $value );
		}

		return false;
	}

	/**
	 * Turns a raw value into text for a paragraph, heading or other text binding.
	 *
	 * @param mixed $raw Raw meta value.
	 * @return string|null
	 */
	protected function get_text_value( $raw ) {
		if ( null === $raw || ! is_scalar( $raw ) ) {
			return null;
		}

		return wp_kses_post( (string) $raw );
	}

	/**
	 * Turns a raw value into the image attribute that is bound.
	 *
	 * @param int    $term_id        Term ID.
	 * @param string $key            Meta key.
	 * @param mixed  $raw            Raw meta value.
	 * @param string $attribute_name Bound attribute: `id`, `url` or `alt`.
	 * @param array  $source_args    Binding arguments.
	 * @return int|string|null
	 */
	protected function get_image_value( $term_id, $key, $raw, $attribute_name, $source_args ) {
		$attachment_id = $this->get_attachment_id( $term_id, $key, $raw );
		if ( 0 === $attachment_id ) {
			return null;
		}

		switch ( $attribute_name ) {
			case 'id':
				return $attachment_id;

			case 'url':
				$size = 'full';
				if ( ! empty( $source_args['size'] ) && is_string( $source_args['size'] ) ) {
					$size = $source_args['size'];
				}
				$url = $this->get_image_url( $attachment_id, $size );
				return $url ? $url : null;

			case 'alt':
				return $this->get_image_alt( $attachment_id );

			default:
				return null;
		}
	}

	/**
	 * Finds the image attachment ID behind a meta value.
	 *
	 * Image fields store an attachment ID. A CMB2 file field can instead hold a
	 * URL with the ID under `{key}_id`, so that is checked as a fallback. CMB2
	 * appends `_id` to the field ID as stored, so each spelling of the key is
	 * tried: `page_image` finds `page-image_id`.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Meta key.
	 * @param mixed  $raw     Raw meta value.
	 * @return int Attachment ID, or 0 when there is no valid image.
	 */
	public function get_attachment_id( $term_id, $key, $raw ) {
		if ( null !== $raw && ! is_numeric( $raw ) ) {
			$raw = null;
			foreach ( $this->get_key_variants( $key ) as $variant ) {
				$raw = $this->get_raw( $term_id, $variant . '_id' );
				if ( null !== $raw ) {
					break;
				}
			}
		}

		if ( null === $raw || ! is_numeric( $raw ) ) {
			return 0;
		}

		$attachment_id = absint( $raw );
		if ( 0 === $attachment_id || ! $this->is_image( $attachment_id ) ) {
			return 0;
		}

		return $attachment_id;
	}

	/**
	 * Returns the block's context.
	 *
	 * @param \WP_Block|object $block_instance Block being rendered.
	 * @return array
	 */
	protected function get_block_context( $block_instance ) {
		if ( is_object( $block_instance ) && isset( $block_instance->context ) && is_array( $block_instance->context ) ) {
			return $block_instance->context;
		}

		return array();
	}

	/**
	 * Returns the block's name.
	 *
	 * @param \WP_Block|object $block_instance Block being rendered.
	 * @return string
	 */
	protected function get_block_name( $block_instance ) {
		if ( is_object( $block_instance ) && ! empty( $block_instance->name ) ) {
			return (string) $block_instance->name;
		}

		if ( is_object( $block_instance ) && isset( $block_instance->parsed_block['blockName'] ) ) {
			return (string) $block_instance->parsed_block['blockName'];
		}

		return '';
	}

	/**
	 * Returns the queried term on a taxonomy, category or tag archive.
	 *
	 * @return array{term_id: int, taxonomy: string}|null
	 */
	protected function get_queried_term() {
		$queried = get_queried_object();

		if ( $queried instanceof \WP_Term ) {
			return array(
				'term_id'  => (int) $queried->term_id,
				'taxonomy' => (string) $queried->taxonomy,
			);
		}

		return null;
	}

	/**
	 * Returns every meta row for a term, straight from the meta cache.
	 *
	 * @param int $term_id Term ID.
	 * @return array<string, array> Meta values keyed by meta key.
	 */
	protected function get_meta_cache( $term_id ) {
		$cache = wp_cache_get( $term_id, 'term_meta' );

		if ( false === $cache ) {
			$all   = update_meta_cache( 'term', array( $term_id ) );
			$cache = isset( $all[ $term_id ] ) ? $all[ $term_id ] : array();
		}

		return is_array( $cache ) ? $cache : array();
	}

	/**
	 * Whether an attachment is an image.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	protected function is_image( $attachment_id ) {
		return wp_attachment_is_image( $attachment_id );
	}

	/**
	 * Returns an image's URL at a size.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size.
	 * @return string|false
	 */
	protected function get_image_url( $attachment_id, $size ) {
		return wp_get_attachment_image_url( $attachment_id, $size );
	}

	/**
	 * Returns an image's alt text.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	protected function get_image_alt( $attachment_id ) {
		return (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	}
}
