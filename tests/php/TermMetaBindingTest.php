<?php

/**
 * Unit tests for the `lsx/term-meta` block bindings source (TSP-118).
 *
 * Runs without a WordPress environment, like QueryLoopFeaturedCacheTest.php.
 * The class keeps every WordPress lookup in a small protected method, so the
 * test subclass below replaces those with in-memory fixtures and the real
 * resolution, key and value logic is exercised.
 *
 * @package Tour_Operator
 * @subpackage Tests
 */

use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Stub of WordPress's add_action(); hooks are not run in these tests.
	 *
	 * @return bool Always true.
	 */
	function add_action() {
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * Stub of WordPress's add_filter(); hooks are not run in these tests.
	 *
	 * @return bool Always true.
	 */
	function add_filter() {
		return true;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Stub of WordPress's apply_filters(): returns the value unchanged.
	 *
	 * @param string $hook  Hook name.
	 * @param mixed  $value Value to filter.
	 * @return mixed
	 */
	function apply_filters( $hook, $value ) {
		return $value;
	}
}

if ( ! function_exists( 'absint' ) ) {
	/**
	 * Stub of WordPress's absint().
	 *
	 * @param mixed $maybeint Value to convert.
	 * @return int
	 */
	function absint( $maybeint ) {
		return abs( (int) $maybeint );
	}
}

if ( ! function_exists( 'maybe_unserialize' ) ) {
	/**
	 * Stub of WordPress's maybe_unserialize().
	 *
	 * @param mixed $data Value to maybe unserialize.
	 * @return mixed
	 */
	function maybe_unserialize( $data ) {
		if ( is_string( $data ) && preg_match( '/^(a|O|s|i|b|d):/', $data ) ) {
			$value = @unserialize( $data ); // phpcs:ignore
			return false === $value && 'b:0;' !== $data ? $data : $value;
		}
		return $data;
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	/**
	 * Stub of WordPress's wp_kses_post(): strips script tags, which is enough
	 * to show the value went through sanitising.
	 *
	 * @param string $data Content.
	 * @return string
	 */
	function wp_kses_post( $data ) {
		return preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $data );
	}
}

if ( ! function_exists( '__' ) ) {
	/**
	 * Stub of WordPress's __().
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function __( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'wp_cache_get' ) ) {
	/**
	 * Stub of WordPress's wp_cache_get(), backed by a global array.
	 *
	 * @param int|string $key   Cache key.
	 * @param string     $group Cache group.
	 * @return mixed False on a miss.
	 */
	function wp_cache_get( $key, $group = '' ) {
		return $GLOBALS['to_test_object_cache'][ $group ][ $key ] ?? false;
	}
}

if ( ! function_exists( 'update_meta_cache' ) ) {
	/**
	 * Stub of WordPress's update_meta_cache(): copies the "database" rows
	 * into the object cache, as core does.
	 *
	 * @param string $meta_type Meta type.
	 * @param int[]  $ids       Object IDs.
	 * @return array Rows by object ID.
	 */
	function update_meta_cache( $meta_type, $ids ) {
		$rows = array();
		foreach ( $ids as $id ) {
			$rows[ $id ] = $GLOBALS['to_test_meta_rows'][ $meta_type ][ $id ] ?? array();
			$GLOBALS['to_test_object_cache'][ $meta_type . '_meta' ][ $id ] = $rows[ $id ];
		}
		return $rows;
	}
}

if ( ! function_exists( 'get_term_meta' ) ) {
	/**
	 * Stub of get_term_meta() with Tour Operator's placeholder filter active:
	 * thumbnail and banner always report a placeholder. get_raw() must not
	 * read through it.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Meta key.
	 * @param bool   $single  Single value.
	 * @return mixed
	 */
	function get_term_meta( $term_id, $key = '', $single = false ) {
		if ( in_array( $key, array( 'thumbnail', 'banner' ), true ) ) {
			return $single ? 'lsx-placeholder' : array( 'lsx-placeholder' );
		}
		return $GLOBALS['to_test_meta_rows']['term'][ $term_id ][ $key ][0] ?? '';
	}
}

require_once dirname( __DIR__, 2 ) . '/includes/classes/blocks/class-term-meta.php';
require_once dirname( __DIR__, 2 ) . '/includes/classes/blocks/class-query-loop.php';

/**
 * Term_Meta with its WordPress lookups replaced by fixtures.
 */
class TO_Test_Term_Meta extends \lsx\blocks\Term_Meta {

	/**
	 * Raw term meta rows: [ term_id => [ key => [ value, ... ] ] ].
	 *
	 * @var array
	 */
	public $meta = array();

	/**
	 * The queried term, or null when the page is not a term archive.
	 *
	 * @var array|null
	 */
	public $queried = null;

	/**
	 * Image attachments: [ id => [ 'alt' => string ] ].
	 *
	 * @var array
	 */
	public $images = array();

	/**
	 * Fixture-backed meta cache.
	 *
	 * @param int $term_id Term ID.
	 * @return array
	 */
	protected function get_meta_cache( $term_id ) {
		return $this->meta[ $term_id ] ?? array();
	}

	/**
	 * Fixture-backed queried term.
	 *
	 * @return array|null
	 */
	protected function get_queried_term() {
		return $this->queried;
	}

	/**
	 * Fixture-backed image check.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	protected function is_image( $attachment_id ) {
		return isset( $this->images[ $attachment_id ] );
	}

	/**
	 * Fixture-backed image URL.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size.
	 * @return string
	 */
	protected function get_image_url( $attachment_id, $size ) {
		return 'https://example.test/' . $attachment_id . '-' . $size . '.jpg';
	}

	/**
	 * Fixture-backed alt text.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	protected function get_image_alt( $attachment_id ) {
		return $this->images[ $attachment_id ]['alt'] ?? '';
	}
}

/**
 * Tests for Term_Meta.
 */
class TermMetaBindingTest extends TestCase {

	/**
	 * Class under test.
	 *
	 * @var TO_Test_Term_Meta
	 */
	private $source;

	/**
	 * Sets up two terms: 11 (travel-style) and 22 (who), plus two images.
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->source         = new TO_Test_Term_Meta();
		$this->source->images = array(
			501 => array( 'alt' => 'Beach at sunset' ),
			502 => array( 'alt' => 'Family on a game drive' ),
		);
		$this->source->meta   = array(
			11 => array(
				'tagline'    => array( 'Beach & Relaxation' ),
				'subheading' => array( 'Sun, sea and serenity' ),
				'page-image' => array( '501' ),
				'thumbnail'  => array( '' ),
			),
			22 => array(
				'tagline'    => array( 'Families' ),
				'page_image' => array( '502' ),
				'thumbnail'  => array( '502' ),
			),
		);
	}

	/**
	 * Builds a block instance as the bindings API passes it.
	 *
	 * @param string $name    Block name.
	 * @param array  $context Block context.
	 * @return object
	 */
	private function block( $name, $context = array() ) {
		return (object) array(
			'name'         => $name,
			'context'      => $context,
			'parsed_block' => array( 'blockName' => $name ),
		);
	}

	/**
	 * Block context wins over the queried term.
	 */
	public function test_context_term_wins_over_queried_term() {
		$this->source->queried = array(
			'term_id'  => 22,
			'taxonomy' => 'who',
		);

		$term = $this->source->resolve_term(
			array(
				'termId'   => 11,
				'taxonomy' => 'travel-style',
			)
		);

		$this->assertSame(
			array(
				'term_id'  => 11,
				'taxonomy' => 'travel-style',
			),
			$term
		);
	}

	/**
	 * With no context, the queried term on an archive is used.
	 */
	public function test_queried_term_used_without_context() {
		$this->source->queried = array(
			'term_id'  => 22,
			'taxonomy' => 'who',
		);

		$this->assertSame( 22, $this->source->resolve_term( array() )['term_id'] );
	}

	/**
	 * On a term archive, bound blocks with no term context get the archive
	 * term's tagline and featured image.
	 */
	public function test_archive_values_without_context() {
		$this->source->queried = array(
			'term_id'  => 22,
			'taxonomy' => 'who',
		);

		$paragraph = $this->block( 'core/paragraph' );
		$image     = $this->block( 'core/image' );
		$args      = array( 'key' => 'thumbnail' );

		$this->assertSame( 'Families', $this->source->get_value( array( 'key' => 'tagline' ), $paragraph, 'content' ) );
		$this->assertSame( 502, $this->source->get_value( $args, $image, 'id' ) );
		$this->assertSame( 'https://example.test/502-full.jpg', $this->source->get_value( $args, $image, 'url' ) );
		$this->assertSame( 'Family on a game drive', $this->source->get_value( $args, $image, 'alt' ) );
	}

	/**
	 * No context and no queried term: nothing resolves.
	 */
	public function test_nothing_resolves_on_a_post() {
		$this->assertNull( $this->source->resolve_term( array() ) );
		$this->assertNull( $this->source->get_value( array( 'key' => 'tagline' ), $this->block( 'core/paragraph' ), 'content' ) );
	}

	/**
	 * Text keys return the term's own value.
	 */
	public function test_text_value_for_context_term() {
		$value = $this->source->get_value(
			array( 'key' => 'tagline' ),
			$this->block( 'core/paragraph', array( 'termId' => 11 ) ),
			'content'
		);

		$this->assertSame( 'Beach & Relaxation', $value );
	}

	/**
	 * A heading bound to a project key works with no Tour Operator code for it.
	 */
	public function test_any_key_on_any_block_text() {
		$value = $this->source->get_value(
			array( 'key' => 'subheading' ),
			$this->block( 'core/heading', array( 'termId' => 11 ) ),
			'content'
		);

		$this->assertSame( 'Sun, sea and serenity', $value );
	}

	/**
	 * Text goes through wp_kses_post().
	 */
	public function test_text_value_is_sanitised() {
		$this->source->meta[11]['tagline'] = array( 'Hello<script>alert(1)</script>' );

		$value = $this->source->get_value(
			array( 'key' => 'tagline' ),
			$this->block( 'core/paragraph', array( 'termId' => 11 ) ),
			'content'
		);

		$this->assertSame( 'Hello', $value );
	}

	/**
	 * Both spellings of a key resolve either stored spelling.
	 */
	public function test_hyphen_and_underscore_keys_resolve() {
		$this->assertSame( '501', $this->source->get_raw( 11, 'page-image' ) );
		$this->assertSame( '501', $this->source->get_raw( 11, 'page_image' ) );
		$this->assertSame( '502', $this->source->get_raw( 22, 'page_image' ) );
		$this->assertSame( '502', $this->source->get_raw( 22, 'page-image' ) );
	}

	/**
	 * Empty strings, whitespace and missing keys are empty.
	 */
	public function test_empty_values_are_null() {
		$this->source->meta[11]['subheading'] = array( '   ' );

		$this->assertNull( $this->source->get_raw( 11, 'thumbnail' ) );
		$this->assertNull( $this->source->get_raw( 11, 'subheading' ) );
		$this->assertNull( $this->source->get_raw( 11, 'missing' ) );
	}

	/**
	 * Image bindings return the ID, URL and alt text.
	 */
	public function test_image_attributes() {
		$block = $this->block( 'core/image', array( 'termId' => 22 ) );
		$args  = array( 'key' => 'thumbnail' );

		$this->assertSame( 502, $this->source->get_value( $args, $block, 'id' ) );
		$this->assertSame( 'https://example.test/502-full.jpg', $this->source->get_value( $args, $block, 'url' ) );
		$this->assertSame( 'Family on a game drive', $this->source->get_value( $args, $block, 'alt' ) );
	}

	/**
	 * The `size` argument picks the image size for the URL.
	 */
	public function test_image_size_argument() {
		$value = $this->source->get_value(
			array(
				'key'  => 'page-image',
				'size' => 'large',
			),
			$this->block( 'core/image', array( 'termId' => 11 ) ),
			'url'
		);

		$this->assertSame( 'https://example.test/501-large.jpg', $value );
	}

	/**
	 * An empty image field returns nothing, so no placeholder is shown.
	 */
	public function test_empty_image_returns_null() {
		$block = $this->block( 'core/image', array( 'termId' => 11 ) );

		$this->assertNull( $this->source->get_value( array( 'key' => 'thumbnail' ), $block, 'url' ) );
		$this->assertNull( $this->source->get_value( array( 'key' => 'thumbnail' ), $block, 'id' ) );
	}

	/**
	 * A deleted or non-image attachment counts as empty.
	 */
	public function test_non_image_attachment_returns_null() {
		$this->source->meta[11]['thumbnail'] = array( '999' );

		$value = $this->source->get_value(
			array( 'key' => 'thumbnail' ),
			$this->block( 'core/image', array( 'termId' => 11 ) ),
			'url'
		);

		$this->assertNull( $value );
	}

	/**
	 * A URL with the ID under `{key}_id` (CMB2 file field) uses the ID.
	 */
	public function test_cmb2_url_with_id_fallback() {
		$this->source->meta[11]['banner']    = array( 'https://example.test/old.jpg' );
		$this->source->meta[11]['banner_id'] = array( '501' );

		$value = $this->source->get_value(
			array( 'key' => 'banner' ),
			$this->block( 'core/image', array( 'termId' => 11 ) ),
			'id'
		);

		$this->assertSame( 501, $value );
	}

	/**
	 * A URL with the ID under `{key}_id` resolves from either key spelling,
	 * keeping the spelling CMB2 stored (`page-image` + `page-image_id`).
	 */
	public function test_cmb2_url_with_id_fallback_either_spelling() {
		$this->source->meta[22] = array(
			'page-image'    => array( 'https://example.test/old.jpg' ),
			'page-image_id' => array( '502' ),
		);

		foreach ( array( 'page_image', 'page-image' ) as $key ) {
			$block = $this->block( 'core/image', array( 'termId' => 22 ) );
			$this->assertSame( 502, $this->source->get_value( array( 'key' => $key ), $block, 'id' ), $key );
			$this->assertSame( 'https://example.test/502-full.jpg', $this->source->get_value( array( 'key' => $key ), $block, 'url' ), $key );
			$this->assertSame( 'Family on a game drive', $this->source->get_value( array( 'key' => $key ), $block, 'alt' ), $key );
		}
	}

	/**
	 * The real cache read skips the placeholder filter, on a cache hit and
	 * on a miss that primes the cache.
	 */
	public function test_get_raw_reads_cache_not_placeholder_filter() {
		$GLOBALS['to_test_meta_rows']['term'][33] = array(
			'thumbnail' => array( '' ),
			'tagline'   => array( 'Honeymoon' ),
		);
		unset( $GLOBALS['to_test_object_cache']['term_meta'][33] );

		$source = new \lsx\blocks\Term_Meta();

		$this->assertSame( 'lsx-placeholder', get_term_meta( 33, 'thumbnail', true ), 'Stub filter is active.' );

		// Cache miss: primed through update_meta_cache().
		$this->assertNull( $source->get_raw( 33, 'thumbnail' ) );
		$this->assertSame( 'Honeymoon', $source->get_raw( 33, 'tagline' ) );

		// Cache hit.
		$this->assertArrayHasKey( 33, $GLOBALS['to_test_object_cache']['term_meta'] );
		$this->assertNull( $source->get_raw( 33, 'thumbnail' ) );
		$this->assertNull( $source->get_raw( 33, 'banner' ) );
	}

	/**
	 * A missing or invalid key returns nothing.
	 */
	public function test_missing_key_argument() {
		$block = $this->block( 'core/paragraph', array( 'termId' => 11 ) );

		$this->assertNull( $this->source->get_value( array(), $block, 'content' ) );
		$this->assertNull( $this->source->get_value( array( 'key' => array( 'tagline' ) ), $block, 'content' ) );
	}

	/**
	 * The four wrapper blocks get the term context; other blocks do not.
	 */
	public function test_term_context_added_to_wrapper_blocks() {
		$args = $this->source->add_term_context( array( 'uses_context' => array( 'postId' ) ), 'core/group' );
		$this->assertSame( array( 'postId', 'termId', 'taxonomy' ), $args['uses_context'] );

		$args = $this->source->add_term_context( array(), 'core/image' );
		$this->assertSame( array( 'termId', 'taxonomy' ), $args['uses_context'] );

		$args = $this->source->add_term_context( array( 'uses_context' => array( 'termId' ) ), 'core/heading' );
		$this->assertSame( array( 'termId', 'taxonomy' ), $args['uses_context'] );

		$this->assertSame( array(), $this->source->add_term_context( array(), 'core/button' ) );
	}
	/**
	 * Builds the parsed block render_block passes.
	 *
	 * @param string $name       Block name.
	 * @param string $class_name Class names.
	 * @return array
	 */
	private function parsed( $name, $class_name ) {
		return array(
			'blockName' => $name,
			'attrs'     => array( 'className' => $class_name ),
		);
	}

	/**
	 * Wrapper keys come from every lsx-term-{key}-wrapper class, hyphens kept.
	 */
	public function test_wrapper_keys_from_class_names() {
		$this->assertSame( array( 'tagline' ), $this->source->get_wrapper_keys( 'lsx-term-tagline-wrapper' ) );
		$this->assertSame( array( 'page-image' ), $this->source->get_wrapper_keys( 'is-style-x lsx-term-page-image-wrapper alignwide' ) );
		$this->assertSame( array( 'page_image', 'subheading' ), $this->source->get_wrapper_keys( 'lsx-term-page_image-wrapper lsx-term-subheading-wrapper' ) );
		$this->assertSame( array(), $this->source->get_wrapper_keys( 'lsx-tagline-wrapper' ) );
		$this->assertSame( array(), $this->source->get_wrapper_keys( 'my-lsx-term-tagline-wrapper-x' ) );
		$this->assertSame( array(), $this->source->get_wrapper_keys( null ) );
	}

	/**
	 * A wrapper with a value renders unchanged.
	 */
	public function test_wrapper_with_value_renders() {
		$html = $this->source->maybe_hide_term_wrapper(
			'<p class="lsx-term-tagline-wrapper">Beach</p>',
			$this->parsed( 'core/paragraph', 'lsx-term-tagline-wrapper' ),
			$this->block( 'core/paragraph', array( 'termId' => 11 ) )
		);

		$this->assertSame( '<p class="lsx-term-tagline-wrapper">Beach</p>', $html );
	}

	/**
	 * An empty image field hides only the image wrapper.
	 */
	public function test_empty_thumbnail_hides_only_its_wrapper() {
		$context = array( 'termId' => 11 );

		$image = $this->source->maybe_hide_term_wrapper(
			'<figure class="lsx-term-thumbnail-wrapper"></figure>',
			$this->parsed( 'core/image', 'lsx-term-thumbnail-wrapper' ),
			$this->block( 'core/image', $context )
		);
		$tagline = $this->source->maybe_hide_term_wrapper(
			'<p>Beach</p>',
			$this->parsed( 'core/paragraph', 'lsx-term-tagline-wrapper' ),
			$this->block( 'core/paragraph', $context )
		);

		$this->assertSame( '', $image );
		$this->assertSame( '<p>Beach</p>', $tagline );
	}

	/**
	 * An empty text field hides its wrapper; a group hides with its children.
	 */
	public function test_empty_text_hides_group_wrapper() {
		$html = $this->source->maybe_hide_term_wrapper(
			'<div class="wp-block-group"><h2></h2></div>',
			$this->parsed( 'core/group', 'lsx-term-subheading-wrapper' ),
			$this->block( 'core/group', array( 'termId' => 22 ) )
		);

		$this->assertSame( '', $html );
	}

	/**
	 * An image wrapper needs a real image; a deleted attachment hides it.
	 */
	public function test_image_wrapper_needs_valid_attachment() {
		$this->source->meta[22]['thumbnail'] = array( '999' );

		$html = $this->source->maybe_hide_term_wrapper(
			'<figure></figure>',
			$this->parsed( 'core/image', 'lsx-term-thumbnail-wrapper' ),
			$this->block( 'core/image', array( 'termId' => 22 ) )
		);

		$this->assertSame( '', $html );
	}

	/**
	 * Every key in a multi-key wrapper needs a value.
	 */
	public function test_all_keys_need_values() {
		$html = $this->source->maybe_hide_term_wrapper(
			'<div></div>',
			$this->parsed( 'core/group', 'lsx-term-tagline-wrapper lsx-term-subheading-wrapper' ),
			$this->block( 'core/group', array( 'termId' => 22 ) )
		);

		$this->assertSame( '', $html );
	}

	/**
	 * With no term to read, the wrapper hides.
	 */
	public function test_wrapper_hides_without_a_term() {
		$html = $this->source->maybe_hide_term_wrapper(
			'<p>Beach</p>',
			$this->parsed( 'core/paragraph', 'lsx-term-tagline-wrapper' ),
			$this->block( 'core/paragraph' )
		);

		$this->assertSame( '', $html );
	}

	/**
	 * On a term archive, the queried term decides.
	 */
	public function test_wrapper_uses_queried_term() {
		$this->source->queried = array(
			'term_id'  => 22,
			'taxonomy' => 'who',
		);

		$html = $this->source->maybe_hide_term_wrapper(
			'<figure></figure>',
			$this->parsed( 'core/image', 'lsx-term-page-image-wrapper' ),
			null
		);

		$this->assertSame( '<figure></figure>', $html );
	}

	/**
	 * Other blocks and classes are left alone.
	 */
	public function test_unrelated_blocks_untouched() {
		$this->assertSame( 'x', $this->source->maybe_hide_term_wrapper( 'x', $this->parsed( 'core/button', 'lsx-term-tagline-wrapper' ), null ) );
		$this->assertSame( 'x', $this->source->maybe_hide_term_wrapper( 'x', $this->parsed( 'core/paragraph', 'lsx-tagline-wrapper' ), null ) );
		$this->assertSame( 'x', $this->source->maybe_hide_term_wrapper( 'x', array( 'blockName' => null ), null ) );
	}

	/**
	 * The post wrapper rule leaves term wrappers to Term_Meta.
	 *
	 * Without the guard, lsx-term-tagline-wrapper matches the post rule's
	 * pattern, is read as post meta `term_tagline`, and is removed.
	 */
	public function test_post_wrapper_rule_ignores_term_wrappers() {
		$query_loop = new \lsx\blocks\Query_Loop();

		foreach ( array( 'core/paragraph', 'core/group' ) as $name ) {
			$html = $query_loop->maybe_hide_varitaion(
				'<p>Beach</p>',
				$this->parsed( $name, 'lsx-term-tagline-wrapper' ),
				null
			);
			$this->assertSame( '<p>Beach</p>', $html );
		}
	}
}
