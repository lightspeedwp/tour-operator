<?php

/**
 * Unit Tests for the breadcrumb link helpers
 *
 * Tests lsx\legacy\Breadcrumb_Links with stubbed WordPress functions, so they
 * run without a WordPress environment.
 *
 * @package Tour_Operator
 * @subpackage Tests
 */

if (! function_exists('is_taxonomy_viewable')) {
	/**
	 * Stub for is_taxonomy_viewable(): the continent taxonomy is not public.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return bool
	 */
	function is_taxonomy_viewable($taxonomy)
	{
		return 'continent' !== $taxonomy;
	}
}

if (! function_exists('get_term_link')) {
	/**
	 * Stub for get_term_link(): a pretty link, or an error for a term marked broken.
	 *
	 * @param object $term Term object.
	 * @return string|WP_Error
	 */
	function get_term_link($term)
	{
		if (! empty($term->broken)) {
			return new WP_Error('invalid_term', 'Empty Term.');
		}

		return 'https://example.com/' . $term->taxonomy . '/' . $term->slug . '/';
	}
}

if (! class_exists('WP_Error')) {
	/**
	 * Minimal WP_Error stand-in.
	 */
	class WP_Error
	{
		/**
		 * Constructor.
		 *
		 * @param string $code    Error code.
		 * @param string $message Error message.
		 */
		public function __construct($code = '', $message = '')
		{
		}
	}
}

if (! function_exists('is_wp_error')) {
	/**
	 * Stub for is_wp_error().
	 *
	 * @param mixed $thing Value to check.
	 * @return bool
	 */
	function is_wp_error($thing)
	{
		return $thing instanceof WP_Error;
	}
}

require_once dirname(dirname(dirname(__FILE__))) . '/includes/classes/legacy/class-breadcrumb-links.php';

use PHPUnit\Framework\TestCase;
use lsx\legacy\Breadcrumb_Links;

/**
 * Unit tests for lsx\legacy\Breadcrumb_Links.
 */
class BreadcrumbLinksTest extends TestCase
{
	/**
	 * Builds a term-like object.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $name     Term name.
	 * @param bool   $broken   Whether get_term_link() should fail.
	 * @return object
	 */
	private function term($taxonomy, $name, $broken = false)
	{
		return (object) array(
			'taxonomy' => $taxonomy,
			'name'     => $name,
			'slug'     => strtolower(str_replace(' ', '-', $name)),
			'broken'   => $broken,
		);
	}

	/**
	 * A term of a public taxonomy becomes a linked step.
	 */
	public function test_term_crumb_links_a_public_term()
	{
		$this->assertSame(
			array(
				'text' => 'Wildlife Safaris',
				'url'  => 'https://example.com/travel-style/wildlife-safaris/',
			),
			Breadcrumb_Links::term_crumb($this->term('travel-style', 'Wildlife Safaris'))
		);
	}

	/**
	 * A term of a taxonomy with no public archive gets no step.
	 */
	public function test_term_crumb_skips_a_taxonomy_without_public_pages()
	{
		$this->assertNull(Breadcrumb_Links::term_crumb($this->term('continent', 'Africa')));
	}

	/**
	 * A term whose link fails gets no step, and neither does a non-term.
	 */
	public function test_term_crumb_skips_errors_and_non_terms()
	{
		$this->assertNull(Breadcrumb_Links::term_crumb($this->term('travel-style', 'Gone', true)));
		$this->assertNull(Breadcrumb_Links::term_crumb(false));
		$this->assertNull(Breadcrumb_Links::term_crumb(null));
	}

	/**
	 * A step with no link is removed, the order of the rest is kept, and the
	 * last step stays even without a link.
	 */
	public function test_remove_unlinked_drops_steps_without_a_link()
	{
		$crumbs = array(
			array('text' => 'Home', 'url' => 'https://example.com'),
			array('text' => 'Destinations', 'url' => false),
			array('text' => 'Botswana', 'url' => 'https://example.com/destination/botswana/'),
			array('text' => 'Okavango Delta', 'url' => ''),
		);

		$this->assertSame(
			array('Home', 'Botswana', 'Okavango Delta'),
			array_column(Breadcrumb_Links::remove_unlinked($crumbs), 'text')
		);
	}

	/**
	 * Empty strings and errors are removed; Yoast's own steps without a `url` key stay.
	 */
	public function test_remove_unlinked_keeps_yoast_steps()
	{
		$crumbs = array(
			array('text' => 'Home', 'url' => 'https://example.com'),
			array('ptarchive' => 'post'),
			array('text' => 'Empty', 'url' => ''),
			array('text' => 'Error', 'url' => new WP_Error()),
			array('id' => 12),
		);

		$this->assertSame(
			array(
				array('text' => 'Home', 'url' => 'https://example.com'),
				array('ptarchive' => 'post'),
				array('id' => 12),
			),
			Breadcrumb_Links::remove_unlinked($crumbs)
		);
	}

	/**
	 * A trail of one step, or not an array, is returned unchanged.
	 */
	public function test_remove_unlinked_leaves_short_input()
	{
		$this->assertSame(array(array('text' => 'Home', 'url' => '')), Breadcrumb_Links::remove_unlinked(array(array('text' => 'Home', 'url' => ''))));
		$this->assertSame('x', Breadcrumb_Links::remove_unlinked('x'));
	}
}
