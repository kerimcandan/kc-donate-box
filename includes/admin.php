<?php
defined( 'ABSPATH' ) || exit;

trait KCDOBO_Admin {
	public static function register_settings() {
		register_setting( self::OPT, self::OPT, array(
			'type'              => 'array',
			'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			'default'           => self::defaults(),
		) );
	}

	public static function admin_menu() {
		add_options_page( 'KC Donate Box', 'KC Donate Box', 'manage_options', self::OPT, array( __CLASS__, 'render_page' ) );
	}

	public static function admin_assets( $hook ) {
		if ( 'settings_page_' . self::OPT !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'kcdobo-front', self::asset( 'css/front.css' ), array(), self::VER );
		wp_enqueue_style( 'kcdobo-admin', self::asset( 'css/admin.css' ), array( 'kcdobo-front' ), self::VER );
		wp_enqueue_script( 'kcdobo-admin', self::asset( 'js/admin.js' ), array( 'media-editor' ), self::VER, true );
	}

	public static function meta_boxes() {
		add_meta_box( 'kcdobo-visibility', 'KC Donate Box', array( __CLASS__, 'meta_box' ), array( 'post', 'page' ), 'side' );
	}

	public static function meta_box( $post ) {
		wp_nonce_field( 'kcdobo_visibility_' . $post->ID, '_kcdobo_nonce' );
		$value = get_post_meta( $post->ID, self::META, true );
		self::select_field( 'kcdobo_visibility', __( 'Visibility', 'kc-donate-box' ), $value, array(
			''     => __( 'Use global settings', 'kc-donate-box' ),
			'show' => __( 'Always show', 'kc-donate-box' ),
			'hide' => __( 'Always hide', 'kc-donate-box' ),
		) );
	}

	public static function save_visibility( $id, $post ) {
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || wp_is_post_autosave( $id ) ||
			! current_user_can( 'edit_post', $id ) || ! isset( $_POST['_kcdobo_nonce'], $_POST['kcdobo_visibility'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_kcdobo_nonce'] ) ), 'kcdobo_visibility_' . $id ) ) {
			return;
		}
		$value = sanitize_key( wp_unslash( $_POST['kcdobo_visibility'] ) );
		if ( in_array( $value, array( 'show', 'hide' ), true ) ) {
			update_post_meta( $id, self::META, $value );
		} elseif ( '' === $value ) {
			delete_post_meta( $id, self::META );
		}
	}

	public static function preview() {
		check_ajax_referer( 'kcdobo_preview', 'token' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Structured input is normalized field by field.
		$input = isset( $_POST['kcdobo_options'] ) ? wp_unslash( $_POST['kcdobo_options'] ) : array();
		if ( ! is_array( $input ) ) {
			wp_send_json_error( null, 400 );
		}
		$o = self::normalize( $input );
		wp_send_json_success( self::render_box( $o, true ) );
	}

	public static function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'kc-donate-box' ) );
		}
		check_admin_referer( 'kcdobo_reset' );
		if ( ! isset( $_POST['kcdobo_confirm'] ) ) {
			wp_die( esc_html__( 'Confirm the reset first.', 'kc-donate-box' ) );
		}
		update_option( self::OPT, self::defaults(), false );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::OPT ) );
		exit;
	}

	private static function select_field( $name, $label, $value, $choices ) {
		?>
		<label><?php echo esc_html( $label ); ?>
			<select name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( $choices as $key => $text ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $text ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php
	}

	private static function checkbox( $name, $label, $value ) {
		?>
		<label class="kcdobo-check">
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, 1 ); ?>>
			<?php echo esc_html( $label ); ?>
		</label>
		<?php
	}

	private static function filters( $o, $type ) {
		$pages = 'page' === $type;
		$items = $pages ? get_pages( array( 'sort_column' => 'post_title' ) ) : get_categories( array( 'hide_empty' => false ) );
		$mode  = $type . '_mode';
		$ids   = $type . '_ids';
		?>
		<div class="kcdobo-filter">
			<?php
			$choices = array(
				'all'     => __( 'All', 'kc-donate-box' ),
				'include' => __( 'Only selected', 'kc-donate-box' ),
				self::EXCLUDE => __( 'All except selected', 'kc-donate-box' ),
				'none'    => __( 'None', 'kc-donate-box' ),
			);
			self::select_field( self::OPT . '[' . $mode . ']', $pages ? __( 'Pages', 'kc-donate-box' ) : __( 'Post categories', 'kc-donate-box' ), $o[ $mode ], $choices );
			?>
			<div class="kcdobo-items">
				<?php foreach ( $items as $item ) : ?>
					<?php $id = $pages ? $item->ID : $item->term_id; ?>
					<label><input type="checkbox" name="kcdobo_options[<?php echo esc_attr( $ids ); ?>][]" value="<?php echo esc_attr( $id ); ?>" <?php checked( in_array( $id, $o[ $ids ], true ) ); ?>>
						<?php echo esc_html( $pages ? $item->post_title : $item->name ); ?> <small>#<?php echo esc_html( $id ); ?></small>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private static function row( $type, $i, $row ) {
		$base = self::OPT . '[' . $type . '][' . $i . ']';
		?>
		<div class="kcdobo-row">
			<?php self::checkbox( $base . '[enabled]', __( 'Enabled', 'kc-donate-box' ), $row['enabled'] ?? 1 ); ?>
			<?php if ( 'links' === $type ) : ?>
				<label><?php esc_html_e( 'Label', 'kc-donate-box' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $row['label'] ?? '' ); ?>">
				</label>
				<label>URL <input type="url" name="<?php echo esc_attr( $base ); ?>[url]" value="<?php echo esc_attr( $row['url'] ?? '' ); ?>"></label>
			<?php else : ?>
				<?php
				self::select_field( $base . '[type]', __( 'Currency', 'kc-donate-box' ), $row['type'] ?? 'bitcoin', array(
					'bitcoin'  => 'Bitcoin',
					'ethereum' => 'Ethereum',
					'litecoin' => 'Litecoin',
					'custom'   => __( 'Custom', 'kc-donate-box' ),
				) );
				?>
				<label class="kcdobo-scheme"><?php esc_html_e( 'Custom scheme', 'kc-donate-box' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[custom_scheme]" value="<?php echo esc_attr( $row['custom_scheme'] ?? '' ); ?>">
				</label>
				<label class="kcdobo-wide"><?php esc_html_e( 'Wallet address', 'kc-donate-box' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[address]" value="<?php echo esc_attr( $row['address'] ?? '' ); ?>">
				</label>
				<?php
				self::select_field( $base . '[qr_mode]', __( 'QR mode', 'kc-donate-box' ), $row['qr_mode'] ?? 'upload', array(
					'upload' => __( 'Uploaded image', 'kc-donate-box' ),
					'auto'   => __( 'Auto (qrserver.com)', 'kc-donate-box' ),
					'none'   => __( 'Do not show', 'kc-donate-box' ),
				) );
				self::checkbox( $base . '[copy_button]', __( 'Show copy button', 'kc-donate-box' ), $row['copy_button'] ?? 1 );
				?>
				<div class="kcdobo-wide kcdobo-upload">
					<label><?php esc_html_e( 'QR image URL', 'kc-donate-box' ); ?>
						<input type="url" name="<?php echo esc_attr( $base ); ?>[qr_url]" value="<?php echo esc_attr( $row['qr_url'] ?? '' ); ?>">
					</label>
					<button type="button" class="button kcdobo-pick"><?php esc_html_e( 'Choose image', 'kc-donate-box' ); ?></button>
				</div>
			<?php endif; ?>
			<button class="button-link-delete kcdobo-remove" type="button"><?php esc_html_e( 'Remove', 'kc-donate-box' ); ?></button>
		</div>
		<?php
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = self::load_options();
		?>
		<div class="wrap kcdobo-settings">
			<h1>KC Donate Box <small><?php echo esc_html( self::VER ); ?></small></h1>
			<form action="options.php" method="post" id="kcdobo-form" data-token="<?php echo esc_attr( wp_create_nonce( 'kcdobo_preview' ) ); ?>">
				<?php settings_fields( self::OPT ); ?>
				<input type="hidden" name="kcdobo_options[__form]" value="1">
				<div class="kcdobo-layout">
					<div>
						<section>
							<h2><?php esc_html_e( 'Appearance', 'kc-donate-box' ); ?></h2>
							<?php self::checkbox( 'kcdobo_options[enabled]', __( 'Enable donation box', 'kc-donate-box' ), $o['enabled'] ); ?>
							<div class="kcdobo-styles">
								<?php
								$styles = array(
									'classic' => __( 'Classic', 'kc-donate-box' ),
									'minimal' => __( 'Minimal', 'kc-donate-box' ),
									'card'    => __( 'Card', 'kc-donate-box' ),
									'dark'    => __( 'Dark', 'kc-donate-box' ),
								);
								foreach ( $styles as $key => $text ) :
									?>
									<label><input type="radio" name="kcdobo_options[style]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $o['style'] ); ?>>
										<span class="kcdobo-swatch swatch-<?php echo esc_attr( $key ); ?>"></span><?php echo esc_html( $text ); ?>
									</label>
								<?php endforeach; ?>
							</div>
							<label><?php esc_html_e( 'Box title', 'kc-donate-box' ); ?><input type="text" name="kcdobo_options[title]" value="<?php echo esc_attr( $o['title'] ); ?>"></label>
							<label><?php esc_html_e( 'Message', 'kc-donate-box' ); ?><textarea name="kcdobo_options[message]" rows="3"><?php echo esc_textarea( $o['message'] ); ?></textarea></label>
						</section>
						<section>
							<h2><?php esc_html_e( 'Display settings', 'kc-donate-box' ); ?></h2>
							<?php
							self::checkbox( 'kcdobo_options[show_posts]', __( 'Single posts', 'kc-donate-box' ), $o['show_posts'] );
							self::checkbox( 'kcdobo_options[archives]', __( 'One box after the category listing', 'kc-donate-box' ), $o['archives'] );
							self::filters( $o, 'category' );
							self::filters( $o, 'page' );
							?>
							<p class="description"><?php esc_html_e( 'A matching excluded category hides the post. Individual editor settings take priority.', 'kc-donate-box' ); ?></p>
						</section>
						<?php foreach ( array( 'links', 'cryptos' ) as $type ) : ?>
							<section class="kcdobo-repeater">
								<h2><?php echo 'links' === $type ? esc_html__( 'Links', 'kc-donate-box' ) : esc_html__( 'Wallets', 'kc-donate-box' ); ?></h2>
								<?php if ( 'cryptos' === $type ) : ?>
									<p class="description"><?php esc_html_e( 'Auto loads the QR image from api.qrserver.com. The service receives the wallet URI and the visitor’s IP address when the image loads.', 'kc-donate-box' ); ?></p>
								<?php endif; ?>
								<?php foreach ( $o[ $type ] as $i => $item ) { self::row( $type, $i, $item ); } ?>
								<template><?php self::row( $type, '__INDEX__', array() ); ?></template>
								<button type="button" class="button kcdobo-add"><?php echo 'links' === $type ? esc_html__( 'Add link', 'kc-donate-box' ) : esc_html__( 'Add wallet', 'kc-donate-box' ); ?></button>
							</section>
						<?php endforeach; ?>
						<section>
							<details><summary><?php esc_html_e( 'Export / Import', 'kc-donate-box' ); ?></summary>
								<label><?php esc_html_e( 'Export settings (JSON)', 'kc-donate-box' ); ?>
									<textarea readonly rows="5"><?php echo esc_textarea( wp_json_encode( $o, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ); ?></textarea>
								</label>
								<label><?php esc_html_e( 'Import JSON on save. Check the recipients first.', 'kc-donate-box' ); ?>
									<textarea rows="4" name="kcdobo_options[__import_json]"></textarea>
								</label>
							</details>
						</section>
					</div>
					<aside>
						<section>
							<h2><?php esc_html_e( 'Live preview', 'kc-donate-box' ); ?></h2>
							<div id="kcdobo-preview">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by render_box().
								echo self::render_box( $o, true );
								?>
							</div>
							<p class="description"><?php esc_html_e( 'Manual placement', 'kc-donate-box' ); ?> <code>[kcdobo_donate_box]</code></p>
							<?php submit_button(); ?>
						</section>
					</aside>
				</div>
				<input type="hidden" name="kcdobo_options[__complete]" value="1">
			</form>
			<details><summary><?php esc_html_e( 'Reset settings', 'kc-donate-box' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'kcdobo_reset' ); ?>
					<input type="hidden" name="action" value="kcdobo_reset">
					<label><input type="checkbox" name="kcdobo_confirm" value="1" required> <?php esc_html_e( 'Remove all configured recipients and restore defaults.', 'kc-donate-box' ); ?></label>
					<?php submit_button( __( 'Reset settings', 'kc-donate-box' ), 'delete' ); ?>
				</form>
			</details>
		</div>
		<?php
	}
}
