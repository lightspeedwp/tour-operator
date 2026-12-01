<?php

/**
 * Unit tests for how Modals prints its modal content (TO-297).
 *
 * Runs without a WordPress environment, like QueryLoopFeaturedCacheTest.php:
 * the WordPress functions the class calls are stubbed so the real class
 * methods are exercised. wpautop() and wp_kses() are stubbed with markers,
 * so the tests can tell which content went through them.
 *
 * @package Tour_Operator
 * @subpackage Tests
 */

use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Stub of WordPress's get_option(), backed by an in-memory array.
	 *
	 * @param string $option  Option name.
	 * @param mixed  $default Default value.
	 * @return mixed Stored value, or the default.
	 * @since 2.3.0
	 */
	function get_option( $option, $default = false ) {
		return $GLOBALS['__test_option_store'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * Stub of WordPress's update_option(), backed by an in-memory array.
	 *
	 * @param string    $option   Option name.
	 * @param mixed     $value    Value to store.
	 * @param bool|null $autoload Unused by the stub.
	 * @return bool Always true.
	 * @since 2.3.0
	 */
	function update_option( $option, $value, $autoload = null ) {
		$GLOBALS['__test_option_store'][ $option ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Stub of WordPress's add_action(); hooks are not run in these tests.
	 *
	 * @return bool Always true.
	 * @since 2.3.0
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
	 * @since 2.3.0
	 */
	function add_filter() {
		return true;
	}
}

if ( ! function_exists( 'wp_enqueue_script' ) ) {
	/**
	 * Stub of WordPress's wp_enqueue_script().
	 *
	 * @return void
	 * @since 2.3.0
	 */
	function wp_enqueue_script() {
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	/**
	 * Stub of WordPress's esc_attr().
	 *
	 * @param string $text Text to escape.
	 * @return string Escaped text.
	 * @since 2.3.0
	 */
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES );
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	/**
	 * Stub of WordPress's esc_attr__(); returns the escaped text untranslated.
	 *
	 * @param string $text   Text to translate.
	 * @param string $domain Text domain (unused).
	 * @return string Escaped text.
	 * @since 2.3.0
	 */
	function esc_attr__( $text, $domain = 'default' ) {
		return esc_attr( $text );
	}
}

if ( ! function_exists( 'do_blocks' ) ) {
	/**
	 * Stub of WordPress's do_blocks(): returns the rendered markup the test
	 * set for the template part, like a template part with a form in it.
	 *
	 * @param string $content Block markup.
	 * @return string Rendered HTML.
	 * @since 2.3.0
	 */
	function do_blocks( $content ) {
		return $GLOBALS['__test_rendered_template_part'] ?? '';
	}
}

if ( ! function_exists( 'wpautop' ) ) {
	/**
	 * Stub of WordPress's wpautop() that marks the content it receives.
	 *
	 * @param string $text Text to format.
	 * @return string Marked text.
	 * @since 2.3.0
	 */
	function wpautop( $text ) {
		return '[wpautop]' . $text;
	}
}

if ( ! function_exists( 'wp_kses_allowed_html' ) ) {
	/**
	 * Stub of WordPress's wp_kses_allowed_html().
	 *
	 * @param string $context Context name.
	 * @return array Allowed tags.
	 * @since 2.3.0
	 */
	function wp_kses_allowed_html( $context = '' ) {
		return array( 'p' => array() );
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	/**
	 * Stub of WordPress's wp_kses() that marks the content it receives and
	 * encodes "&&" as real kses does inside script text.
	 *
	 * @param string $content Content to filter.
	 * @param array  $allowed Allowed tags (unused).
	 * @return string Marked content.
	 * @since 2.3.0
	 */
	function wp_kses( $content, $allowed = array() ) {
		return '[wp_kses]' . str_replace( '&&', '&amp;&amp;', $content );
	}
}

require_once dirname( __DIR__, 2 ) . '/includes/classes/frontend/class-modals.php';

/**
 * Tests for Modals output.
 */
class ModalsTest extends TestCase {

	/**
	 * A rendered template part with an inline script, as Gravity Forms prints.
	 *
	 * @var string
	 */
	const TEMPLATE_PART = '<div class="wp-block-group"><form id="gform_4"></form><script>if ( a && b ) { show(); }</script></div>';

	/**
	 * Reset the stub stores before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['__test_option_store']           = array();
		$GLOBALS['__test_rendered_template_part'] = self::TEMPLATE_PART;
	}

	/**
	 * Print the content modals and return the HTML.
	 *
	 * @param \lsx\frontend\Modals $modals Instance to print.
	 * @return string Printed HTML.
	 */
	private function print_modal_contents( $modals ) {
		ob_start();
		$modals->output_modal_contents();
		return ob_get_clean();
	}

	/**
	 * A Modal Button template part is printed as rendered: no wpautop(), no
	 * wp_kses(), and its script text is unchanged.
	 *
	 * @return void
	 */
	public function test_template_part_modal_is_printed_as_rendered() {
		$modals = new \lsx\frontend\Modals();
		$modals->register_modal_content( 'modal-tour-enquiry' );

		$html = $this->print_modal_contents( $modals );

		$this->assertStringContainsString( 'id="to-modal-modal-tour-enquiry"', $html );
		$this->assertStringContainsString( self::TEMPLATE_PART, $html );
		$this->assertStringNotContainsString( '[wpautop]', $html );
		$this->assertStringNotContainsString( '[wp_kses]', $html );
		$this->assertStringNotContainsString( '&amp;&amp;', $html );
	}

	/**
	 * Travel information still goes through wpautop() and wp_kses().
	 *
	 * @return void
	 */
	public function test_travel_information_modal_still_goes_through_wpautop_and_kses() {
		$modals                              = new \lsx\frontend\Modals();
		$modals->modal_contents['electricity'] = '<h2>Electricity</h2>Plugs && sockets.';

		$html = $this->print_modal_contents( $modals );

		$this->assertStringStartsWith( '[wp_kses]', $html );
		$this->assertStringContainsString( '[wpautop]<h2>Electricity</h2>', $html );
		$this->assertStringContainsString( 'Plugs &amp;&amp; sockets.', $html );
	}

	/**
	 * Both kinds of modal on one page keep their own handling.
	 *
	 * @return void
	 */
	public function test_mixed_modals_keep_their_own_handling() {
		$modals                              = new \lsx\frontend\Modals();
		$modals->modal_contents['electricity'] = 'Plugs && sockets.';
		$modals->register_modal_content( 'modal-request-info' );

		$html = $this->print_modal_contents( $modals );

		$this->assertSame( 1, substr_count( $html, '[wp_kses]' ) );
		$this->assertStringContainsString( 'Plugs &amp;&amp; sockets.', $html );
		$this->assertStringContainsString( self::TEMPLATE_PART, $html );
	}

	/**
	 * The allowed SVG attributes include the lower-case "viewbox" that kses
	 * compares against, so the close button keeps its viewBox.
	 *
	 * @return void
	 */
	public function test_allowed_svg_attributes_include_lower_case_viewbox() {
		$modals = new \lsx\frontend\Modals();
		$method = new \ReflectionMethod( $modals, 'get_modal_allowed_html' );
		$method->setAccessible( true );

		$allowed = $method->invoke( $modals );

		$this->assertArrayHasKey( 'viewbox', $allowed['svg'] );
	}
}
