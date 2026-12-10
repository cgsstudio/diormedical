<?php

namespace WpDreamers\WPDDB\Controllers;

class WpddbOptions {
	public static function get_option( $option, $section, $default = '' ) {

		$options = get_option( $section );

		if ( isset( $options[$option] ) ) {
			return $options[$option];
		}

		return $default;
	}

    public static function wpddb_get_all_settings_options() {
        $options_keys = apply_filters('wpddb_get_all_settings_options', [
            'wpddb_page_settings',
            'wpddb_permalinks_settings',
            'wpddb_doctor_settings',
            'wpddb_clinic_settings',
            'wpddb_style_settings',
        ]);
        $settings = ['options' => []];

        foreach ($options_keys as $key) {
            $settings['options'][$key] = get_option($key) ?? [];
        }

        $settings['options'] = self::mask_settings( $settings['options'] );

        return $settings;
    }

	/** The payment keys in wpddb_global_settings (saved by Pro). */
	const KEY_FIELDS = [
		'stripe_test_publishable_key',
		'stripe_live_publishable_key',
		'stripe_test_secret_key',
		'stripe_live_secret_key',
		'razorpay_test_key_id',
		'razorpay_test_secret_key',
		'razorpay_live_key_id',
		'razorpay_live_secret_key',
	];

	/** SMS headers whose values are never secret, so they stay readable. */
	const PUBLIC_HEADERS = [ 'content-type', 'accept', 'accept-language', 'accept-encoding', 'user-agent', 'cache-control' ];

	/**
	 * Whether the settings screen gets keys masked. Pro opts in once its save
	 * keeps a key whose masked copy comes back; an older Pro would store the
	 * masked copy over the real key, so it gets the keys as before.
	 *
	 * @return bool
	 */
	public static function masked_keys() {
		return (bool) apply_filters( 'wpddb_masked_keys', false );
	}

	/**
	 * A saved key as the settings screen shows it: Stripe's or Razorpay's
	 * known start (sk_test_, rzp_live_), dots, and the last 4 characters.
	 *
	 * @param string $key
	 * @return string '' when none.
	 */
	public static function mask_key( $key ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return '';
		}
		$start = preg_match( '/^(?:(?:sk|pk|rk|rzp)_(?:test|live)_|whsec_)/', $key, $m ) ? $m[0] : '';
		$rest  = (string) substr( $key, strlen( $start ) );
		return $start . str_repeat( "\u{2022}", 12 ) . ( strlen( $rest ) > 8 ? substr( $rest, -4 ) : '' );
	}

	/**
	 * The SMS headers with each secret value masked: a scheme word stays
	 * (Basic, Bearer), then the masked key. Plainly public headers
	 * (Content-Type, Accept, User-Agent) stay as they are.
	 *
	 * @param string $json
	 * @return string '' when the saved headers can't be read, so nothing leaks.
	 */
	public static function mask_headers_json( $json ) {
		$headers = json_decode( (string) $json, true );
		if ( ! is_array( $headers ) ) {
			return '';
		}
		foreach ( $headers as $name => $value ) {
			if ( in_array( strtolower( trim( (string) $name ) ), self::PUBLIC_HEADERS, true ) ) {
				continue;
			}
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
				continue;
			}
			$value            = trim( (string) $value );
			$scheme           = preg_match( '/^(?:Basic|Bearer|Token|Digest|Key|ApiKey)\s+/i', $value, $m ) ? $m[0] : '';
			$headers[ $name ] = $scheme . self::mask_key( substr( $value, strlen( $scheme ) ) );
		}
		return (string) wp_json_encode( $headers, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	/**
	 * The payment keys of wpddb_global_settings masked.
	 *
	 * @param mixed $global
	 * @return mixed
	 */
	public static function mask_global_settings( $global ) {
		if ( ! is_array( $global ) ) {
			return $global;
		}
		foreach ( self::KEY_FIELDS as $key ) {
			if ( isset( $global[ $key ] ) ) {
				$global[ $key ] = self::mask_key( $global[ $key ] );
			}
		}
		return $global;
	}

	/**
	 * The settings as the settings screen gets them: payment keys and secret
	 * SMS header values masked, when Pro keeps them on save (masked_keys()).
	 *
	 * @param array $options Option name => value.
	 * @return array
	 */
	public static function mask_settings( array $options ) {
		if ( ! self::masked_keys() ) {
			return $options;
		}
		if ( isset( $options['wpddb_global_settings'] ) ) {
			$options['wpddb_global_settings'] = self::mask_global_settings( $options['wpddb_global_settings'] );
		}
		if ( isset( $options['wpddb_sms_settings']['headers_json'] ) && is_array( $options['wpddb_sms_settings'] ) ) {
			$options['wpddb_sms_settings']['headers_json'] = self::mask_headers_json( $options['wpddb_sms_settings']['headers_json'] );
		}
		return $options;
	}
}
