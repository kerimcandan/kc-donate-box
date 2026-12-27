<?php
defined( 'ABSPATH' ) || exit;

trait KCDOBO_Display {
	private static function matches( $mode, $ids, $selected ) {
		$match = (bool) array_intersect( $ids, $selected );
		return 'all' === $mode || ( 'include' === $mode && $match ) || ( self::EXCLUDE === $mode && ! $match );
	}

	private static function visible( $o, $manual = false ) {
		if ( ! $o['enabled'] || is_admin() || is_feed() || is_embed() || is_search() || is_404() ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		if ( is_category() ) {
			return $o['archives'] && self::matches( $o['category_mode'], array( get_queried_object_id() ), $o['category_ids'] );
		}
		if ( ! is_singular() ) {
			return false;
		}
		$id = get_queried_object_id();
		if ( ! $id || post_password_required( $id ) ) {
			return false;
		}
		$override = get_post_meta( $id, self::META, true );
		if ( 'hide' === $override || 'show' === $override ) {
			return 'show' === $override;
		}
		if ( is_page() ) {
			if ( 'none' === $o['page_mode'] ) {
				return $manual;
			}
			return self::matches( $o['page_mode'], array( $id ), $o['page_ids'] );
		}
		if ( is_singular( 'post' ) ) {
			$terms = get_the_category( $id );
			return ( $manual || $o['show_posts'] ) && self::matches( $o['category_mode'], wp_list_pluck( $terms, 'term_id' ), $o['category_ids'] );
		}
		return $manual;
	}

	// WordPress expands shortcodes inside inline code examples, too.
	private static function protect_examples( $content ) {
		if ( false === strpos( $content, '[kcdobo_donate_box' ) ) {
			return $content;
		}
		return preg_replace_callback(
			'~<(code|pre)\b[^>]*>.*?</\1\s*>~is',
			static function ( $match ) {
				return preg_replace( '/(?<!\[)\[kcdobo_donate_box(?=[\s\]\/])/', '&#91;kcdobo_donate_box', $match[0] );
			},
			$content
		) ?? $content;
	}

	private static function has_manual_box( $content ) {
		return (bool) preg_match( '/(?<!\[)\[kcdobo_donate_box(?=[\s\]\/])/', $content );
	}

	public static function inject_box( $content ) {
		$content = self::protect_examples( $content );
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id()
			|| self::has_manual_box( $content ) || false !== strpos( $content, 'class="kc-donate-box ' ) ) {
			return $content;
		}
		$o = self::load_options();
		return self::visible( $o ) ? $content . self::render_box( $o ) : $content;
	}

	public static function shortcode() {
		$o = self::load_options();
		if ( ! is_singular() || ! self::visible( $o, true ) ) {
			return '';
		}
		return self::render_box( $o );
	}

	public static function category_footer( $query ) {
		if ( ! $query->is_main_query() || ! is_category() ) {
			return;
		}
		$o = self::load_options();
		if ( self::visible( $o ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All fields are escaped in render_box().
			echo self::render_box( $o );
		}
	}

	public static function enqueue_front_assets() {
		$o = self::load_options();
		$manual = is_singular() && self::has_manual_box( self::protect_examples( (string) get_post_field( 'post_content', get_queried_object_id(), 'raw' ) ) );
		if ( ! self::visible( $o, $manual ) || ! self::has_recipient( $o ) ) {
			return;
		}
		wp_enqueue_style( 'kcdobo-front', self::asset( 'css/front.css' ), array(), self::VER );
		foreach ( $o['cryptos'] as $wallet ) {
			if ( $wallet['enabled'] && $wallet['copy_button'] && '' !== $wallet['address'] ) {
				wp_enqueue_script( 'kcdobo-front', self::asset( 'js/front.js' ), array(), self::VER, true );
				break;
			}
		}
	}

	private static function has_recipient( $o ) {
		foreach ( $o['links'] as $row ) {
			if ( $row['enabled'] && $row['url'] ) {
				return true;
			}
		}
		foreach ( $o['cryptos'] as $row ) {
			if ( $row['enabled'] && $row['address'] ) {
				return true;
			}
		}
		return false;
	}

	private static function render_box( $o, $preview = false ) {
		if ( ! self::has_recipient( $o ) && ! $preview ) {
			return '';
		}
		$style = $o['style'];
		$title = rtrim( trim( $o['title'] ), ': ' );
		ob_start();
		?>
		<div class="kc-donate-box kcdobo-box kcdobo-<?php echo esc_attr( $style ); ?><?php echo 'classic' === $style ? ' kc-support-box' : ''; ?>">
			<div class="kcdobo-intro">
				<?php if ( 'card' === $style || 'dark' === $style ) : ?>
					<span class="kcdobo-heart" aria-hidden="true">&#9829;</span>
				<?php endif; ?>
				<div>
					<?php if ( '' !== $title ) : ?>
						<strong class="kcdobo-title"><?php echo esc_html( $title ); ?><?php echo 'classic' === $style && '' !== $o['message'] ? ':' : ''; ?></strong>
					<?php endif; ?>
					<?php echo wp_kses_post( $o['message'] ); ?>
				</div>
			</div>
			<?php if ( $preview && ! self::has_recipient( $o ) ) : ?>
				<p><?php esc_html_e( 'Add a link or wallet to display the box.', 'kc-donate-box' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $o['links'] as $row ) : ?>
				<?php if ( $row['enabled'] && $row['url'] ) : ?>
					<a class="kcdobo-action" href="<?php echo esc_url( $row['url'], array( 'https', 'http' ) ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo wp_kses_post( $row['label'] ? $row['label'] : $row['url'] ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php foreach ( $o['cryptos'] as $wallet ) : ?>
				<?php if ( $wallet['enabled'] && '' !== $wallet['address'] ) : ?>
					<?php self::wallet( $wallet, $preview ); ?>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function wallet( $wallet, $preview ) {
		$scheme = 'custom' === $wallet['type'] ? $wallet['custom_scheme'] : $wallet['type'];
		$uri    = $scheme ? $scheme . ':' . $wallet['address'] : '';
		$name   = $scheme ? ucfirst( $scheme ) : __( 'Crypto', 'kc-donate-box' );
		/* translators: %s: cryptocurrency name. */
		$label = sprintf( __( 'Donate with %s', 'kc-donate-box' ), $name );
		$qr    = '';
		if ( 'upload' === $wallet['qr_mode'] ) {
			$qr = $wallet['qr_url'];
		} elseif ( 'auto' === $wallet['qr_mode'] && $uri ) {
			$qr = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' . rawurlencode( $uri );
		}
		?>
		<div class="kc-crypto-item kcdobo-wallet">
			<?php if ( in_array( $scheme, self::COINS, true ) ) : ?>
				<a href="<?php echo esc_url( $uri, self::COINS ); ?>" rel="nofollow noopener"><?php echo esc_html( $label ); ?></a>
			<?php else : ?>
				<strong><?php echo esc_html( $label ); ?></strong>
			<?php endif; ?>
			<div class="kcdobo-address">
				<code class="kc-addr"><?php echo esc_html( $wallet['address'] ); ?></code>
				<?php if ( $wallet['copy_button'] ) : ?>
					<button type="button" class="kc-copy" data-copy="<?php echo esc_attr( $wallet['address'] ); ?>" data-ok="<?php esc_attr_e( 'Copied', 'kc-donate-box' ); ?>" data-error="<?php esc_attr_e( 'Copy manually', 'kc-donate-box' ); ?>" aria-live="polite"><?php esc_html_e( 'Copy', 'kc-donate-box' ); ?></button>
				<?php endif; ?>
			</div>
			<?php if ( $qr && ! $preview ) : ?>
				<details><summary><?php esc_html_e( 'Show QR code', 'kc-donate-box' ); ?></summary>
					<img src="<?php echo esc_url( $qr, array( 'https', 'http' ) ); ?>" alt="<?php esc_attr_e( 'Crypto QR code', 'kc-donate-box' ); ?>" width="160" height="160" loading="lazy" referrerpolicy="no-referrer">
				</details>
			<?php elseif ( $qr ) : ?>
				<small><?php esc_html_e( 'QR images are not loaded in the preview.', 'kc-donate-box' ); ?></small>
			<?php endif; ?>
		</div>
		<?php
	}
}
