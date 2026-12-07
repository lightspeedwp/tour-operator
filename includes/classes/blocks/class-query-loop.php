<?php
namespace lsx\blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The creation of the block variants and the code to control the display.
 *
 * @package lsx
 * @author  LightSpeed
 */
class Query_Loop {

	/**
	 * How long a featured-query result set is trusted before it's re-queried,
	 * even without an explicit invalidation (belt-and-suspenders against a
	 * missed hook, e.g. a meta value changed by direct SQL or an import tool).
	 *
	 * Backed by set_transient()/get_transient() rather than wp_cache_*()
	 * directly: a transient uses the persistent object cache when one is
	 * configured, and transparently falls back to a non-autoloaded row in
	 * wp_options when it isn't -- so this cache is real on every site, not
	 * only the ones with Redis/Memcached/etc. already set up. A plain
	 * wp_cache_set() call on a site with no persistent backend is silently a
	 * no-op past the current request, which would leave this exact
	 * optimisation doing nothing on precisely the sites most likely to need
	 * it.
	 *
	 * @var int
	 * @since 2.3.0
	 */
	const FEATURED_CACHE_TTL = HOUR_IN_SECONDS;

	protected $disabled = [];

	/**
	 * Holds the array of featured queries.
	 *
	 * @var array
	 */
	protected $featured = [];

	/**
	 * True if the current query outputting needs to be onsale.
	 *
	 * @var boolean
	 */
	protected $onsale = false;

	/**
	 * True if the current query outputting needs only the parent outputs.
	 *
	 * @var boolean
	 */
	protected $parents_only = false;

	/**
	 * True if the current query outputting needs a custom order.
	 *
	 * @var boolean
	 */
	protected $custom_order = false;

	/**
	 * Stores processed query args keyed by the core/query block queryId so we don't
	 * recalculate alterations multiple times for the same block on a single request.
	 *
	 * @var array
	 */
	protected $saved_queries = [];

	/**
	 * Initialize the plugin by setting localization, filters, and administration functions.
	 *
	 * @since 1.0.0
	 *
	 * @access private
	 */
	public function __construct() {
		add_filter( 'render_block_data', array( $this, 'save_checkbox_queries' ), 300, 1 );
		// Log pagination block parameters for debugging pagination issues.
		add_filter( 'render_block', array( $this, 'maybe_hide_varitaion' ), 10, 3 );
		add_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ), 10, 2 );
		// Runs after Post_Visibility (priority 10) so the featured snapshot taken in
		// find_featured_items() is built from the fully filtered query args.
		add_filter( 'query_loop_block_query_vars', array( $this, 'query_args_filter' ), 20, 2 );
		add_filter( 'lsx_to_query_orderby_post__in', array( $this, 'enable_post_in_ordering' ), 10, 3 );

		// Bust the featured-query cache as soon as the thing it depends on changes,
		// rather than waiting out FEATURED_CACHE_TTL. Post_Visibility's own
		// "Hide from Listings" toggle also affects the query (ANDed in via
		// query_args_filter()), but that class has no postmeta hooks of its
		// own, so maybe_flush_featured_cache_on_meta_change() checks for both
		// meta keys on these same hooks.
		//
		// Use the canonical added_/updated_/deleted_post_meta hooks, all of which pass
		// four arguments. The legacy *_postmeta spellings are not interchangeable:
		// deleted_postmeta passes only the meta IDs, so a four-argument callback on it
		// raises ArgumentCountError and fatals any wp_delete_post() on a post with
		// meta, and added_postmeta does not exist at all, so meta being added for the
		// first time never busted the cache.
		add_action( 'added_post_meta', array( $this, 'maybe_flush_featured_cache_on_meta_change' ), 10, 4 );
		add_action( 'updated_post_meta', array( $this, 'maybe_flush_featured_cache_on_meta_change' ), 10, 4 );
		add_action( 'deleted_post_meta', array( $this, 'maybe_flush_featured_cache_on_meta_change' ), 10, 4 );
		add_action( 'save_post', array( $this, 'flush_featured_cache_for_post' ), 10, 1 );
	}

	/**
	 * A function to detect variation, and alter the query args.
	 *
	 * Following the https://developer.wordpress.org/news/2022/12/building-a-book-review-grid-with-a-query-loop-block-variation/
	 *
	 * @param string|null   $pre_render   The pre-rendered content. Default null.
	 * @param array         $parsed_block The block being rendered.
	 * @param WP_Block|null $parent_block If this is a nested block, a reference to the parent block.
	 */
	public function maybe_hide_varitaion( $block_content, $parsed_block, $block_obj ) {
		// Determine if this is the custom block variation.
		if ( ! isset( $parsed_block['blockName'] ) || ! isset( $parsed_block['attrs'] ) ) {
			return $block_content;
		}
		$allowed_blocks = array(
			'core/group',
			'core/paragraph',
		);

		if ( ! in_array( $parsed_block['blockName'], $allowed_blocks, true ) ) {
			return $block_content;
		}
		if ( ! isset( $parsed_block['attrs']['className'] ) || '' === $parsed_block['attrs']['className'] || false === $parsed_block['attrs']['className'] ) {
			return $block_content;
		}

		// Term wrappers (lsx-term-{key}-wrapper) read term meta, so Term_Meta decides whether they show.
		if ( false !== strpos( $parsed_block['attrs']['className'], 'lsx-term-' ) ) {
			return $block_content;
		}

		$pattern = '/(lsx|facts)-(.*?)-wrapper/';
		preg_match( $pattern, $parsed_block['attrs']['className'], $matches );

		if ( empty( $matches ) ) {
			return $block_content;
		}

		/**
		 * Wrappers that house multiple meta fields: hide the block only when ALL fields are empty.
		 * Add-on plugins register their own groups via this filter.
		 *
		 * @param array $wrappers Map of CSS wrapper key (without lsx- prefix / -wrapper suffix)
		 *                        to an array of post-meta keys that belong to that wrapper.
		 */
		$multi_field_wrappers = apply_filters(
			'lsx_to_multi_field_wrappers',
			array(
				'travel-information' => array(
					'additional_info',
					'banking',
					'climate',
					'cuisine',
					'electricity',
					'dress',
					'health',
					'safety',
					'transport',
					'visa',
				),
			)
		);

		$wrapper_key = isset( $matches[2] ) ? $matches[2] : '';

		if ( isset( $multi_field_wrappers[ $wrapper_key ] ) ) {
			$has_value = false;
			foreach ( $multi_field_wrappers[ $wrapper_key ] as $meta_key ) {
				$value = get_post_meta( get_the_ID(), $meta_key, true );
				if ( ! empty( $value ) && '' !== $value ) {
					$has_value = true;
					break;
				}
			}
			return $has_value ? $block_content : '';
		}

		if ( ! empty( $matches ) && isset( $matches[0] ) ) {
			// Save the first match to a variable
			$key = str_replace( [ 'facts-', 'lsx-', '-wrapper' ], '', $matches[0] );
		} else {
			return $block_content;
		}

		/*
		 * 1 - Check if it is an itinerary or a units query
		 * 2 - See if it is a post query
		 * 3 - See if it is a taxonomy query
		 * 4 - Lastly default to the custom fields
		 */

		if ( 0 < stripos( $key, '-query' ) ) {

			$query_key      = str_replace( [ '-query' ], '', $key );
			$current_parent = get_post_parent( get_the_ID() );

			switch ( $query_key ) {
				case 'regions':

					if ( false === lsx_to_item_has_children( get_the_ID(), 'destination' ) ) {
						return '';
					}

					break;

				case 'related-regions':
					// If the current item is a country, then there wont be any other child regions.
					if ( null === $current_parent ) {
						return '';
					}

					if ( false === lsx_to_item_has_children( $current_parent, 'destination' ) ) {
						return '';
					}

					break;

				case 'country':
					// If the current item is not a country
					if ( null === $current_parent ) {
						return '';
					}

					break;

				default:
					if ( isset( $this->disabled[ $query_key ] ) ) {
						return '';
					}

					/*
					 * Only the "{$to}-related-{$from}" keys encode a post type in their
					 * first segment. Keys such as "featured-tours" do not, so running the
					 * post type check against them would always fail and wrongly discard
					 * the block.
					 */
					if ( false !== strpos( $query_key, '-related-' ) ) {
						// Get the _to_ and _from_ directions.
						$directions = explode( '-related-', $query_key );

						// Check if the post type exists, maybe the plugin is disabled.
						if ( ! post_type_exists( $directions[0] ) ) {
							return '';
						}
					}

					break;
			}
		} elseif ( taxonomy_exists( $key ) ) {
			// Check to see if this is a taxonomy or a custom field.
			$tax_args = array(
				'fields' => 'ids',
			);
			if ( empty( wp_get_post_terms( get_the_ID(), $key, $tax_args ) ) ) {
				$block_content = '';
			}
		} elseif ( 'location' === $key || 'wetu_map' === $key || 'google_map' === $key || 'wetu-map' === $key || 'google-map' === $key ) {
			if ( ! lsx_to_has_map() ) {
				$block_content = '';
			}
		} elseif ( 'gallery' === $key ) {
			$value = get_post_meta( get_the_ID(), $key, true );
			if ( ! is_array( $value ) ) {
				$block_content = '';
			}
		} elseif ( 'itinerary' === $key ) {
            // Itinerary data is stored in a repeater group, use the dedicated function.
            if ( ! lsx_to_has_itinerary() ) {
                $block_content = '';
            }
        } elseif ( 'units' === $key ) {
            // Units data is stored in a repeater group, use the dedicated function.
            if ( ! lsx_to_accommodation_has_rooms() ) {
                $block_content = '';
            }
		}
			else {
			$key        = str_replace( '-', '_', $key );
			$key_array  = [ $key ];
			$has_values = false;

			// If this is a wrapper that houses many fields, then we need to review them all.
			if ( 'include_exclude' === $key ) {
				$key_array = [ 'included', 'not_included' ];
			}

			foreach ( $key_array as $meta_key ) {
				// Get the raw unfiltered value.
				$value = get_post_meta( get_the_ID(), $meta_key, true );

				// we need to see if the posts exist before we can use them
				if ( 'best_time_to_visit' !== $meta_key && stripos( $meta_key, '_to_' ) && 0 === $this->post_ids_exist( $value ) ) {
					continue;
				}

				if ( ! empty( $value ) && '' !== $value && 'none' !== $value ) {
					$has_values = true;
				}

				$has_values = apply_filters( 'lsx_to_maybe_hide_variation_override', $has_values, $meta_key, $value, get_the_ID() );
			}

			if ( false === $has_values ) {
				$block_content = '';
			}
		}

		return $block_content;
	}

	/**
	 * This function will grab our Featured query so we dont have to redo that.
	 *
	 * @param null     $posts
	 * @param WP_Query $query
	 * @return null|array
	 */
	public function posts_pre_query( $posts, $query ) {
		if ( isset( $query->query['lsx_to_featured'] ) && isset( $this->featured[ $query->query['lsx_to_featured'] ] ) ) {
			$posts = $this->featured[ $query->query['lsx_to_featured'] ];
		}
		return $posts;
	}

	/**
	 * This function looks at the query blocks CSS classes to determine if it is onsale.
	 *
	 * @param array $parsed_block
	 * @return array
	 */
	public function save_checkbox_queries( $parsed_block ) {

		if ( ! isset( $parsed_block['blockName'] ) || ! isset( $parsed_block['attrs'] ) ) {
			return $parsed_block;
		}
		$allowed_blocks = array(
			'core/query',
		);

		if ( ! in_array( $parsed_block['blockName'], $allowed_blocks, true ) ) {
			return $parsed_block;
		}

		if ( ! isset( $parsed_block['innerHTML'] ) || '' === $parsed_block['innerHTML'] || false === $parsed_block['innerHTML'] ) {
			return $parsed_block;
		}

		$this->onsale = false;
		if ( false !== stripos( $parsed_block['innerHTML'], 'on-sale' ) ) {
			$this->onsale = true;
		}

		$this->parents_only = false;
		if ( false !== stripos( $parsed_block['innerHTML'], 'parents-only' ) ) {
			$this->parents_only = true;
		}

		$this->custom_order = false;
		if ( false !== stripos( $parsed_block['innerHTML'], 'custom-order' ) ) {
			$this->custom_order = true;
		}

		return $parsed_block;
	}

	/**
	 * Filters the Query Block and alters the query for our variations.
	 *
	 * @param array  $query
	 * @param object $block
	 * @return array
	 */
	public function query_args_filter( $query, $block ) {

		// Grab the unique queryId assigned to each core/query block instance.
		$query_id = isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : null;
		$block    = $block->parsed_block;

		// If we've already processed this query block during this request, just return the cached args.
		if ( null !== $query_id && isset( $this->saved_queries[ $query_id ] ) ) {
			return $this->saved_queries[ $query_id ];
		}

		// These are for all query blocks.
		if ( true === $this->onsale ) {
			if ( isset( $query['meta_query']['relation'] ) ) {
				$query['meta_query']['relation'] = 'AND';
			}
			$query['meta_query'][] = array(
				'key'     => 'sale_price',
				'compare' => 'EXISTS',
			);

			// reset this to false for the next query.
			$this->onsale = false;
		}

		if ( true === $this->parents_only ) {
			$query['post_parent'] = 0;
		}

		// Determine if this is the custom block variation.
		if ( ! isset( $block['attrs']['className'] ) ) {
			return $query;
		}

		// Add our specific query args to the query for our variations.
		$pattern = '/(lsx|facts)-(.*?)-query/';
		preg_match( $pattern, $block['attrs']['className'], $matches );

		if ( ! empty( $matches ) && isset( $matches[0] ) ) {
			// Save the first match to a variable
			$key = str_replace( [ 'facts-', 'lsx-', '-query' ], '', $matches[0] );
		} else {
			return $query;
		}

		switch ( $key ) {
			case 'onsale':
				// Handled above for all queries.
				break;
			case 'regions':
				// We only restric this on the destination post type, in case the block is used on a landing page.
				if ( 'destination' === get_post_type() ) {
					$query['post_parent__in'] = [ get_the_ID() ];
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
					$query['post__not_in'] = [ get_the_ID() ];
				}
				break;

			case 'related-regions':
				// We only restric this on the destination post type, in case the block is used on a landing page.
				$parent = wp_get_post_parent_id();
				if ( 'destination' === get_post_type() ) {
					$query['post_parent'] = $parent;
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
					$query['post__not_in'] = [ get_the_ID() ];
				}
				break;

			case 'featured-accommodation':
			case 'featured-tours':
			case 'featured-destinations':
			case 'featured-review':
			case 'featured-special':
			case 'featured-team':
				$query = $this->featured_query( $query, $key );
				break;

			// Accommodation relating to the tour via the destinations.
			case 'accommodation-related-tour':
			case 'tour-related-tour':
				// Tour Query Loops
			case 'tour-related-accommodation':
			case 'accommodation-related-accommodation':
			case 'review-related-review':
			case 'special-related-special':
			case 'team-related-team':
				$to         = '';
				$from       = '';
				$directions = explode( '-related-', $key );
				$to         = $directions[0];
				$from       = $directions[1];
				$items      = [];

				// Get the current item IDS to exclude
				if ( $to === $from ) {
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
					$query['post__not_in'] = [ get_the_ID() ];
				}

				// Find the items stored in the relevant connection custom field.
				$items = $this->related_connection_query( $items, $to, $from );

				// Find the items stored in the relevant destinations connection custom field.
				$items = $this->related_destination_query( $items, $to, $from );

				if ( ! empty( $items ) ) {
					$items             = array_unique( $items );
					$query['post__in'] = $items;
				}

				$query = $this->related_taxonomy_query( $query, $key );

				if ( ( ! isset( $query['post__in'] ) && ! isset( $query['tax_query'] ) ) || ( empty( $query['post__in'] ) && empty( $query['tax_query'] ) ) ) {
					$this->disabled[ $key ] = true;
				}

				break;

			// Destination Query Loops
			// 'tour-related-destination':
			// 'accommodation-related-destination':

			// CPTs Reviews Query Loops
			// 'review-related-tour':
			// 'review-related-accommodation':
			// 'review-related-destination':

			// CPTs Specials Query Loops
			// 'special-related-destination':
			// 'special-related-accommodation':
			// 'special-related-tour':

			// CPTs Team Query Loops
			// 'team-related-destination':
			// 'team-related-accommodation':
			// 'team-related-tour':
			default:
				$to         = '';
				$from       = '';
				$directions = explode( '-related-', $key );
				$to         = $directions[0];
				$from       = $directions[1];
				$items      = [];

				// Find the items stored in the relevant connection custom field.
				$items = $this->related_connection_query( $items, $to, $from );

				if ( ! empty( $items ) ) {
					$items             = array_unique( $items );
					$query['post__in'] = $items;
				} else {
					$this->disabled[ $key ] = true;
					$query['post__in']      = [ get_the_ID() ];
				}

				break;
		}

		// Allow 3rd Parties to alter the query order
		if ( isset( $query['post__in'] ) && apply_filters( 'lsx_to_query_orderby_post__in', false, $query, $block ) ) {
			$query['orderby'] = 'post__in';
			$query['order'] = 'ASC';
		}

		// Allow 3rd Parties to alter the query args
		$query = apply_filters( 'lsx_to_query_loop_query_args_' . $key, $query, $block );

		// Store the processed query for this queryId (if available) and also keep legacy property.
		if ( null !== $query_id ) {
			$this->saved_queries[ $query_id ] = $query;
		}

		return $query;
	}

	/**
	 * Determines if a post exists based on the ID.
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 *
	 * @param string $title   Post title.
	 * @param string $content Optional. Post content.
	 * @param string $date    Optional. Post date.
	 * @param string $type    Optional. Post type.
	 * @param string $status  Optional. Post status.
	 * @return int Post ID if post exists, 0 otherwise.
	 */
	protected function post_ids_exist( $ids ) {
		global $wpdb;

		if ( is_array( $ids ) ) {
			$ids = implode( ',', $ids );
		}

		$ids = ltrim( $ids, ', ' );

		$ids = wp_unslash( sanitize_post_field( 'id', $ids, 0, 'db' ) );
		// phpcs:disable WordPress.DB -- Start ignoring
		$query  = "SELECT COUNT(ID)
				  FROM $wpdb->posts
				  WHERE 1=1
				  AND ID IN (%s)
				  AND post_status IN ('draft', 'publish')";
		$result = (int) $wpdb->get_var( $wpdb->prepare( $query, $ids ) );
		// phpcs:enable -- Stop ignoring
		return $result;
	}

	/**
	 * Takes an array of IDS and checks if the items exist.
	 *
	 * @param array $ids
	 * @return array
	 */
	protected function filter_existing_ids( $ids ) {
		$ids     = array_unique( $ids );
		$new_ids = [];
		foreach ( $ids as $key => $id ) {
			if ( empty( $id ) ) {
				continue;
			}
			if ( 0 === $this->post_ids_exist( $id ) ) {
				continue;
			}
			$new_ids[] = $id;
		}
		return $new_ids;
	}

	/**
	 * Adds in the Featured Query Parameters
	 *
	 * @param array  $query
	 * @param string $key
	 * @return array
	 */
	public function featured_query( $query, $key ) {
		/*
		 * Append to any existing meta_query rather than replacing it, and join with
		 * AND. Other callers on query_loop_block_query_vars (Post_Visibility, for one)
		 * add their own clauses, and an OR relation here would widen the query to
		 * "featured OR <their clause>" instead of narrowing it.
		 */
		if ( ! isset( $query['meta_query'] ) || ! is_array( $query['meta_query'] ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			$query['meta_query'] = array();
		}

		// Combine featured with any existing meta_query without changing its internal relation.
		$existing_meta_query = $query['meta_query'];

		$query['meta_query'] = array(
			'relation' => 'AND',
		);

		if ( ! empty( $existing_meta_query ) ) {
			$query['meta_query'][] = $existing_meta_query;
		}

		$query['meta_query'][] = array(
			'key'     => 'featured',
			'value'   => true,
			'compare' => '=',
		);

		$featured_items = $this->find_featured_items( $query );
		if ( ! empty( $featured_items ) ) {
			$query['lsx_to_featured'] = $key;
			$this->featured[ $key ]   = $featured_items;
		} else {
			$this->disabled[ $key ] = true;
		}
		return $query;
	}

	/**
	 * Find the featured items for the current query.
	 *
	 * This meta_query (featured, ANDed with whatever Post_Visibility already
	 * attached) joins wp_postmeta once per clause with no LIMIT on the read side
	 * of the join, and query_args_filter() calls this on every render of every
	 * Query Loop block variation on the page -- with no cache, that is a full
	 * multi-join postmeta scan per block, per page load, unconditionally. Wrapped
	 * in a transient: a cache hit costs one lookup instead of the query above,
	 * and it stays a real cache hit even on a site with no persistent object
	 * cache configured, since a transient falls back to a non-autoloaded
	 * wp_options row rather than silently doing nothing past the current
	 * request the way a bare wp_cache_set() call would. self::FEATURED_CACHE_TTL
	 * plus the invalidation hooks in the constructor mean a change to the
	 * underlying data is never stale for longer than one hour, and typically
	 * not at all (invalidated immediately on the relevant meta/post-save
	 * action).
	 *
	 * @param array $query WP_Query arguments, already filtered by featured_query().
	 * @return array Post objects (or IDs, matching $query['fields']) for the featured set.
	 * @since 2.3.0
	 */
	public function find_featured_items( $query ): array {
		if ( ! is_array( $query ) ) {
			return [];
		}

		$cache_key = 'lsx_to_ft_' . md5( self::get_featured_cache_generation() . '_' . maybe_serialize( $query ) );
		$items     = get_transient( $cache_key );

		if ( false !== $items ) {
			return $items;
		}

		$items      = [];
		$item_query = new \WP_Query( $query );
		if ( $item_query->have_posts() ) {
			$items = $item_query->posts;
		}

		set_transient( $cache_key, $items, self::FEATURED_CACHE_TTL );

		return $items;
	}

	/**
	 * Flush the featured-query cache when a meta key the featured query depends
	 * on changes: the 'featured' flag itself, or Post_Visibility's "Hide from
	 * Listings" key -- that class ANDs its own clause into the same query in
	 * query_args_filter(), but has no postmeta hooks of its own, so this class
	 * has to cover both.
	 *
	 * Cache keys are a hash of the full query args, so there's no way to target
	 * just the affected transient -- this orphans every currently-cached
	 * featured query at once (via the generation bump below), which on a
	 * normal edit frequency (a handful of featured toggles, not thousands) is
	 * cheap next to what it protects against: a stale featured list for up to
	 * an hour.
	 *
	 * @param int    $meta_id    ID of the metadata entry (unused, part of the hook signature).
	 * @param int    $object_id  Post ID the meta belongs to (unused, part of the hook signature).
	 * @param string $meta_key   Meta key that changed.
	 * @param mixed  $meta_value New meta value (unused, part of the hook signature).
	 * @return void
	 * @since 2.3.0
	 */
	public function maybe_flush_featured_cache_on_meta_change( $meta_id, $object_id, $meta_key, $meta_value ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $meta_value is unused, but the hook signature requires it to receive $meta_key at all.
		if ( 'featured' !== $meta_key && \lsx\frontend\Post_Visibility::META_KEY !== $meta_key ) {
			return;
		}
		self::bump_featured_cache_generation();
	}

	/**
	 * Flush the featured-query cache on save of any post that could be a featured
	 * candidate. Covers publish/unpublish/trash transitions -- 'featured' => true
	 * on a post that just left publish status must not keep it showing.
	 *
	 * @param int $post_id Post ID being saved.
	 * @return void
	 * @since 2.3.0
	 */
	public function flush_featured_cache_for_post( $post_id ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::bump_featured_cache_generation();
	}

	/**
	 * Option name the featured-query cache generation is persisted under.
	 *
	 * Deliberately a DB option, not an object-cache entry: this value has to
	 * outlive both an object-cache eviction/restart AND its own TTL, because it
	 * is what makes self::FEATURED_CACHE_TTL on the *entries* safe. If the
	 * generation itself lived in the same volatile cache as the entries it
	 * guards, a cold cache (evicted, restarted, or simply expired) would read
	 * back as generation 1 and resurrect any not-yet-expired entry that was
	 * ALSO written under generation 1 before the last bump -- silently serving
	 * a stale featured list instead of the fresh one the bump was for.
	 * Autoload is explicitly off: this is read once per uncached featured
	 * query, not on every page load, so it has no business in the autoloaded
	 * options blob.
	 *
	 * @var string
	 * @since 2.3.0
	 */
	const FEATURED_CACHE_GENERATION_OPTION = 'lsx_to_featured_query_generation';

	/**
	 * Current featured-query cache generation. Folded into every cache key so
	 * bumping it invalidates every previously-cached featured query in one
	 * write, without deleting or even enumerating the individual transients --
	 * there's no delete_transients_like() in WordPress, so this is what makes
	 * a single bump equivalent to invalidating all of them at once. Orphaned
	 * transients age out on their own via self::FEATURED_CACHE_TTL.
	 *
	 * @return int
	 * @since 2.3.0
	 */
	protected static function get_featured_cache_generation(): int {
		return (int) get_option( self::FEATURED_CACHE_GENERATION_OPTION, 1 );
	}

	/**
	 * Advance the featured-query cache generation, orphaning every cache entry
	 * written under the previous generation. Orphaned entries age out on their
	 * own via self::FEATURED_CACHE_TTL; nothing has to reap them.
	 *
	 * @return void
	 * @since 2.3.0
	 */
	protected static function bump_featured_cache_generation(): void {
		update_option( self::FEATURED_CACHE_GENERATION_OPTION, self::get_featured_cache_generation() + 1, false );
	}

	/**
	 * Find the item in the relevant connection custom field.
	 *
	 * @param array  $items
	 * @param string $to
	 * @param string $from
	 * @return array
	 */
	public function related_connection_query( $items, $to, $from ) {

		if ( true !== apply_filters( 'lsx_to_' . $to . '-related-' . $from . '_include_connections', true ) ) {
			return $items;
		}

		/**
		 * lsx_to_related_connection_found_items filter.
		 * @var $key
		 * @var $current_item_ID
		 */
		$key         = apply_filters( 'lsx_to_related_connection_query_key', $to . '_to_' . $from, get_the_ID() );
		$found_items = get_post_meta( get_the_ID(), $key, true );

		if ( false !== $found_items && ! empty( $found_items ) ) {
			if ( ! is_array( $found_items ) ) {
				$found_items = [ $found_items ];
			}

			$found_items = $this->filter_existing_ids( $found_items );

			if ( ! empty( $found_items ) ) {
				$items = array_merge( $items, $found_items );
			}
		}
		return $items;
	}

	/**
	 * Includes the items connected to the destinations.
	 *
	 * @param array  $items
	 * @param string $to
	 * @param string $from
	 * @return array
	 */
	public function related_destination_query( $items, $to, $from ) {

		// Get the current destinations attached if the filters returns true.
		if ( true !== apply_filters( 'lsx_to_' . $to . '-related-' . $from . '_include_destinations', true ) ) {
			return $items;
		}

		$destinations = get_post_meta( get_the_ID(), 'destination_to_' . $from, true );
		if ( ! empty( $destinations ) ) {

			foreach ( $destinations as $destination ) {
				if ( '' === $destination ) {
					continue;
				}

				$found_items = get_post_meta( $destination, $to . '_to_destination', true );

				if ( ! empty( $found_items ) ) {
					if ( ! is_array( $found_items ) ) {
						$found_items = [ $found_items ];
					}
					$found_items = $this->filter_existing_ids( $found_items );
					$items       = array_merge( $items, $found_items );
				}
			}
		}

		return $items;
	}

	/**
	 * Adds in the Featured Query Parameters
	 *
	 * @param array  $query
	 * @param string $key
	 * @return array
	 */
	public function related_taxonomy_query( $query, $key ) {

		// Disabled by default.
		if ( true !== apply_filters( 'lsx_to_' . $key . '_include_taxonomy', false ) ) {
			return $query;
		}

		$taxonomy  = 'travel-style';
		$post_type = get_post_type( get_the_ID() );
		if ( 'accommodation' === $post_type ) {
			$taxonomy = 'accommodation-type';
		}

		$group = array();
		$terms = get_the_terms( get_the_ID(), $taxonomy );

		if ( is_array( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $term ) {
				$group[] = $term->term_id;
			}
		}
		$query['tax_query']    = array(
			array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => $group,
			),
		);
		$query['post__not_in'] = array( get_the_ID() );

		return $query;
	}

	/**
	 * Determines which query variations should preserve the order from post__in array.
	 *
	 * This enables ordering tours on destination pages by the order set in the
	 * tour_to_destination multiselect field in the backend, or when the Custom Order
	 * checkbox is enabled in the query block settings.
	 *
	 * @param bool  $enable Whether to enable post__in ordering (default false).
	 * @param array $query  The query arguments.
	 * @param array $block  The block data.
	 * @return bool Whether to enable post__in ordering.
	 */
	public function enable_post_in_ordering( $enable, $query, $block ) {

		return $this->custom_order;

		// Extract the query variation key from the block className
		/*if ( isset( $block['attrs']['className'] ) ) {
			$pattern = '/(lsx|facts)-(.*?)-query/';
			preg_match( $pattern, $block['attrs']['className'], $matches );

			if ( ! empty( $matches ) ) {
				$key = str_replace( [ 'facts-', 'lsx-', '-query' ], '', $matches[0] );

				// Enable post__in ordering for specific query variations
				$ordered_variations = array(
					'tour-related-destination',        // Tours on destination pages
					'accommodation-related-destination', // Accommodations on destination pages
					// Add other variations here as needed
				);

				if ( in_array( $key, $ordered_variations, true ) ) {
					return true;
				}
			}
		}*/

		return $enable;
	}
}
