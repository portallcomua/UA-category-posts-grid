<?php
/**
 * Global plugin settings and SDK-free Freemius Pro link/license activation page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Settings_Page {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_uacpg_save_global_settings', array( __CLASS__, 'save_global_settings' ) );
		add_action( 'admin_post_uacpg_flush_cache', array( __CLASS__, 'handle_flush_cache' ) );
		add_action( 'admin_post_uacpg_license_action', array( __CLASS__, 'handle_license_action' ) );
	}

	public static function register_menu() {
		add_submenu_page(
			'edit.php?post_type=' . UACPG_CPT::POST_TYPE,
			__( 'Налаштування та Pro', 'ua-category-posts-grid' ),
			__( 'Налаштування', 'ua-category-posts-grid' ),
			'manage_options',
			'uacpg-settings',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab          = sanitize_key( $_GET['tab'] ?? 'general' );
		$settings     = get_option( 'uacpg_global_settings', array() );
		$license_data = UACPG_License::get_license_data();
		$is_pro       = uacpg_is_pro();
		$is_wporg     = ( 'wporg' === UACPG_EDITION );
		$checkout_url = UACPG_License::get_checkout_url();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'UA Category Posts Grid — Налаштування', 'ua-category-posts-grid' ); ?></h1>

			<?php if ( ! empty( $_GET['uacpg_saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Налаштування збережено.', 'ua-category-posts-grid' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['uacpg_flushed'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Кеш усіх сіток очищено.', 'ua-category-posts-grid' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['uacpg_lic_activated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pro ліцензію успішно активовано через Freemius!', 'ua-category-posts-grid' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['uacpg_lic_deactivated'] ) ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Ліцензію деактивовано.', 'ua-category-posts-grid' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['uacpg_lic_error'] ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( wp_unslash( $_GET['uacpg_lic_error'] ) ); ?></p></div>
			<?php endif; ?>

			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings&tab=general' ) ); ?>" class="nav-tab <?php echo 'general' === $tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Загальні налаштування', 'ua-category-posts-grid' ); ?>
				</a>
				<?php if ( ! $is_wporg ) : ?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings&tab=license' ) ); ?>" class="nav-tab <?php echo 'license' === $tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Freemius Pro (Без SDK)', 'ua-category-posts-grid' ); ?>
					</a>
				<?php endif; ?>
			</h2>

			<?php if ( 'license' === $tab && ! $is_wporg ) : ?>
				<div class="uacpg-settings-card" style="max-width:780px;background:#fff;border:1px solid #dcdcde;padding:24px;margin-top:20px;">
					<h2><?php esc_html_e( 'Підключення до Freemius по посиланню (без SDK)', 'ua-category-posts-grid' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Плагін не містить важкого Freemius SDK. Покупка відбувається за прямим посиланням Freemius Checkout, а активація ключа — легким REST-запитом або переходом за посиланням активації.', 'ua-category-posts-grid' ); ?>
					</p>

					<p style="margin:16px 0;">
						<strong><?php esc_html_e( 'Статус Pro:', 'ua-category-posts-grid' ); ?></strong>
						<?php if ( $is_pro ) : ?>
							<span style="color:#059669;font-weight:600;"><?php esc_html_e( 'Активно', 'ua-category-posts-grid' ); ?></span>
							<?php if ( ! empty( $license_data['activated_at'] ) ) : ?>
								<small>(<?php echo esc_html( $license_data['activated_at'] ); ?>)</small>
							<?php endif; ?>
						<?php else : ?>
							<span style="color:#6b7280;"><?php esc_html_e( 'Базова версія (Free)', 'ua-category-posts-grid' ); ?></span>
						<?php endif; ?>
					</p>

					<div style="margin:16px 0 24px 0;padding:16px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:4px;">
						<p style="margin-top:0;"><strong><?php esc_html_e( 'Крок 1. Оформлення Pro через посилання Freemius', 'ua-category-posts-grid' ); ?></strong></p>
						<a href="<?php echo esc_url( $checkout_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
							<?php esc_html_e( 'Придбати / Активувати Pro у Freemius →', 'ua-category-posts-grid' ); ?>
						</a>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'uacpg_license_nonce' ); ?>
						<input type="hidden" name="action" value="uacpg_license_action" />
						<table class="form-table">
							<tr>
								<th><label for="uacpg_lic_key"><?php esc_html_e( 'Ліцензійний ключ Freemius', 'ua-category-posts-grid' ); ?></label></th>
								<td>
									<input type="text" name="license_key" id="uacpg_lic_key" value="<?php echo esc_attr( $license_data['license_key'] ?? '' ); ?>" class="regular-text" placeholder="sk_xxxxxxxxxxxxxxxxxxxxxxxx" <?php readonly( $is_pro ); ?> />
									<?php if ( $is_pro ) : ?>
										<button type="submit" name="lic_submit" value="deactivate" class="button button-secondary"><?php esc_html_e( 'Деактивувати', 'ua-category-posts-grid' ); ?></button>
									<?php else : ?>
										<button type="submit" name="lic_submit" value="activate" class="button button-primary"><?php esc_html_e( 'Активувати Pro', 'ua-category-posts-grid' ); ?></button>
									<?php endif; ?>
								</td>
							</tr>
						</table>
					</form>

					<hr />
					<h3><?php esc_html_e( 'Активація по прямому посиланню (для автоматичного редіректу після оплати)', 'ua-category-posts-grid' ); ?></h3>
					<p class="description">
						<?php esc_html_e( 'Ви можете сформувати посилання швидкої активації для клієнта чи власних сайтів:', 'ua-category-posts-grid' ); ?>
					</p>
					<code style="display:block;padding:10px;background:#f3f4f6;margin-top:6px;word-break:break-all;">
						<?php
						echo esc_html(
							wp_nonce_url(
								admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings&uacpg_activate_key=YOUR_FREEMIUS_KEY' ),
								'uacpg_link_activate'
							)
						);
						?>
					</code>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:780px;margin-top:20px;">
					<?php wp_nonce_field( 'uacpg_global_settings_nonce' ); ?>
					<input type="hidden" name="action" value="uacpg_save_global_settings" />

					<table class="form-table">
						<tr>
							<th><label for="uacpg_default_placeholder"><?php esc_html_e( 'Глобальна заглушка зображення', 'ua-category-posts-grid' ); ?></label></th>
							<td>
								<input type="url" name="global[default_placeholder]" id="uacpg_default_placeholder" value="<?php echo esc_attr( $settings['default_placeholder'] ?? '' ); ?>" class="regular-text" />
								<button type="button" class="button uacpg-media-btn" data-target="#uacpg_default_placeholder"><?php esc_html_e( 'Обрати з медіатеки', 'ua-category-posts-grid' ); ?></button>
							</td>
						</tr>

						<tr>
							<th><label for="uacpg_cache_ttl"><?php esc_html_e( 'Кешування запитів і HTML', 'ua-category-posts-grid' ); ?></label></th>
							<td>
								<select name="global[cache_ttl]" id="uacpg_cache_ttl">
									<option value="0" <?php selected( absint( $settings['cache_ttl'] ?? 0 ), 0 ); ?>><?php esc_html_e( 'Вимкнено', 'ua-category-posts-grid' ); ?></option>
									<option value="300" <?php selected( absint( $settings['cache_ttl'] ?? 0 ), 300 ); ?>><?php esc_html_e( '5 хвилин', 'ua-category-posts-grid' ); ?></option>
									<option value="3600" <?php selected( absint( $settings['cache_ttl'] ?? 0 ), 3600 ); ?>><?php esc_html_e( '1 година', 'ua-category-posts-grid' ); ?></option>
								</select>
							</td>
						</tr>

						<?php if ( ! $is_wporg ) : ?>
							<tr>
								<th><label for="uacpg_fs_product_id"><?php esc_html_e( 'Freemius Product ID', 'ua-category-posts-grid' ); ?></label></th>
								<td>
									<input type="text" name="global[freemius_product_id]" id="uacpg_fs_product_id" value="<?php echo esc_attr( $settings['freemius_product_id'] ?? '' ); ?>" class="regular-text" placeholder="12345" />
								</td>
							</tr>
							<tr>
								<th><label for="uacpg_fs_plan_id"><?php esc_html_e( 'Freemius Plan ID', 'ua-category-posts-grid' ); ?></label></th>
								<td>
									<input type="text" name="global[freemius_plan_id]" id="uacpg_fs_plan_id" value="<?php echo esc_attr( $settings['freemius_plan_id'] ?? '' ); ?>" class="regular-text" placeholder="67890" />
								</td>
							</tr>
							<tr>
								<th><label for="uacpg_fs_checkout"><?php esc_html_e( 'Власне посилання Freemius Checkout', 'ua-category-posts-grid' ); ?></label></th>
								<td>
									<input type="url" name="global[freemius_checkout]" id="uacpg_fs_checkout" value="<?php echo esc_attr( $settings['freemius_checkout'] ?? '' ); ?>" class="regular-text" placeholder="https://checkout.freemius.com/plugin/..." />
									<p class="description"><?php esc_html_e( 'Якщо вказано, кнопка «Активувати Pro» відкриватиме це посилання напряму.', 'ua-category-posts-grid' ); ?></p>
								</td>
							</tr>
						<?php else : ?>
							<tr>
								<th><?php esc_html_e( 'Pro версія', 'ua-category-posts-grid' ); ?></th>
								<td>
									<a href="<?php echo esc_url( $checkout_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
										<?php esc_html_e( 'Дізнатися про Pro можливості', 'ua-category-posts-grid' ); ?>
									</a>
								</td>
							</tr>
						<?php endif; ?>

						<tr>
							<th><?php esc_html_e( 'Видалення даних', 'ua-category-posts-grid' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="global[delete_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?> />
									<?php esc_html_e( 'Видалити всі створені сітки та налаштування при повному видаленні плагіна', 'ua-category-posts-grid' ); ?>
								</label>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Зберегти налаштування', 'ua-category-posts-grid' ) ); ?>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
					<?php wp_nonce_field( 'uacpg_flush_cache_nonce' ); ?>
					<input type="hidden" name="action" value="uacpg_flush_cache" />
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'Очистити кеш сіток зараз', 'ua-category-posts-grid' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function save_global_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Недостатньо прав.', 'ua-category-posts-grid' ) );
		}
		check_admin_referer( 'uacpg_global_settings_nonce' );

		$raw = isset( $_POST['global'] ) && is_array( $_POST['global'] ) ? wp_unslash( $_POST['global'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$old = get_option( 'uacpg_global_settings', array() );

		$clean = array(
			'default_placeholder' => esc_url_raw( $raw['default_placeholder'] ?? '' ),
			'cache_ttl'           => absint( $raw['cache_ttl'] ?? 0 ),
			'delete_on_uninstall' => ! empty( $raw['delete_on_uninstall'] ) ? 1 : 0,
			'freemius_product_id' => sanitize_text_field( $raw['freemius_product_id'] ?? ( $old['freemius_product_id'] ?? '' ) ),
			'freemius_plan_id'    => sanitize_text_field( $raw['freemius_plan_id'] ?? ( $old['freemius_plan_id'] ?? '' ) ),
			'freemius_checkout'   => esc_url_raw( $raw['freemius_checkout'] ?? ( $old['freemius_checkout'] ?? '' ) ),
		);

		update_option( 'uacpg_global_settings', $clean );
		UACPG_Query::flush_all_cache();

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings&tab=general&uacpg_saved=1' ) );
		exit;
	}

	public static function handle_flush_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Недостатньо прав.', 'ua-category-posts-grid' ) );
		}
		check_admin_referer( 'uacpg_flush_cache_nonce' );

		UACPG_Query::flush_all_cache();
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings&tab=general&uacpg_flushed=1' ) );
		exit;
	}

	public static function handle_license_action() {
		if ( ! current_user_can( 'manage_options' ) || 'wporg' === UACPG_EDITION ) {
			wp_die( esc_html__( 'Недостатньо прав.', 'ua-category-posts-grid' ) );
		}
		check_admin_referer( 'uacpg_license_nonce' );

		$action = sanitize_key( $_POST['lic_submit'] ?? 'activate' );
		$base   = admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings&tab=license' );

		if ( 'deactivate' === $action ) {
			UACPG_License::deactivate_license();
			wp_safe_redirect( add_query_arg( 'uacpg_lic_deactivated', '1', $base ) );
			exit;
		}

		$key    = sanitize_text_field( wp_unslash( $_POST['license_key'] ?? '' ) );
		$result = UACPG_License::activate_license( $key );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'uacpg_lic_error', rawurlencode( $result->get_error_message() ), $base ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'uacpg_lic_activated', '1', $base ) );
		exit;
	}
}
