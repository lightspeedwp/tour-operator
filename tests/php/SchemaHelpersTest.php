<?php

/**
 * Unit Tests for Schema Helper Methods
 *
 * Tests the pure-PHP normalisation methods in lsx\schema\Helpers that carry
 * no WordPress dependency, so they can run without a WordPress environment.
 *
 * @package Tour_Operator
 * @subpackage Tests
 */

// Stub WordPress functions used by the helpers so the file can be loaded
// without a WordPress environment.
if (! function_exists('wp_strip_all_tags')) {
	/**
	 * Stub for wp_strip_all_tags().
	 *
	 * @param string $text           Input text.
	 * @param bool   $remove_breaks  Unused in stub.
	 * @return string
	 */
	function wp_strip_all_tags($text, $remove_breaks = false)
	{
		return strip_tags((string) $text);
	}
}

if (! function_exists('apply_filters')) {
	/**
	 * Stub for apply_filters() – returns the second argument unchanged.
	 *
	 * @param string $hook   Unused.
	 * @param mixed  $value  Value to return.
	 * @param mixed  ...$args Additional arguments (unused).
	 * @return mixed
	 */
	function apply_filters($hook, $value, ...$args)
	{
		return $value;
	}
}

if (! function_exists('get_the_title')) {
	/**
	 * Stub for get_the_title() – returns the title as WordPress formats it,
	 * with `&` and a curly apostrophe encoded.
	 *
	 * @param int $post Post ID (unused).
	 * @return string
	 */
	function get_the_title($post = 0)
	{
		return 'Luxury Samburu &amp; Mara <em>Flying</em> Safari &#8211; Kenya&#8217;s best';
	}
}

if (! function_exists('get_post_meta')) {
	/**
	 * Stub for get_post_meta() – reads $GLOBALS['lsx_to_test_meta'][ $post_id ][ $key ].
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param bool   $single  Unused in stub.
	 * @return mixed
	 */
	function get_post_meta($post_id, $key = '', $single = false)
	{
		return $GLOBALS['lsx_to_test_meta'][ $post_id ][ $key ] ?? '';
	}
}

if (! function_exists('wpseo_replace_vars')) {
	/**
	 * Stub for Yoast's wpseo_replace_vars() – replaces %%sitename%% only.
	 *
	 * @param string $text Text with variables.
	 * @param mixed  $args Unused in stub.
	 * @return string
	 */
	function wpseo_replace_vars($text, $args)
	{
		return str_replace('%%sitename%%', 'The Safari Partners', $text);
	}
}

// Load the helpers class.
require_once dirname(dirname(dirname(__FILE__))) . '/includes/classes/schema/class-lsx-to-schema-helpers.php';

use PHPUnit\Framework\TestCase;
use lsx\schema\Helpers;

/**
 * Unit tests for lsx\schema\Helpers.
 */
class SchemaHelpersTest extends TestCase
{

	// -------------------------------------------------------------------------
	// normalise_price
	// -------------------------------------------------------------------------

	/**
	 * A plain numeric string is returned unchanged.
	 */
	public function test_normalise_price_plain_number()
	{
		$this->assertSame('12500', Helpers::normalise_price('12500'));
	}

	/**
	 * A price with a currency symbol and spaces is stripped to a numeric string.
	 */
	public function test_normalise_price_strips_currency_symbol()
	{
		$this->assertSame('3500', Helpers::normalise_price('R 3,500'));
		$this->assertSame('3500', Helpers::normalise_price('$ 3500'));
	}

	/**
	 * A float price is preserved.
	 */
	public function test_normalise_price_float()
	{
		$this->assertSame('1250.5', Helpers::normalise_price('1250.50'));
	}

	/**
	 * Zero is not a valid price – returns empty string.
	 */
	public function test_normalise_price_zero_returns_empty()
	{
		$this->assertSame('', Helpers::normalise_price('0'));
		$this->assertSame('', Helpers::normalise_price('0.00'));
	}

	/**
	 * Non-numeric input returns empty string.
	 */
	public function test_normalise_price_decimal_comma()
	{
		$this->assertSame('1250.5', Helpers::normalise_price('1.250,50'));
		$this->assertSame('3.5', Helpers::normalise_price('3,50'));
		$this->assertSame('1250', Helpers::normalise_price('1,250'));
		$this->assertSame('1250', Helpers::normalise_price('R 1,250.00'));
	}

	public function test_normalise_price_non_numeric_returns_empty()
	{
		$this->assertSame('', Helpers::normalise_price('POA'));
		$this->assertSame('', Helpers::normalise_price(''));
		$this->assertSame('', Helpers::normalise_price('contact us'));
	}

	// -------------------------------------------------------------------------
	// format_iso_duration
	// -------------------------------------------------------------------------

	/**
	 * A positive integer produces an ISO 8601 day duration.
	 */
	public function test_format_iso_duration_positive_int()
	{
		$this->assertSame('P7D', Helpers::format_iso_duration('7'));
		$this->assertSame('P14D', Helpers::format_iso_duration('14'));
		$this->assertSame('P1D', Helpers::format_iso_duration('1'));
	}

	/**
	 * Zero or negative values return empty string.
	 */
	public function test_format_iso_duration_zero_or_negative()
	{
		$this->assertSame('', Helpers::format_iso_duration('0'));
		$this->assertSame('', Helpers::format_iso_duration('-3'));
	}

	/**
	 * Non-numeric strings return empty string.
	 */
	public function test_format_iso_duration_non_numeric()
	{
		$this->assertSame('', Helpers::format_iso_duration(''));
		$this->assertSame('', Helpers::format_iso_duration('seven days'));
	}

	// -------------------------------------------------------------------------
	// format_iso_date
	// -------------------------------------------------------------------------

	/**
	 * A Unix timestamp is formatted as YYYY-MM-DD.
	 */
	public function test_format_iso_date_unix_timestamp()
	{
		// 2026-06-01 UTC
		$ts = gmmktime(0, 0, 0, 6, 1, 2026);
		$this->assertSame('2026-06-01', Helpers::format_iso_date((string) $ts));
	}

	/**
	 * An ISO date string round-trips correctly.
	 */
	public function test_format_iso_date_date_string()
	{
		$this->assertSame('2026-09-30', Helpers::format_iso_date('2026-09-30'));
	}

	/**
	 * Empty input returns empty string.
	 */
	public function test_format_iso_date_empty_returns_empty()
	{
		$this->assertSame('', Helpers::format_iso_date(''));
	}

	/**
	 * Invalid date strings return empty string.
	 */
	public function test_format_iso_date_invalid_returns_empty()
	{
		$this->assertSame('', Helpers::format_iso_date('not-a-date'));
	}

	// -------------------------------------------------------------------------
	// format_time
	// -------------------------------------------------------------------------

	/**
	 * A 24-hour time string is returned as HH:MM.
	 */
	public function test_format_time_24h()
	{
		$this->assertSame('14:00', Helpers::format_time('14:00'));
	}

	/**
	 * A 12-hour AM/PM time string is converted to 24-hour HH:MM.
	 */
	public function test_format_time_12h_ampm()
	{
		$this->assertSame('14:00', Helpers::format_time('2:00 PM'));
		$this->assertSame('09:00', Helpers::format_time('9:00 AM'));
	}

	/**
	 * Empty input returns empty string.
	 */
	public function test_format_time_empty_returns_empty()
	{
		$this->assertSame('', Helpers::format_time(''));
	}

	/**
	 * Unparseable input returns empty string.
	 */
	public function test_format_time_invalid_returns_empty()
	{
		$this->assertSame('', Helpers::format_time('not-a-time'));
	}

	// -------------------------------------------------------------------------
	// month_slugs_to_labels
	// -------------------------------------------------------------------------

	/**
	 * Valid month slugs are converted to capitalised labels.
	 */
	public function test_month_slugs_to_labels_basic()
	{
		$result = Helpers::month_slugs_to_labels(array('january', 'march', 'december'));
		$this->assertSame('January, March, December', $result);
	}

	/**
	 * A single slug returns a single label with no trailing comma.
	 */
	public function test_month_slugs_to_labels_single()
	{
		$this->assertSame('July', Helpers::month_slugs_to_labels(array('july')));
	}

	/**
	 * Unknown slugs are silently ignored.
	 */
	public function test_month_slugs_to_labels_unknown_ignored()
	{
		$result = Helpers::month_slugs_to_labels(array('january', 'unknown-month'));
		$this->assertSame('January', $result);
	}

	/**
	 * An empty array returns an empty string.
	 */
	public function test_month_slugs_to_labels_empty_array()
	{
		$this->assertSame('', Helpers::month_slugs_to_labels(array()));
	}

	// -------------------------------------------------------------------------
	// make_property_value
	// -------------------------------------------------------------------------

	/**
	 * make_property_value returns a valid PropertyValue array.
	 */
	public function test_make_property_value_structure()
	{
		$pv = Helpers::make_property_value('Single supplement', 'ZAR 1500');
		$this->assertIsArray($pv);
		$this->assertSame('PropertyValue', $pv['@type']);
		$this->assertSame('Single supplement', $pv['name']);
		$this->assertSame('ZAR 1500', $pv['value']);
	}

	// -------------------------------------------------------------------------
	// strip_to_text
	// -------------------------------------------------------------------------

	/**
	 * HTML tags are stripped and entities decoded.
	 */
	public function test_strip_to_text_html()
	{
		$this->assertSame('Hello World', Helpers::strip_to_text('<p>Hello <strong>World</strong></p>'));
	}

	/**
	 * HTML entities are decoded.
	 */
	public function test_strip_to_text_entities()
	{
		$this->assertSame("Safari & Wildlife Tour", Helpers::strip_to_text('Safari &amp; Wildlife Tour'));
	}

	/**
	 * Plain text passes through unchanged.
	 */
	public function test_strip_to_text_plain()
	{
		$this->assertSame('Plain text', Helpers::strip_to_text('Plain text'));
	}

	/**
	 * post_title() decodes the entities and removes the tags get_the_title() adds.
	 */
	public function test_post_title_is_plain_text()
	{
		$this->assertSame("Luxury Samburu & Mara Flying Safari \u{2013} Kenya\u{2019}s best", Helpers::post_title(1));
	}

	/**
	 * Line breaks, tabs, non-breaking spaces and paragraph gaps collapse to single spaces.
	 */
	public function test_strip_to_text_collapses_whitespace()
	{
		$this->assertSame('Travel Accommodation', Helpers::strip_to_text("Travel\r\n\r\n\tAccommodation&nbsp;"));
		$this->assertSame('One. Two.', Helpers::strip_to_text('<p>One.</p><p>Two.</p>'));
	}

	// -------------------------------------------------------------------------
	// html_to_list
	// -------------------------------------------------------------------------

	/**
	 * A WYSIWYG list becomes one item per list item.
	 */
	public function test_html_to_list_ul()
	{
		$html = "<ul>\n \t<li>Accommodation</li>\n \t<li>Speedboat Tickets</li>\n \t<li>Tuk Tuk Fare (in certain locations)</li>\n</ul>";
		$this->assertSame(
			array('Accommodation', 'Speedboat Tickets', 'Tuk Tuk Fare (in certain locations)'),
			Helpers::html_to_list($html)
		);
	}

	/**
	 * Nested lists are flattened and a trailing &nbsp; is dropped.
	 */
	public function test_html_to_list_nested_and_nbsp()
	{
		$html = "<ul>\n \t<li style=\"list-style-type: none\">\n<ul>\n \t<li>Taxi Fare</li>\n</ul>\n</li>\n</ul>\n&nbsp;";
		$this->assertSame(array('Taxi Fare'), Helpers::html_to_list($html));
	}

	/**
	 * Plain-text lines and paragraphs each become an item; empty input gives no items.
	 */
	public function test_html_to_list_lines_and_paragraphs()
	{
		$this->assertSame(array('Travel', 'Accommodation'), Helpers::html_to_list("Travel\r\n\r\nAccommodation"));
		$this->assertSame(array('Permits and Border Fees'), Helpers::html_to_list('<p>Permits and Border Fees</p>'));
		$this->assertSame(array(), Helpers::html_to_list(''));
	}

	/**
	 * A list value is output as an array, or as a string when it has one item.
	 */
	public function test_make_property_value_list()
	{
		$pv = Helpers::make_property_value('Included', array('Travel', 'Accommodation'));
		$this->assertSame(array('Travel', 'Accommodation'), $pv['value']);

		$pv = Helpers::make_property_value('Not included', array('Meals'));
		$this->assertSame('Meals', $pv['value']);
	}

	// -------------------------------------------------------------------------
	// postal_address_from_places
	// -------------------------------------------------------------------------

	/**
	 * Country > Area gives a locality and a country.
	 */
	public function test_postal_address_country_and_area()
	{
		$this->assertSame(
			array(
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Kigali',
				'addressCountry'  => 'Rwanda',
			),
			Helpers::postal_address_from_places(array('Rwanda', 'Kigali'))
		);
	}

	/**
	 * Country > Region > Area adds the region.
	 */
	public function test_postal_address_three_levels()
	{
		$address = Helpers::postal_address_from_places(array('South Africa', 'Western Cape', 'Stellenbosch'));
		$this->assertSame('Stellenbosch', $address['addressLocality']);
		$this->assertSame('Western Cape', $address['addressRegion']);
		$this->assertSame('South Africa', $address['addressCountry']);
	}

	/**
	 * A country on its own gives only the country.
	 */
	public function test_postal_address_country_only()
	{
		$this->assertSame(
			array('@type' => 'PostalAddress', 'addressCountry' => 'Zimbabwe'),
			Helpers::postal_address_from_places(array('Zimbabwe'))
		);
	}

	/**
	 * Titles are cleaned of HTML and entities; empty names are skipped.
	 */
	public function test_postal_address_cleans_names()
	{
		$address = Helpers::postal_address_from_places(array('Mozambique', '', 'Bazaruto &#8211; Islands'));
		$this->assertSame("Bazaruto \u{2013} Islands", $address['addressLocality']);
		$this->assertSame('Mozambique', $address['addressCountry']);
		$this->assertArrayNotHasKey('addressRegion', $address);
	}

	/**
	 * No places gives no address.
	 */
	public function test_postal_address_empty()
	{
		$this->assertSame(array(), Helpers::postal_address_from_places(array()));
	}

	// -------------------------------------------------------------------------
	// post_description / seo_description / content_to_text
	// -------------------------------------------------------------------------

	/**
	 * Build a minimal post object for the description helpers.
	 *
	 * @param string $excerpt Excerpt.
	 * @param string $content Content.
	 * @param int    $id      Post ID.
	 * @return object
	 */
	private function make_post($excerpt, $content, $id = 10)
	{
		return (object) array('ID' => $id, 'post_excerpt' => $excerpt, 'post_content' => $content);
	}

	/**
	 * A heading in the content is ended as a sentence instead of running into the paragraph.
	 */
	public function test_content_to_text_ends_headings()
	{
		$this->assertSame(
			'Where the Kalahari meets the water. The Okavango Delta is the reason most people come.',
			Helpers::content_to_text('<h2>Where the Kalahari meets the water</h2><p>The Okavango Delta is the reason most people come.</p>')
		);
	}

	/**
	 * A heading that already ends in punctuation gets no extra full stop; an empty heading disappears.
	 */
	public function test_content_to_text_keeps_heading_punctuation()
	{
		$this->assertSame(
			'Why go? Rhino & elephant.',
			Helpers::content_to_text('<h3 class="x">Why go?</h3><h2></h2><p>Rhino &amp; elephant.</p>')
		);
	}

	/**
	 * Without an SEO plugin, the excerpt is used before the content.
	 */
	public function test_post_description_prefers_excerpt()
	{
		$post = $this->make_post('Short &amp; sweet.', '<h2>Heading</h2><p>Body.</p>');
		$this->assertSame('Short & sweet.', Helpers::post_description($post));
	}

	/**
	 * Without an SEO plugin or excerpt, the content is used with headings ended as sentences.
	 */
	public function test_post_description_falls_back_to_content()
	{
		$post = $this->make_post('', '<h2>Heading</h2><p>Body.</p>');
		$this->assertSame('Heading. Body.', Helpers::post_description($post));
	}

	/**
	 * Not a post: empty description.
	 */
	public function test_post_description_not_object()
	{
		$this->assertSame('', Helpers::post_description(null));
	}

	/**
	 * With Yoast active, its saved description wins over the excerpt, with variables replaced.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_post_description_uses_yoast_description()
	{
		define('WPSEO_VERSION', '29.0');
		$GLOBALS['lsx_to_test_meta'][10]['_yoast_wpseo_metadesc'] = 'Plan an Okavango Delta safari with %%sitename%%.';
		$post = $this->make_post('The excerpt.', '<p>Body.</p>');
		$this->assertSame('Plan an Okavango Delta safari with The Safari Partners.', Helpers::post_description($post));
	}

	/**
	 * With Yoast active but no Yoast description, the excerpt is used.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_post_description_yoast_empty_uses_excerpt()
	{
		define('WPSEO_VERSION', '29.0');
		$post = $this->make_post('The excerpt.', '<p>Body.</p>', 11);
		$this->assertSame('The excerpt.', Helpers::post_description($post));
	}

	/**
	 * With SEO Engine active (and no Yoast), its saved description is used.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_post_description_uses_seo_engine_description()
	{
		define('MWSEO_VERSION', '1.0.7');
		$GLOBALS['lsx_to_test_meta'][12]['_kiss_seo_excerpt'] = 'Kenya &amp; Tanzania, compared.';
		$post = $this->make_post('The excerpt.', '<p>Body.</p>', 12);
		$this->assertSame('Kenya & Tanzania, compared.', Helpers::post_description($post));
	}
}
