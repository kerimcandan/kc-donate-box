<?php
defined( 'ABSPATH' ) || exit;

trait KCDOBO_Settings {
	public static function defaults() {
		return array(
			'enabled'       => 1,
			'on_singular'   => 1,
			'show_posts'    => 1,
			'archives'      => 0,
			'page_mode'     => 'none',
			'page_ids'      => array(),
			'category_mode' => 'all',
			'category_ids'  => array(),
			'style'         => 'classic',
			'title'         => __( 'Support my work', 'kc-donate-box' ),
			'message'       => __( 'If this helped you, consider supporting my work.', 'kc-donate-box' ),
			'links'         => array(),
			'cryptos'       => array(),
		);
	}

	private static function load_options() {
		$raw = get_option( self::OPT, array() );
		return self::normalize( is_array( $raw ) ? $raw : array() );
	}

	private static function flag( $value ) {
		return (int) in_array( $value, array( 1, '1', true, 'on' ), true );
	}

	private static function text( $value ) {
		return is_string( $value ) ? sanitize_text_field( $value ) : '';
	}

	private static function web_url( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '~^https?://~i', trim( $value ) ) ) {
			return '';
		}
		$url = esc_url_raw( trim( $value ), array( 'https', 'http' ) );
		return wp_parse_url( $url, PHP_URL_HOST ) ? $url : '';
	}

	private static function normalize( $raw ) {
		$out = self::defaults();
		foreach ( array( 'enabled', 'show_posts', 'archives' ) as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				$out[ $key ] = self::flag( $raw[ $key ] );
			}
		}
		// 1.6.x: clearing "Show only on single posts" also enabled pages.
		$out['page_mode'] = isset( $raw['on_singular'] ) && ! self::flag( $raw['on_singular'] ) ? 'all' : 'none';
		foreach ( array( 'page_mode', 'category_mode' ) as $key ) {
			if ( isset( $raw[ $key ] ) && in_array( $raw[ $key ], array( 'all', 'include', 'exclude', 'none' ), true ) ) {
				$out[ $key ] = $raw[ $key ];
			}
		}
		$out['on_singular'] = (int) ( 'none' === $out['page_mode'] && ! $out['archives'] );
		foreach ( array( 'page_ids', 'category_ids' ) as $key ) {
			foreach ( (array) ( $raw[ $key ] ?? array() ) as $id ) {
				if ( ( is_int( $id ) || is_string( $id ) ) && preg_match( '/^[1-9][0-9]*$/D', (string) $id ) ) {
					$out[ $key ][] = (int) $id;
				}
			}
			$out[ $key ] = array_values( array_unique( $out[ $key ] ) );
		}
		if ( in_array( $raw['style'] ?? '', self::STYLES, true ) ) {
			$out['style'] = $raw['style'];
		}
		if ( isset( $raw['title'] ) ) {
			$out['title'] = self::text( $raw['title'] );
		}
		if ( isset( $raw['message'] ) && is_string( $raw['message'] ) ) {
			$out['message'] = wp_kses_post( $raw['message'] );
		}
		foreach ( (array) ( $raw['links'] ?? array() ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = is_string( $row['label'] ?? null ) ? wp_kses_post( $row['label'] ) : '';
			$url   = self::web_url( $row['url'] ?? '' );
			if ( '' !== $label || '' !== $url ) {
				$out['links'][] = array(
					'enabled' => self::flag( $row['enabled'] ?? 0 ),
					'label'   => $label,
					'url'     => $url,
				);
			}
		}
		foreach ( (array) ( $raw['cryptos'] ?? array() ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$type = $row['type'] ?? 'bitcoin';
			if ( 'custom' !== $type && ! in_array( $type, self::COINS, true ) ) {
				continue;
			}
			$address = self::text( $row['address'] ?? '' );
			$scheme  = strtolower( self::text( $row['custom_scheme'] ?? '' ) );
			$mode    = $row['qr_mode'] ?? 'upload';
			$url     = self::web_url( $row['qr_url'] ?? '' );
			if ( '' === $address && '' === $url && empty( $row['enabled'] ) ) {
				continue;
			}
			$out['cryptos'][] = array(
				'enabled'       => self::flag( $row['enabled'] ?? 0 ),
				'type'          => $type,
				'address'       => $address,
				'custom_scheme' => preg_match( '/^[a-z][a-z0-9+.-]*$/D', $scheme ) ? $scheme : '',
				'qr_mode'       => in_array( $mode, array( 'upload', 'auto', 'none' ), true ) ? $mode : 'none',
				'qr_url'        => $url,
				'copy_button'   => self::flag( $row['copy_button'] ?? 0 ),
			);
		}
		return $out;
	}

	private static function valid_input( $data ) {
		if ( ! is_array( $data ) || ! array_intersect_key( $data, self::defaults() ) ) {
			return false;
		}
		foreach ( array( 'title', 'message', 'page_mode', 'category_mode', 'style', 'enabled', 'archives', 'show_posts', 'on_singular' ) as $key ) {
			if ( array_key_exists( $key, $data ) && ! is_scalar( $data[ $key ] ) ) {
				return false;
			}
		}
		foreach ( array( 'page_mode', 'category_mode' ) as $key ) {
			if ( isset( $data[ $key ] ) && ! in_array( $data[ $key ], array( 'all', 'include', 'exclude', 'none' ), true ) ) {
				return false;
			}
		}
		if ( isset( $data['style'] ) && ! in_array( $data['style'], self::STYLES, true ) ) {
			return false;
		}
		foreach ( array( 'links', 'cryptos', 'page_ids', 'category_ids' ) as $key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}
			if ( ! is_array( $data[ $key ] ) ) {
				return false;
			}
			foreach ( $data[ $key ] as $row ) {
				if ( 'page_ids' === $key || 'category_ids' === $key ) {
					if ( ! is_scalar( $row ) || ! preg_match( '/^[1-9][0-9]*$/D', (string) $row ) ) {
						return false;
					}
					continue;
				}
				if ( ! is_array( $row ) || ! isset( $row[ 'links' === $key ? 'url' : 'address' ] ) || count( array_filter( $row, 'is_scalar' ) ) !== count( $row ) ) {
					return false;
				}
				foreach ( array( 'url', 'qr_url' ) as $field ) {
					if ( ! empty( $row[ $field ] ) && ! self::web_url( $row[ $field ] ) ) {
						return false;
					}
				}
				if ( 'cryptos' === $key && ( ! in_array( $row['type'] ?? '', array_merge( self::COINS, array( 'custom' ) ), true )
					|| ! in_array( $row['qr_mode'] ?? 'upload', array( 'upload', 'none', 'auto' ), true ) ) ) {
					return false;
				}
			}
		}
		return true;
	}

	public static function sanitize( $input ) {
		$previous = get_option( self::OPT, self::defaults() );
		if ( isset( $input['__form'] ) && empty( $input['__complete'] ) ) {
			// A truncated form must not silently erase wallets or visibility rules.
			$input = null;
		}
		if ( isset( $input['__import_json'] ) && '' !== $input['__import_json'] ) {
			$raw   = $input['__import_json'];
			$input = is_string( $raw ) ? json_decode( $raw, true, 12 ) : null;
			if ( is_array( $input ) && ! isset( $input['page_mode'] ) && isset( $input['on_singular'] ) ) {
				$input['page_mode'] = self::flag( $input['on_singular'] ) ? 'none' : 'all';
			}
			if ( self::valid_input( $input ) ) {
				$input = array_replace( is_array( $previous ) ? $previous : array(), $input );
			} else {
				$input = null;
			}
		}
		if ( ! self::valid_input( $input ) ) {
			add_settings_error( self::OPT, 'kcdobo_invalid', __( 'Invalid settings or URL. Your previous settings were kept.', 'kc-donate-box' ) );
			return $previous;
		}
		return self::normalize( $input );
	}
}
