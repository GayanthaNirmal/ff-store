<?php
/**
 * Shop filters (level, likes, evo guns, server, login type, bundles, price),
 * extra sort options, and search that also matches evo gun / bundle names.
 *
 * Filters change WooCommerce's own main product query, so pagination, the
 * result count, sorting and SEO plugins keep working. Price uses WooCommerce's
 * native min_price / max_price parameters.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Number filters: query key => [meta key, compare, label].
 *
 * @return array<string, array{0:string,1:string,2:string}>
 */
function ffstore_filter_numbers(): array {
	return array(
		'level_min' => array( '_ffs_level', '>=', __( 'Level from', 'ffstore' ) ),
		'level_max' => array( '_ffs_level', '<=', __( 'Level to', 'ffstore' ) ),
		'likes_min' => array( '_ffs_likes', '>=', __( 'Likes from', 'ffstore' ) ),
		'evo_min'   => array( '_ffs_evo_count', '>=', __( 'Evo guns from', 'ffstore' ) ),
	);
}

/**
 * Current filter values from the URL (sanitised).
 *
 * @return array{numbers:array<string,int>,terms:array<string,string[]>,price:array<string,string>}
 */
function ffstore_filter_state(): array {
	static $state = null;
	if ( null !== $state ) {
		return $state;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only shop filters.
	$state = array(
		'numbers' => array(),
		'terms'   => array(),
		'price'   => array(),
	);
	foreach ( array_keys( ffstore_filter_numbers() ) as $key ) {
		if ( isset( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) {
			$state['numbers'][ $key ] = absint( wp_unslash( $_GET[ $key ] ) );
		}
	}
	foreach ( array_keys( ffstore_ff_attributes() ) as $slug ) {
		$key = 'ffs_' . $slug;
		if ( ! empty( $_GET[ $key ] ) ) {
			$raw = is_array( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : explode( ',', (string) wp_unslash( $_GET[ $key ] ) );
			$val = array_values( array_unique( array_filter( array_map( 'sanitize_title', array_map( 'strval', $raw ) ) ) ) );
			if ( $val ) {
				$state['terms'][ $slug ] = array_slice( $val, 0, 20 );
			}
		}
	}
	foreach ( array( 'min_price', 'max_price' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) {
			$state['price'][ $key ] = wc_format_decimal( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) );
		}
	}
	// phpcs:enable
	return $state;
}

/**
 * How many filters are on.
 */
function ffstore_filter_active_count(): int {
	$s = ffstore_filter_state();
	return count( $s['numbers'] ) + count( $s['price'] ) + array_sum( array_map( 'count', $s['terms'] ) );
}

add_action( 'woocommerce_product_query', 'ffstore_filter_query' );

/**
 * Apply the filters to WooCommerce's main product query.
 *
 * @param WP_Query $q Main product query.
 */
function ffstore_filter_query( WP_Query $q ): void {
	$state = ffstore_filter_state();

	if ( $state['numbers'] ) {
		$meta    = (array) $q->get( 'meta_query' );
		$numbers = ffstore_filter_numbers();
		foreach ( $state['numbers'] as $key => $value ) {
			$meta[] = array(
				'key'     => $numbers[ $key ][0],
				'value'   => $value,
				'compare' => $numbers[ $key ][1],
				'type'    => 'NUMERIC',
			);
		}
		$q->set( 'meta_query', $meta );
	}

	if ( $state['terms'] ) {
		$tax   = (array) $q->get( 'tax_query' );
		$attrs = ffstore_ff_attributes();
		foreach ( $state['terms'] as $slug => $values ) {
			if ( ! taxonomy_exists( 'pa_' . $slug ) ) {
				continue;
			}
			$tax[] = array(
				'taxonomy' => 'pa_' . $slug,
				'field'    => 'slug',
				'terms'    => $values,
				// Evo guns / bundles: the account must have ALL picked; server / login: ANY.
				'operator' => $attrs[ $slug ]['multi'] ? 'AND' : 'IN',
			);
		}
		$q->set( 'tax_query', $tax );
	}
}

/*
 * ---------------------------------------------------------------------------
 * Sorting: level, likes, evo guns
 * ---------------------------------------------------------------------------
 */

add_filter(
	'woocommerce_catalog_orderby',
	static function ( array $options ): array {
		$options['level-desc'] = __( 'Level: high to low', 'ffstore' );
		$options['likes-desc'] = __( 'Most likes', 'ffstore' );
		$options['evo-desc']   = __( 'Most evo guns', 'ffstore' );
		return $options;
	}
);

add_filter(
	'woocommerce_get_catalog_ordering_args',
	static function ( array $args, $orderby ) {
		$map = array(
			'level-desc' => '_ffs_level',
			'likes-desc' => '_ffs_likes',
			'evo-desc'   => '_ffs_evo_count',
		);
		if ( isset( $map[ $orderby ] ) ) {
			$args['orderby']  = array(
				'meta_value_num' => 'DESC',
				'date'           => 'DESC',
			);
			$args['order']    = 'DESC';
			$args['meta_key'] = $map[ $orderby ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}
		return $args;
	},
	10,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Search: also find accounts by evo gun, bundle, server and login type names
 * ---------------------------------------------------------------------------
 */

add_filter( 'posts_search', 'ffstore_search_attribute_terms', 10, 2 );

/**
 * "Cobra" finds accounts that have the Cobra bundle even if the title does not
 * say so. Runs only on the front-end product search.
 *
 * @param string   $search SQL search clause.
 * @param WP_Query $query  Query.
 */
function ffstore_search_attribute_terms( $search, $query ) {
	if ( '' === $search || is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() || ! $query->is_search() ) {
		return $search;
	}
	$types = (array) $query->get( 'post_type' );
	if ( ! in_array( 'product', $types, true ) ) {
		return $search;
	}
	$phrase = trim( (string) $query->get( 's' ) );
	if ( '' === $phrase || mb_strlen( $phrase ) > 80 ) {
		return $search;
	}
	$taxes = array_values( array_filter( array_map( static fn( $s ) => 'pa_' . $s, array_keys( ffstore_ff_attributes() ) ), 'taxonomy_exists' ) );
	if ( ! $taxes ) {
		return $search;
	}
	global $wpdb;
	$in    = implode( ',', array_fill( 0, count( $taxes ), '%s' ) );
	$inner = (string) preg_replace( '/^\s*AND\s*/i', '', $search );
	// Keep WordPress's "no password-protected posts" rule outside the OR.
	$guard = '';
	$pw    = ' AND (' . $wpdb->posts . ".post_password = '') ";
	if ( false !== strpos( $inner, $pw ) ) {
		$inner = str_replace( $pw, ' ', $inner );
		$guard = $pw;
	}
	// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders built above.
	$terms_sql = $wpdb->prepare(
		"{$wpdb->posts}.ID IN ( SELECT tr.object_id FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tt.taxonomy IN ( {$in} ) AND t.name LIKE %s )",
		array_merge( $taxes, array( '%' . $wpdb->esc_like( $phrase ) . '%' ) )
	);
	return " AND ( ( {$inner} ) OR {$terms_sql} ) {$guard}";
}

/*
 * ---------------------------------------------------------------------------
 * UI helpers
 * ---------------------------------------------------------------------------
 */

/**
 * Current archive URL without filters or page number (form action / Clear all).
 */
function ffstore_filter_base_url(): string {
	$keys = array_merge( array_keys( ffstore_filter_numbers() ), array_map( static fn( $s ) => 'ffs_' . $s, array_keys( ffstore_ff_attributes() ) ), array( 'min_price', 'max_price', 'paged', 'product-page' ) );
	$url  = remove_query_arg( $keys, home_url( add_query_arg( array() ) ) );
	return (string) preg_replace( '#/page/\d+/?#', '/', $url );
}

/**
 * Terms offered in the filter panel (only ones used by in-stock accounts are counted).
 *
 * @param string $slug Attribute slug.
 * @return WP_Term[]
 */
function ffstore_filter_terms( string $slug ): array {
	if ( ! taxonomy_exists( 'pa_' . $slug ) ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'pa_' . $slug,
			'hide_empty' => true,
			'orderby'    => ffstore_ff_attributes()[ $slug ]['multi'] ? 'count' : 'name',
			'order'      => ffstore_ff_attributes()[ $slug ]['multi'] ? 'DESC' : 'ASC',
			'number'     => 60,
		)
	);
	return is_array( $terms ) ? $terms : array();
}

/**
 * Active filter chips with "remove" links.
 *
 * @return array<int, array{label:string,url:string}>
 */
function ffstore_filter_chips(): array {
	$state   = ffstore_filter_state();
	$chips   = array();
	$current = home_url( add_query_arg( array() ) );
	$current = (string) preg_replace( '#/page/\d+/?#', '/', remove_query_arg( 'paged', $current ) );
	$numbers = ffstore_filter_numbers();
	foreach ( $state['numbers'] as $key => $value ) {
		$chips[] = array(
			'label' => $numbers[ $key ][2] . ' ' . number_format_i18n( $value ),
			'url'   => remove_query_arg( $key, $current ),
		);
	}
	foreach ( $state['terms'] as $slug => $values ) {
		foreach ( $values as $value ) {
			$term    = get_term_by( 'slug', $value, 'pa_' . $slug );
			$rest    = array_values( array_diff( $values, array( $value ) ) );
			$chips[] = array(
				'label' => $term ? $term->name : $value,
				'url'   => $rest ? add_query_arg( 'ffs_' . $slug, implode( ',', $rest ), remove_query_arg( 'ffs_' . $slug, $current ) ) : remove_query_arg( 'ffs_' . $slug, $current ),
			);
		}
	}
	if ( isset( $state['price']['min_price'] ) ) {
		$chips[] = array(
			'label' => sprintf( /* translators: %s: price */ __( 'From %s', 'ffstore' ), wp_strip_all_tags( wc_price( (float) $state['price']['min_price'] ) ) ),
			'url'   => remove_query_arg( 'min_price', $current ),
		);
	}
	if ( isset( $state['price']['max_price'] ) ) {
		$chips[] = array(
			'label' => sprintf( /* translators: %s: price */ __( 'Up to %s', 'ffstore' ), wp_strip_all_tags( wc_price( (float) $state['price']['max_price'] ) ) ),
			'url'   => remove_query_arg( 'max_price', $current ),
		);
	}
	return $chips;
}

// Without JavaScript the form sends ffs_server[]=a&ffs_server[]=b and empty
// fields: redirect once to the short form (ffs_server=a,b) so links stay clean.
add_action(
	'template_redirect',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only URL tidy-up.
		if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() || is_search() ) ) {
			return;
		}
		$keys  = array_merge( array_keys( ffstore_filter_numbers() ), array_map( static fn( $s ) => 'ffs_' . $s, array_keys( ffstore_ff_attributes() ) ), array( 'min_price', 'max_price' ) );
		$messy = false;
		foreach ( $keys as $key ) {
			if ( isset( $_GET[ $key ] ) && ( is_array( $_GET[ $key ] ) || '' === $_GET[ $key ] ) ) {
				$messy = true;
				break;
			}
		}
		if ( ! $messy ) {
			return;
		}
		$state = ffstore_filter_state();
		$args  = $state['numbers'] + $state['price'];
		foreach ( $state['terms'] as $slug => $values ) {
			$args[ 'ffs_' . $slug ] = implode( ',', $values );
		}
		$url = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args ) ), remove_query_arg( $keys, home_url( add_query_arg( array() ) ) ) );
		// phpcs:enable
		wp_safe_redirect( $url, 302 );
		exit;
	}
);

// Filter drawer markup, printed once in the footer on product archives.
add_action(
	'wp_footer',
	static function () {
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
			get_template_part( 'template-parts/shop/filters' );
		}
	},
	4
);
