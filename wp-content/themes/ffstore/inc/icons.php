<?php
/**
 * Inline SVG icon set (static, whitelisted strings only).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return an inline SVG icon. Unknown names return an empty string.
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 */
function ffstore_get_icon( string $name, int $size = 16 ): string {
	static $paths = null;

	if ( null === $paths ) {
		$paths = array(
			'search'     => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
			'cart'       => '<path d="M5 7h14l-1.5 11h-11z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
			'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'arrow-right'=> '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
			'arrow-left' => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
			'arrow-ur'   => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
			'plus'       => '<path d="M12 4v16M4 12h16"/>',
			'menu'       => '<path d="M4 8h16M4 16h16"/>',
			'close'      => '<path d="M6 6l12 12M18 6 6 18"/>',
			'bolt'       => '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
			'shield'     => '<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
			'globe'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.5 5.7 3.5 9s-1 6.3-3.5 9c-2.5-2.7-3.5-5.7-3.5-9s1-6.3 3.5-9z"/>',
			'card'       => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h3"/>',
			'star'       => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
			'check'      => '<path d="m5 12 4.5 4.5L19 7"/>',
			'target'     => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/>',
			'gift'       => '<rect x="4" y="9" width="16" height="11" rx="1"/><path d="M3 9h18M12 9v11M12 9c-2-4-6-4-6-1.5S10 9 12 9zm0 0c2-4 6-4 6-1.5S14 9 12 9z"/>',
			'chart'      => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
			'flame'      => '<path d="M12 3c1 3.5 5 5.5 5 10a5 5 0 0 1-10 0c0-2.5 1.5-4 2.5-5 .3 1.5 1 2.5 2 3 0-3 .5-5.5.5-8z"/>',
			'play'       => '<path d="M8 5v14l11-7z"/>',
			'mail'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'chat'       => '<path d="M4 5h16v11H9l-5 4z"/>',
			'diamond'    => '<path d="M12 2 22 12 12 22 2 12z"/><path d="M12 7 17 12 12 17 7 12z"/>',
			'filter'     => '<path d="M4 6h16M7 12h10M10 18h4"/>',
			'copy'       => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',
			'eye'        => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'lock'       => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		);
	}

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	$fill = in_array( $name, array( 'play', 'star' ), true ) ? 'currentColor' : 'none';

	return sprintf(
		'<svg class="icon icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="%3$s" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%4$s</svg>',
		esc_attr( $name ),
		$size,
		esc_attr( $fill ),
		$paths[ $name ]
	);
}

/**
 * Echo an icon. Markup comes only from the static whitelist above.
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 */
function ffstore_icon( string $name, int $size = 16 ): void {
	echo ffstore_get_icon( $name, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static whitelisted SVG.
}
