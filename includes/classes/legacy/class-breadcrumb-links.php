<?php
/**
 * Breadcrumb link helpers
 *
 * Small helpers for the Yoast SEO breadcrumb trail that Tour Operator builds
 * for destinations, accommodation and tours. Yoast prints the same trail as
 * the BreadcrumbList schema, and Google rejects a BreadcrumbList when any step
 * before the last one has no link.
 *
 * @package    Tour_Operator
 * @subpackage Frontend
 * @since      2.2.0
 */

namespace lsx\legacy;

/**
 * Builds breadcrumb steps that always link somewhere a visitor can open.
 */
class Breadcrumb_Links {

	/**
	 * A breadcrumb step for a term, or null when the term has no public page.
	 *
	 * A term of a taxonomy that is not publicly viewable (the continent
	 * taxonomy, for example) still gets a link from get_term_link(), but it is a
	 * query-string URL that does not open an archive.
	 *
	 * @param mixed $term The term object.
	 * @return array|null Array with `text` and `url`, or null.
	 */
	public static function term_crumb( $term ) {
		if ( ! is_object( $term ) || empty( $term->taxonomy ) || ! isset( $term->name ) ) {
			return null;
		}

		if ( ! is_taxonomy_viewable( $term->taxonomy ) ) {
			return null;
		}

		$url = get_term_link( $term );
		if ( is_wp_error( $url ) || ! is_string( $url ) || '' === $url ) {
			return null;
		}

		return array(
			'text' => $term->name,
			'url'  => $url,
		);
	}

	/**
	 * Remove the steps that have no link, except the last step (the current page).
	 *
	 * This happens when a post type has no archive, so get_post_type_archive_link()
	 * returns false: the "Destinations" step of a destination, for example.
	 * Steps without a `url` key (Yoast's own post, term and archive steps) are kept.
	 *
	 * @param array $crumbs The breadcrumb steps.
	 * @return array
	 */
	public static function remove_unlinked( $crumbs ) {
		if ( ! is_array( $crumbs ) || count( $crumbs ) < 2 ) {
			return $crumbs;
		}

		$last = array_pop( $crumbs );

		$crumbs = array_filter(
			$crumbs,
			static function ( $crumb ) {
				if ( ! is_array( $crumb ) || ! array_key_exists( 'url', $crumb ) ) {
					return true;
				}

				return is_string( $crumb['url'] ) && '' !== $crumb['url'];
			}
		);

		$crumbs[] = $last;

		return array_values( $crumbs );
	}
}
