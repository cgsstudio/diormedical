<?php
/**
 * Nonces for front-end scripts on pages served from a page cache.
 *
 * Page caches (WP Rocket, LiteSpeed Cache, …) keep serving a page with the
 * nonces it was built with. WordPress stops accepting a nonce after 12–24
 * hours, and from then on the booking calls fail with 403 "Cookie check
 * failed" and the public admin-ajax calls are refused. The scripts renew
 * them from DocBooker's admin-ajax `wpddb_fresh_nonce` when `nonceExpires`
 * has passed or a call is refused, so they need to know when that is.
 *
 * Loaded by bootstrap.php; the block render.php files require it too.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wpddbp_nonce_expires' ) ) {
	/**
	 * Unix time a nonce made now for $action stops working.
	 *
	 * WordPress accepts a nonce in the half-life "tick" it was made in and in
	 * the next one, so it lasts until the end of the next tick.
	 *
	 * @param string $action Nonce action.
	 *
	 * @return int
	 */
	function wpddbp_nonce_expires( $action ) {
		$half = (int) apply_filters( 'nonce_life', DAY_IN_SECONDS, $action ) / 2;
		if ( $half <= 0 ) {
			return time();
		}

		return (int) floor( ( wp_nonce_tick( $action ) + 1 ) * $half );
	}
}

if ( ! function_exists( 'wpddbp_rest_auth' ) ) {
	/**
	 * The REST nonce and how to renew it, for a block's front-end config.
	 *
	 * @return array{nonce: string, nonceExpires: int, ajaxUrl: string}
	 */
	function wpddbp_rest_auth() {
		return array(
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'nonceExpires' => wpddbp_nonce_expires( 'wp_rest' ),
			'ajaxUrl'      => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
		);
	}
}
