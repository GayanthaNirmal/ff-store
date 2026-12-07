<?php
/**
 * Shop filter drawer (opened by the "Filters" button in the shop header).
 * A plain GET form: works without JavaScript, and filtered pages can be shared.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_state  = ffstore_filter_state();
$ffs_attrs  = ffstore_ff_attributes();
$ffs_action = ffstore_filter_base_url();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only, keeps the search/sort the visitor already has.
$ffs_keep = array();
foreach ( array( 's', 'post_type', 'orderby' ) as $ffs_key ) {
	if ( isset( $_GET[ $ffs_key ] ) && is_string( $_GET[ $ffs_key ] ) && '' !== $_GET[ $ffs_key ] ) {
		$ffs_keep[ $ffs_key ] = sanitize_text_field( wp_unslash( $_GET[ $ffs_key ] ) );
	}
}
// phpcs:enable
$ffs_num = static function ( string $key ) use ( $ffs_state ): string {
	return isset( $ffs_state['numbers'][ $key ] ) ? (string) $ffs_state['numbers'][ $key ] : '';
};
?>
<div class="cart-drawer f-drawer" id="filter-drawer" hidden data-filter-drawer role="dialog" aria-modal="true" aria-labelledby="filter-drawer-title" data-lenis-prevent>
	<div class="cart-drawer__backdrop" data-filter-close></div>
	<aside class="cart-drawer__panel">
		<header class="cart-drawer__head">
			<h2 class="cart-drawer__title" id="filter-drawer-title"><?php esc_html_e( 'Filters.', 'ffstore' ); ?></h2>
			<button class="cart-drawer__close" type="button" data-filter-close>
				<?php ffstore_icon( 'close', 18 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close filters', 'ffstore' ); ?></span>
			</button>
		</header>

		<form class="f-form" method="get" action="<?php echo esc_url( $ffs_action ); ?>" data-filter-form>
			<?php foreach ( $ffs_keep as $ffs_key => $ffs_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $ffs_key ); ?>" value="<?php echo esc_attr( $ffs_value ); ?>">
			<?php endforeach; ?>

			<div class="cart-drawer__body f-form__body">
				<fieldset class="f-group">
					<legend class="f-group__title"><?php esc_html_e( 'Level', 'ffstore' ); ?></legend>
					<div class="f-range">
						<label><span class="screen-reader-text"><?php esc_html_e( 'Level from', 'ffstore' ); ?></span><input type="number" name="level_min" min="1" max="100" inputmode="numeric" placeholder="<?php esc_attr_e( 'From', 'ffstore' ); ?>" value="<?php echo esc_attr( $ffs_num( 'level_min' ) ); ?>"></label>
						<span aria-hidden="true">–</span>
						<label><span class="screen-reader-text"><?php esc_html_e( 'Level to', 'ffstore' ); ?></span><input type="number" name="level_max" min="1" max="100" inputmode="numeric" placeholder="<?php esc_attr_e( 'To', 'ffstore' ); ?>" value="<?php echo esc_attr( $ffs_num( 'level_max' ) ); ?>"></label>
					</div>
				</fieldset>

				<fieldset class="f-group f-group--two">
					<legend class="screen-reader-text"><?php esc_html_e( 'Likes and evo guns', 'ffstore' ); ?></legend>
					<label class="f-field">
						<span class="f-group__title"><?php esc_html_e( 'Likes (min)', 'ffstore' ); ?></span>
						<input type="number" name="likes_min" min="0" step="100" inputmode="numeric" placeholder="10000" value="<?php echo esc_attr( $ffs_num( 'likes_min' ) ); ?>">
					</label>
					<label class="f-field">
						<span class="f-group__title"><?php esc_html_e( 'Evo guns (min)', 'ffstore' ); ?></span>
						<input type="number" name="evo_min" min="0" inputmode="numeric" placeholder="5" value="<?php echo esc_attr( $ffs_num( 'evo_min' ) ); ?>">
					</label>
				</fieldset>

				<?php foreach ( $ffs_attrs as $ffs_slug => $ffs_cfg ) : ?>
					<?php
					$ffs_terms = ffstore_filter_terms( $ffs_slug );
					if ( ! $ffs_terms ) {
						continue;
					}
					$ffs_picked = $ffs_state['terms'][ $ffs_slug ] ?? array();
					?>
					<fieldset class="f-group">
						<legend class="f-group__title">
							<?php echo esc_html( $ffs_cfg['label'] ); ?>
							<?php if ( $ffs_cfg['multi'] ) : ?>
								<span class="f-group__hint"><?php esc_html_e( 'has all picked', 'ffstore' ); ?></span>
							<?php endif; ?>
						</legend>
						<div class="f-checks">
							<?php foreach ( $ffs_terms as $ffs_term ) : ?>
								<label class="f-check">
									<input type="checkbox" name="ffs_<?php echo esc_attr( $ffs_slug ); ?>[]" value="<?php echo esc_attr( $ffs_term->slug ); ?>" <?php checked( in_array( $ffs_term->slug, $ffs_picked, true ) ); ?>>
									<span><?php echo esc_html( $ffs_term->name ); ?> <em>(<?php echo esc_html( number_format_i18n( (int) $ffs_term->count ) ); ?>)</em></span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php endforeach; ?>

				<fieldset class="f-group">
					<legend class="f-group__title"><?php echo esc_html( sprintf( /* translators: %s: currency symbol */ __( 'Price (%s)', 'ffstore' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) ); ?></legend>
					<div class="f-range">
						<label><span class="screen-reader-text"><?php esc_html_e( 'Minimum price', 'ffstore' ); ?></span><input type="number" name="min_price" min="0" step="1" inputmode="decimal" placeholder="<?php esc_attr_e( 'Min', 'ffstore' ); ?>" value="<?php echo esc_attr( $ffs_state['price']['min_price'] ?? '' ); ?>"></label>
						<span aria-hidden="true">–</span>
						<label><span class="screen-reader-text"><?php esc_html_e( 'Maximum price', 'ffstore' ); ?></span><input type="number" name="max_price" min="0" step="1" inputmode="decimal" placeholder="<?php esc_attr_e( 'Max', 'ffstore' ); ?>" value="<?php echo esc_attr( $ffs_state['price']['max_price'] ?? '' ); ?>"></label>
					</div>
				</fieldset>
			</div>

			<footer class="cart-drawer__foot f-form__foot">
				<a class="f-form__clear" href="<?php echo esc_url( add_query_arg( $ffs_keep, $ffs_action ) ); ?>"><?php esc_html_e( 'Clear all', 'ffstore' ); ?></a>
				<button class="btn btn--dark f-form__apply" type="submit"><span class="btn__dot" aria-hidden="true"></span><?php esc_html_e( 'Show accounts', 'ffstore' ); ?></button>
			</footer>
		</form>
	</aside>
</div>
