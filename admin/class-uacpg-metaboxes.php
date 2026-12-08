<?php
/**
 * Tabbed preset configuration metaboxes and admin live preview.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Metaboxes {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_metaboxes' ) );
		add_action( 'save_post_' . UACPG_CPT::POST_TYPE, array( __CLASS__, 'save_metabox' ) );
		add_action( 'wp_ajax_uacpg_admin_preview', array( __CLASS__, 'handle_live_preview' ) );
	}

	public static function register_metaboxes() {
		add_meta_box(
			'uacpg_builder_box',
			__( 'Конструктор варіанта виводу', 'ua-category-posts-grid' ),
			array( __CLASS__, 'render_builder_metabox' ),
			UACPG_CPT::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'uacpg_shortcode_box',
			__( 'Шорткод варіанта', 'ua-category-posts-grid' ),
			array( __CLASS__, 'render_shortcode_metabox' ),
			UACPG_CPT::POST_TYPE,
			'side',
			'high'
		);

		add_meta_box(
			'uacpg_preview_box',
			__( 'Попередній перегляд сітки', 'ua-category-posts-grid' ),
			array( __CLASS__, 'render_preview_metabox' ),
			UACPG_CPT::POST_TYPE,
			'normal',
			'default'
		);
	}

	public static function render_shortcode_metabox( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p class="description">' . esc_html__( 'Збережіть варіант виводу, щоб отримати персональний шорткод.', 'ua-category-posts-grid' ) . '</p>';
			return;
		}
		$shortcode = sprintf( '[ua_posts_grid id="%d"]', $post->ID );
		?>
		<div class="uacpg-side-shortcode">
			<p><?php esc_html_e( 'Вставте цей шорткод на сторінку, у запис або віджет:', 'ua-category-posts-grid' ); ?></p>
			<input type="text" readonly value="<?php echo esc_attr( $shortcode ); ?>" class="widefat uacpg-shortcode-input" onclick="this.select();" />
			<button type="button" class="button button-primary uacpg-copy-btn" style="margin-top:8px;width:100%;" data-copy="<?php echo esc_attr( $shortcode ); ?>">
				<?php esc_html_e( 'Копіювати шорткод', 'ua-category-posts-grid' ); ?>
			</button>
			<p class="description" style="margin-top:10px;">
				<?php esc_html_e( 'Також можна перевизначати параметри прямо в шорткоді, напр.:', 'ua-category-posts-grid' ); ?>
				<code>[ua_posts_grid id="<?php echo esc_html( $post->ID ); ?>" cols="4"]</code>
			</p>
		</div>
		<?php
	}

	public static function render_preview_metabox( $post ) {
		?>
		<div class="uacpg-preview-toolbar">
			<button type="button" class="button button-secondary" id="uacpg-refresh-preview">
				<?php esc_html_e( 'Оновити попередній перегляд', 'ua-category-posts-grid' ); ?>
			</button>
			<span class="description"><?php esc_html_e( 'Відображає поточні налаштування форми на реальних записах сайту.', 'ua-category-posts-grid' ); ?></span>
		</div>
		<div id="uacpg-live-preview-area" class="uacpg-live-preview-area">
			<?php
			if ( 'auto-draft' !== $post->post_status ) {
				echo UACPG_Renderer::render_grid( $post->ID, array(), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo '<p class="description">' . esc_html__( 'Натисніть «Оновити попередній перегляд», щоб побачити сітку.', 'ua-category-posts-grid' ) . '</p>';
			}
			?>
		</div>
		<?php
	}

	public static function render_builder_metabox( $post ) {
		wp_nonce_field( 'uacpg_save_grid', 'uacpg_nonce' );
		$s          = UACPG_CPT::get_settings( $post->ID );
		$categories = get_categories( array( 'hide_empty' => false ) );
		$img_sizes  = get_intermediate_image_sizes();
		$img_sizes[] = 'full';
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		?>
		<div class="uacpg-builder" id="uacpg-builder">
			<nav class="uacpg-tabs-nav" role="tablist">
				<button type="button" class="uacpg-tab-btn is-active" data-tab="query"><?php esc_html_e( '1. Запит і категорії', 'ua-category-posts-grid' ); ?></button>
				<button type="button" class="uacpg-tab-btn" data-tab="layout"><?php esc_html_e( '2. Сітка і макет', 'ua-category-posts-grid' ); ?></button>
				<button type="button" class="uacpg-tab-btn" data-tab="card"><?php esc_html_e( '3. Елементи картки', 'ua-category-posts-grid' ); ?></button>
				<button type="button" class="uacpg-tab-btn" data-tab="viewall"><?php esc_html_e( '4. Кнопка «Дивитись всі»', 'ua-category-posts-grid' ); ?></button>
				<button type="button" class="uacpg-tab-btn" data-tab="styles"><?php esc_html_e( '5. Стилі та кольори', 'ua-category-posts-grid' ); ?></button>
			</nav>

			<!-- TAB 1: QUERY -->
			<div class="uacpg-tab-panel is-active" data-panel="query">
				<table class="form-table uacpg-form-table">
					<tr>
						<th><label for="uacpg_post_type"><?php esc_html_e( 'Тип записів', 'ua-category-posts-grid' ); ?></label></th>
						<td>
							<select name="uacpg[post_type]" id="uacpg_post_type">
								<?php foreach ( $post_types as $pt ) : ?>
									<?php $disabled = ( 'post' !== $pt->name && ! uacpg_is_pro() ); ?>
									<option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $s['post_type'], $pt->name ); ?> <?php disabled( $disabled ); ?>>
										<?php echo esc_html( $pt->labels->singular_name . ( $disabled ? ' (Pro)' : '' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<?php if ( ! uacpg_is_pro() && 'wporg' !== UACPG_EDITION ) : ?>
								<p class="description">
									<a href="<?php echo esc_url( UACPG_License::get_checkout_url() ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Підключіть Pro по посиланню для вибору Custom Post Types.', 'ua-category-posts-grid' ); ?>
									</a>
								</p>
							<?php endif; ?>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Категорії для виводу', 'ua-category-posts-grid' ); ?></th>
						<td>
							<input type="search" class="regular-text uacpg-cat-search" placeholder="<?php esc_attr_e( 'Пошук категорії...', 'ua-category-posts-grid' ); ?>" style="margin-bottom:8px;" />
							<div class="uacpg-cat-checklist">
								<?php foreach ( $categories as $cat ) : ?>
									<label class="uacpg-cat-item" data-name="<?php echo esc_attr( mb_strtolower( $cat->name ) ); ?>">
										<input type="checkbox" name="uacpg[categories][]" value="<?php echo esc_attr( $cat->term_id ); ?>" <?php checked( in_array( (int) $cat->term_id, array_map( 'intval', $s['categories'] ), true ) ); ?> />
										<span><?php echo esc_html( $cat->name ); ?></span>
										<small>(ID: <?php echo esc_html( $cat->term_id ); ?>, зап.: <?php echo esc_html( $cat->count ); ?>)</small>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="description"><?php esc_html_e( 'Якщо не обрано жодної категорії — виводяться записи з усіх категорій.', 'ua-category-posts-grid' ); ?></p>
							<label style="display:inline-block;margin-top:8px;">
								<input type="checkbox" name="uacpg[include_children]" value="1" <?php checked( $s['include_children'], 1 ); ?> />
								<?php esc_html_e( 'Включати записи з дочірніх категорій', 'ua-category-posts-grid' ); ?>
							</label>
							<div style="margin-top:8px;">
								<label for="uacpg_tax_relation"><?php esc_html_e( 'Умова вибору категорій:', 'ua-category-posts-grid' ); ?></label>
								<select name="uacpg[tax_relation]" id="uacpg_tax_relation">
									<option value="IN" <?php selected( $s['tax_relation'], 'IN' ); ?>><?php esc_html_e( 'Будь-яка з обраних (OR)', 'ua-category-posts-grid' ); ?></option>
									<option value="AND" <?php selected( $s['tax_relation'], 'AND' ); ?>><?php esc_html_e( 'Усі обрані одночасно (AND)', 'ua-category-posts-grid' ); ?></option>
								</select>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Режим кількості записів', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label style="margin-right:16px;">
								<input type="radio" name="uacpg[count_mode]" value="grid" <?php checked( $s['count_mode'], 'grid' ); ?> class="uacpg-count-mode-radio" />
								<?php esc_html_e( 'За сіткою (Стовпці × Рядки)', 'ua-category-posts-grid' ); ?>
							</label>
							<label>
								<input type="radio" name="uacpg[count_mode]" value="exact" <?php checked( $s['count_mode'], 'exact' ); ?> class="uacpg-count-mode-radio" />
								<?php esc_html_e( 'Точна кількість записів', 'ua-category-posts-grid' ); ?>
							</label>

							<div class="uacpg-inline-fields" style="margin-top:10px;">
								<label class="uacpg-only-grid">
									<?php esc_html_e( 'Кількість рядків:', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[rows]" min="1" max="20" value="<?php echo esc_attr( $s['rows'] ); ?>" class="small-text" />
								</label>
								<label class="uacpg-only-exact">
									<?php esc_html_e( 'Загальна к-сть записів:', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[posts_count]" min="1" max="100" value="<?php echo esc_attr( $s['posts_count'] ); ?>" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Пропустити перших (Offset):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[offset]" min="0" max="100" value="<?php echo esc_attr( $s['offset'] ); ?>" class="small-text" />
								</label>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Сортування', 'ua-category-posts-grid' ); ?></th>
						<td>
							<select name="uacpg[orderby]">
								<option value="date" <?php selected( $s['orderby'], 'date' ); ?>><?php esc_html_e( 'Дата публікації', 'ua-category-posts-grid' ); ?></option>
								<option value="modified" <?php selected( $s['orderby'], 'modified' ); ?>><?php esc_html_e( 'Дата оновлення', 'ua-category-posts-grid' ); ?></option>
								<option value="title" <?php selected( $s['orderby'], 'title' ); ?>><?php esc_html_e( 'Заголовок', 'ua-category-posts-grid' ); ?></option>
								<option value="comment_count" <?php selected( $s['orderby'], 'comment_count' ); ?>><?php esc_html_e( 'Кількість коментарів', 'ua-category-posts-grid' ); ?></option>
								<option value="rand" <?php selected( $s['orderby'], 'rand' ); ?>><?php esc_html_e( 'Випадковий порядок', 'ua-category-posts-grid' ); ?></option>
								<option value="ID" <?php selected( $s['orderby'], 'ID' ); ?>><?php esc_html_e( 'ID запису', 'ua-category-posts-grid' ); ?></option>
							</select>
							<select name="uacpg[order]">
								<option value="DESC" <?php selected( $s['order'], 'DESC' ); ?>><?php esc_html_e( 'За спаданням (новіші спочатку)', 'ua-category-posts-grid' ); ?></option>
								<option value="ASC" <?php selected( $s['order'], 'ASC' ); ?>><?php esc_html_e( 'За зростанням (старіші спочатку)', 'ua-category-posts-grid' ); ?></option>
							</select>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Виключення та фільтри', 'ua-category-posts-grid' ); ?></th>
						<td>
							<p>
								<label>
									<input type="checkbox" name="uacpg[ignore_sticky]" value="1" <?php checked( $s['ignore_sticky'], 1 ); ?> />
									<?php esc_html_e( 'Ігнорувати закріплені записи (Sticky posts)', 'ua-category-posts-grid' ); ?>
								</label>
							</p>
							<p>
								<label>
									<input type="checkbox" name="uacpg[exclude_current]" value="1" <?php checked( $s['exclude_current'], 1 ); ?> />
									<?php esc_html_e( 'Виключати поточний відкритий запис (для блоку «Читайте також»)', 'ua-category-posts-grid' ); ?>
								</label>
							</p>
							<p>
								<label for="uacpg_exclude_posts"><?php esc_html_e( 'Виключити ID записів (через кому):', 'ua-category-posts-grid' ); ?></label><br />
								<input type="text" name="uacpg[exclude_posts]" id="uacpg_exclude_posts" value="<?php echo esc_attr( $s['exclude_posts'] ); ?>" class="regular-text" placeholder="12, 45, 98" />
							</p>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Якщо записів не знайдено', 'ua-category-posts-grid' ); ?></th>
						<td>
							<select name="uacpg[empty_behavior]">
								<option value="message" <?php selected( $s['empty_behavior'], 'message' ); ?>><?php esc_html_e( 'Показати текстове повідомлення', 'ua-category-posts-grid' ); ?></option>
								<option value="hide" <?php selected( $s['empty_behavior'], 'hide' ); ?>><?php esc_html_e( 'Приховати весь блок', 'ua-category-posts-grid' ); ?></option>
							</select>
							<input type="text" name="uacpg[empty_text]" value="<?php echo esc_attr( $s['empty_text'] ); ?>" class="regular-text" style="margin-top:6px;display:block;" />
						</td>
					</tr>
				</table>
			</div>

			<!-- TAB 2: LAYOUT -->
			<div class="uacpg-tab-panel" data-panel="layout">
				<table class="form-table uacpg-form-table">
					<tr>
						<th><?php esc_html_e( 'Кількість стовпців (адаптивність)', 'ua-category-posts-grid' ); ?></th>
						<td>
							<div class="uacpg-inline-fields">
								<label>
									<?php esc_html_e( 'Десктоп (>992px):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[cols_desktop]" min="1" max="6" value="<?php echo esc_attr( $s['cols_desktop'] ); ?>" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Планшет (≤992px):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[cols_tablet]" min="1" max="4" value="<?php echo esc_attr( $s['cols_tablet'] ); ?>" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Мобільний (≤600px):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[cols_mobile]" min="1" max="2" value="<?php echo esc_attr( $s['cols_mobile'] ); ?>" class="small-text" />
								</label>
							</div>
						</td>
					</tr>

					<tr>
						<th><label for="uacpg_gap"><?php esc_html_e( 'Відступ між картками (px)', 'ua-category-posts-grid' ); ?></label></th>
						<td><input type="number" name="uacpg[gap]" id="uacpg_gap" min="0" max="80" value="<?php echo esc_attr( $s['gap'] ); ?>" class="small-text" /> px</td>
					</tr>

					<tr>
						<th><label for="uacpg_card_layout"><?php esc_html_e( 'Макет картки', 'ua-category-posts-grid' ); ?></label></th>
						<td>
							<select name="uacpg[card_layout]" id="uacpg_card_layout">
								<option value="vertical" <?php selected( $s['card_layout'], 'vertical' ); ?>><?php esc_html_e( 'Вертикальна (фото зверху, текст знизу)', 'ua-category-posts-grid' ); ?></option>
								<option value="horizontal" <?php selected( $s['card_layout'], 'horizontal' ); ?>><?php esc_html_e( 'Горизонтальна (фото зліва, текст справа)', 'ua-category-posts-grid' ); ?></option>
								<option value="overlay" <?php selected( $s['card_layout'], 'overlay' ); ?>><?php esc_html_e( 'Оверлей (текст поверх фото)', 'ua-category-posts-grid' ); ?></option>
							</select>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Заголовок секції над сіткою', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="uacpg[section_title_show]" value="1" <?php checked( $s['section_title_show'], 1 ); ?> />
								<?php esc_html_e( 'Показувати заголовок над сіткою', 'ua-category-posts-grid' ); ?>
							</label>
							<div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
								<input type="text" name="uacpg[section_title]" value="<?php echo esc_attr( $s['section_title'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Напр.: Останні новини', 'ua-category-posts-grid' ); ?>" />
								<select name="uacpg[section_title_tag]">
									<?php foreach ( array( 'h2', 'h3', 'h4', 'div', 'p' ) as $tag ) : ?>
										<option value="<?php echo esc_attr( $tag ); ?>" <?php selected( $s['section_title_tag'], $tag ); ?>>&lt;<?php echo esc_html( $tag ); ?>&gt;</option>
									<?php endforeach; ?>
								</select>
							</div>
						</td>
					</tr>
				</table>
			</div>

			<!-- TAB 3: CARD CONTENT -->
			<div class="uacpg-tab-panel" data-panel="card">
				<table class="form-table uacpg-form-table">
					<tr>
						<th><?php esc_html_e( 'Основне фото', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label><input type="checkbox" name="uacpg[show_thumb]" value="1" <?php checked( $s['show_thumb'], 1 ); ?> /> <?php esc_html_e( 'Відображати основне фото', 'ua-category-posts-grid' ); ?></label>
							<div class="uacpg-subgrid">
								<label>
									<?php esc_html_e( 'Розмір WP:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[thumb_size]">
										<?php foreach ( $img_sizes as $sz ) : ?>
											<option value="<?php echo esc_attr( $sz ); ?>" <?php selected( $s['thumb_size'], $sz ); ?>><?php echo esc_html( $sz ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Пропорції:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[thumb_ratio]">
										<option value="16/9" <?php selected( $s['thumb_ratio'], '16/9' ); ?>>16:9</option>
										<option value="4/3" <?php selected( $s['thumb_ratio'], '4/3' ); ?>>4:3</option>
										<option value="3/2" <?php selected( $s['thumb_ratio'], '3/2' ); ?>>3:2</option>
										<option value="1/1" <?php selected( $s['thumb_ratio'], '1/1' ); ?>>1:1 (Квадрат)</option>
										<option value="fixed" <?php selected( $s['thumb_ratio'], 'fixed' ); ?>><?php esc_html_e( 'Фіксована висота (px)', 'ua-category-posts-grid' ); ?></option>
										<option value="auto" <?php selected( $s['thumb_ratio'], 'auto' ); ?>><?php esc_html_e( 'Авто', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Висота (для Fixed):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[thumb_height]" min="60" max="800" value="<?php echo esc_attr( $s['thumb_height'] ); ?>" class="small-text" /> px
								</label>
								<label>
									<?php esc_html_e( 'Режим:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[thumb_fit]">
										<option value="cover" <?php selected( $s['thumb_fit'], 'cover' ); ?>>Cover</option>
										<option value="contain" <?php selected( $s['thumb_fit'], 'contain' ); ?>>Contain</option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Якщо фото відсутнє:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[thumb_fallback]">
										<option value="hide" <?php selected( $s['thumb_fallback'], 'hide' ); ?>><?php esc_html_e( 'Приховати блок фото', 'ua-category-posts-grid' ); ?></option>
										<option value="placeholder" <?php selected( $s['thumb_fallback'], 'placeholder' ); ?>><?php esc_html_e( 'Показати заглушку', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
							</div>
							<div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
								<input type="url" name="uacpg[thumb_placeholder_url]" id="uacpg_thumb_placeholder_url" value="<?php echo esc_attr( $s['thumb_placeholder_url'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'URL заглушки (опційно)', 'ua-category-posts-grid' ); ?>" />
								<button type="button" class="button uacpg-media-btn" data-target="#uacpg_thumb_placeholder_url"><?php esc_html_e( 'Обрати з медіатеки', 'ua-category-posts-grid' ); ?></button>
								<label><input type="checkbox" name="uacpg[thumb_link]" value="1" <?php checked( $s['thumb_link'], 1 ); ?> /> <?php esc_html_e( 'Фото є посиланням', 'ua-category-posts-grid' ); ?></label>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Заголовок', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label><input type="checkbox" name="uacpg[show_title]" value="1" <?php checked( $s['show_title'], 1 ); ?> /> <?php esc_html_e( 'Відображати заголовок', 'ua-category-posts-grid' ); ?></label>
							<div class="uacpg-subgrid">
								<label>
									<?php esc_html_e( 'HTML-тег:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[title_tag]">
										<?php foreach ( array( 'h2', 'h3', 'h4', 'div', 'p' ) as $tag ) : ?>
											<option value="<?php echo esc_attr( $tag ); ?>" <?php selected( $s['title_tag'], $tag ); ?>>&lt;<?php echo esc_html( $tag ); ?>&gt;</option>
										<?php endforeach; ?>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Обмеження рядків (0 = без):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[title_clamp]" min="0" max="5" value="<?php echo esc_attr( $s['title_clamp'] ); ?>" class="small-text" />
								</label>
								<label><input type="checkbox" name="uacpg[title_link]" value="1" <?php checked( $s['title_link'], 1 ); ?> /> <?php esc_html_e( 'Заголовок є посиланням', 'ua-category-posts-grid' ); ?></label>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Опис (уривок)', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label><input type="checkbox" name="uacpg[show_excerpt]" value="1" <?php checked( $s['show_excerpt'], 1 ); ?> /> <?php esc_html_e( 'Відображати опис', 'ua-category-posts-grid' ); ?></label>
							<div class="uacpg-subgrid">
								<label>
									<?php esc_html_e( 'Довжина:', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[excerpt_length]" min="0" max="2000" value="<?php echo esc_attr( $s['excerpt_length'] ); ?>" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Одиниця:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[excerpt_unit]">
										<option value="chars" <?php selected( $s['excerpt_unit'], 'chars' ); ?>><?php esc_html_e( 'Символів (UTF-8)', 'ua-category-posts-grid' ); ?></option>
										<option value="words" <?php selected( $s['excerpt_unit'], 'words' ); ?>><?php esc_html_e( 'Слів', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Джерело:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[excerpt_source]">
										<option value="auto" <?php selected( $s['excerpt_source'], 'auto' ); ?>><?php esc_html_e( 'Уривок або текст', 'ua-category-posts-grid' ); ?></option>
										<option value="content" <?php selected( $s['excerpt_source'], 'content' ); ?>><?php esc_html_e( 'Завжди з основного тексту', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Суфікс:', 'ua-category-posts-grid' ); ?>
									<input type="text" name="uacpg[excerpt_suffix]" value="<?php echo esc_attr( $s['excerpt_suffix'] ); ?>" class="small-text" />
								</label>
							</div>
							<label style="display:inline-block;margin-top:8px;">
								<input type="checkbox" name="uacpg[excerpt_whole_word]" value="1" <?php checked( $s['excerpt_whole_word'], 1 ); ?> />
								<?php esc_html_e( 'Не обрізати слово посередині', 'ua-category-posts-grid' ); ?>
							</label>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Мета-дані картки', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label style="margin-right:16px;"><input type="checkbox" name="uacpg[show_category_badge]" value="1" <?php checked( $s['show_category_badge'], 1 ); ?> /> <?php esc_html_e( 'Бейдж категорії', 'ua-category-posts-grid' ); ?></label>
							<label style="margin-right:16px;"><input type="checkbox" name="uacpg[show_date]" value="1" <?php checked( $s['show_date'], 1 ); ?> /> <?php esc_html_e( 'Дата публікації', 'ua-category-posts-grid' ); ?></label>
							<label><input type="checkbox" name="uacpg[show_author]" value="1" <?php checked( $s['show_author'], 1 ); ?> /> <?php esc_html_e( 'Автор', 'ua-category-posts-grid' ); ?></label>
							<div class="uacpg-subgrid">
								<label>
									<?php esc_html_e( 'Позиція бейджа:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[category_badge_pos]">
										<option value="above_title" <?php selected( $s['category_badge_pos'], 'above_title' ); ?>><?php esc_html_e( 'Над заголовком', 'ua-category-posts-grid' ); ?></option>
										<option value="over_thumb" <?php selected( $s['category_badge_pos'], 'over_thumb' ); ?>><?php esc_html_e( 'Поверх фото', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'К-сть категорій у бейджі:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[category_badge_mode]">
										<option value="first" <?php selected( $s['category_badge_mode'], 'first' ); ?>><?php esc_html_e( 'Тільки перша', 'ua-category-posts-grid' ); ?></option>
										<option value="all" <?php selected( $s['category_badge_mode'], 'all' ); ?>><?php esc_html_e( 'Всі', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Кнопка «Читати далі»', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label><input type="checkbox" name="uacpg[show_read_more]" value="1" <?php checked( $s['show_read_more'], 1 ); ?> /> <?php esc_html_e( 'Відображати кнопку', 'ua-category-posts-grid' ); ?></label>
							<div class="uacpg-subgrid">
								<label>
									<?php esc_html_e( 'Текст кнопки:', 'ua-category-posts-grid' ); ?>
									<input type="text" name="uacpg[read_more_text]" value="<?php echo esc_attr( $s['read_more_text'] ); ?>" class="regular-text" />
								</label>
								<label>
									<?php esc_html_e( 'Де відкривати:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[read_more_target]">
										<option value="_self" <?php selected( $s['read_more_target'], '_self' ); ?>><?php esc_html_e( 'У цьому ж вікні (_self)', 'ua-category-posts-grid' ); ?></option>
										<option value="_blank" <?php selected( $s['read_more_target'], '_blank' ); ?>><?php esc_html_e( 'У новому вікні (_blank)', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Вигляд:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[read_more_style]">
										<option value="filled" <?php selected( $s['read_more_style'], 'filled' ); ?>><?php esc_html_e( 'Заливка', 'ua-category-posts-grid' ); ?></option>
										<option value="outline" <?php selected( $s['read_more_style'], 'outline' ); ?>><?php esc_html_e( 'Контур (Outline)', 'ua-category-posts-grid' ); ?></option>
										<option value="link" <?php selected( $s['read_more_style'], 'link' ); ?>><?php esc_html_e( 'Текстове посилання', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
							</div>
							<label style="display:inline-block;margin-top:8px;">
								<input type="checkbox" name="uacpg[card_clickable]" value="1" <?php checked( $s['card_clickable'], 1 ); ?> />
								<?php esc_html_e( 'Зробити всю картку клікабельною', 'ua-category-posts-grid' ); ?>
							</label>
						</td>
					</tr>
				</table>
			</div>

			<!-- TAB 4: VIEW ALL BUTTON -->
			<div class="uacpg-tab-panel" data-panel="viewall">
				<table class="form-table uacpg-form-table">
					<tr>
						<th><?php esc_html_e( 'Загальна кнопка «Дивитись всі»', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="uacpg[show_view_all]" value="1" <?php checked( $s['show_view_all'], 1 ); ?> />
								<?php esc_html_e( 'Показувати загальну кнопку', 'ua-category-posts-grid' ); ?>
							</label>
						</td>
					</tr>

					<tr>
						<th><label for="uacpg_view_all_text"><?php esc_html_e( 'Назва кнопки', 'ua-category-posts-grid' ); ?></label></th>
						<td>
							<input type="text" name="uacpg[view_all_text]" id="uacpg_view_all_text" value="<?php echo esc_attr( $s['view_all_text'] ); ?>" class="regular-text" placeholder="Дивитись всі" />
						</td>
					</tr>

					<tr>
						<th><label for="uacpg_view_all_action"><?php esc_html_e( 'Дія при натисканні', 'ua-category-posts-grid' ); ?></label></th>
						<td>
							<select name="uacpg[view_all_action]" id="uacpg_view_all_action">
								<option value="self" <?php selected( $s['view_all_action'], 'self' ); ?>><?php esc_html_e( 'Відкрити посилання в цьому ж вікні (_self)', 'ua-category-posts-grid' ); ?></option>
								<option value="blank" <?php selected( $s['view_all_action'], 'blank' ); ?>><?php esc_html_e( 'Відкрити посилання в новому вікні (_blank)', 'ua-category-posts-grid' ); ?></option>
								<option value="ajax" <?php selected( $s['view_all_action'], 'ajax' ); ?>><?php esc_html_e( 'Розгортати записи AJAX-ом знизу (без перезавантаження)', 'ua-category-posts-grid' ); ?></option>
							</select>
						</td>
					</tr>

					<tr class="uacpg-viewall-link-row">
						<th><?php esc_html_e( 'Куди веде посилання', 'ua-category-posts-grid' ); ?></th>
						<td>
							<select name="uacpg[view_all_url_mode]" id="uacpg_view_all_url_mode">
								<option value="auto" <?php selected( $s['view_all_url_mode'], 'auto' ); ?>><?php esc_html_e( 'Автоматично (архів першої обраної категорії)', 'ua-category-posts-grid' ); ?></option>
								<option value="custom" <?php selected( $s['view_all_url_mode'], 'custom' ); ?>><?php esc_html_e( 'Власний URL', 'ua-category-posts-grid' ); ?></option>
							</select>
							<input type="url" name="uacpg[view_all_custom_url]" value="<?php echo esc_attr( $s['view_all_custom_url'] ); ?>" class="regular-text" style="margin-top:8px;display:block;" placeholder="https://site.com/category/news/" />
							<div class="uacpg-subgrid" style="margin-top:8px;">
								<label>
									<?php esc_html_e( 'Розташування:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[view_all_position]">
										<option value="bottom" <?php selected( $s['view_all_position'], 'bottom' ); ?>><?php esc_html_e( 'Під сіткою', 'ua-category-posts-grid' ); ?></option>
										<option value="header" <?php selected( $s['view_all_position'], 'header' ); ?>><?php esc_html_e( 'У шапці справа від заголовка', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
							</div>
						</td>
					</tr>

					<tr class="uacpg-viewall-ajax-row">
						<th><?php esc_html_e( 'Налаштування AJAX-розгортання', 'ua-category-posts-grid' ); ?></th>
						<td>
							<div class="uacpg-subgrid">
								<label>
									<?php esc_html_e( 'Режим підвантаження:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[ajax_load_mode]">
										<option value="batch" <?php selected( $s['ajax_load_mode'], 'batch' ); ?>><?php esc_html_e( 'Довантажувати порціями', 'ua-category-posts-grid' ); ?></option>
										<option value="all" <?php selected( $s['ajax_load_mode'], 'all' ); ?>><?php esc_html_e( 'Розгорнути всі решту одразу', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'К-сть записів за клік:', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[ajax_step]" min="1" max="50" value="<?php echo esc_attr( $s['ajax_step'] ); ?>" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Текст під час запиту:', 'ua-category-posts-grid' ); ?>
									<input type="text" name="uacpg[ajax_loading_text]" value="<?php echo esc_attr( $s['ajax_loading_text'] ); ?>" class="regular-text" />
								</label>
								<label>
									<?php esc_html_e( 'Коли записи закінчились:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[ajax_end_behavior]">
										<option value="hide" <?php selected( $s['ajax_end_behavior'], 'hide' ); ?>><?php esc_html_e( 'Приховати кнопку', 'ua-category-posts-grid' ); ?></option>
										<option value="message" <?php selected( $s['ajax_end_behavior'], 'message' ); ?>><?php esc_html_e( 'Показати повідомлення', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
								<label>
									<?php esc_html_e( 'Текст в кінці:', 'ua-category-posts-grid' ); ?>
									<input type="text" name="uacpg[ajax_end_text]" value="<?php echo esc_attr( $s['ajax_end_text'] ); ?>" class="regular-text" />
								</label>
							</div>
							<div style="margin-top:10px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
								<label>
									<input type="checkbox" name="uacpg[ajax_allow_collapse]" value="1" <?php checked( $s['ajax_allow_collapse'], 1 ); ?> />
									<?php esc_html_e( 'Дозволити кнопку «Згорнути» після розгортання', 'ua-category-posts-grid' ); ?>
								</label>
								<input type="text" name="uacpg[ajax_collapse_text]" value="<?php echo esc_attr( $s['ajax_collapse_text'] ); ?>" class="small-text" style="width:130px;" placeholder="Згорнути" />
							</div>
						</td>
					</tr>

					<tr>
						<th><label for="uacpg_view_all_align"><?php esc_html_e( 'Вирівнювання кнопки знизу', 'ua-category-posts-grid' ); ?></label></th>
						<td>
							<select name="uacpg[view_all_align]" id="uacpg_view_all_align">
								<option value="left" <?php selected( $s['view_all_align'], 'left' ); ?>><?php esc_html_e( 'Зліва', 'ua-category-posts-grid' ); ?></option>
								<option value="center" <?php selected( $s['view_all_align'], 'center' ); ?>><?php esc_html_e( 'По центру', 'ua-category-posts-grid' ); ?></option>
								<option value="right" <?php selected( $s['view_all_align'], 'right' ); ?>><?php esc_html_e( 'Справа', 'ua-category-posts-grid' ); ?></option>
								<option value="full" <?php selected( $s['view_all_align'], 'full' ); ?>><?php esc_html_e( 'На всю ширину', 'ua-category-posts-grid' ); ?></option>
							</select>
						</td>
					</tr>
				</table>
			</div>

			<!-- TAB 5: STYLING -->
			<div class="uacpg-tab-panel" data-panel="styles">
				<table class="form-table uacpg-form-table">
					<tr>
						<th><?php esc_html_e( 'Режим стилів', 'ua-category-posts-grid' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="uacpg[use_theme_styles]" value="1" <?php checked( $s['use_theme_styles'], 1 ); ?> />
								<?php esc_html_e( 'Успадковувати кольори активної теми (мінімальні стилі)', 'ua-category-posts-grid' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Кольори та заокруглення', 'ua-category-posts-grid' ); ?></th>
						<td>
							<div class="uacpg-color-grid">
								<label><?php esc_html_e( 'Фон картки', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[card_bg]" value="<?php echo esc_attr( $s['card_bg'] ); ?>" /></label>
								<label><?php esc_html_e( 'Рамка картки', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[card_border]" value="<?php echo esc_attr( $s['card_border'] ); ?>" /></label>
								<label><?php esc_html_e( 'Заголовок', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[title_color]" value="<?php echo esc_attr( $s['title_color'] ); ?>" /></label>
								<label><?php esc_html_e( 'Опис', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[excerpt_color]" value="<?php echo esc_attr( $s['excerpt_color'] ); ?>" /></label>
								<label><?php esc_html_e( 'Акцент (кнопки)', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[accent_color]" value="<?php echo esc_attr( $s['accent_color'] ); ?>" /></label>
								<label><?php esc_html_e( 'Акцент Hover', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[accent_hover]" value="<?php echo esc_attr( $s['accent_hover'] ); ?>" /></label>
								<label><?php esc_html_e( 'Текст кнопки', 'ua-category-posts-grid' ); ?><input type="color" name="uacpg[btn_text_color]" value="<?php echo esc_attr( $s['btn_text_color'] ); ?>" /></label>
							</div>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Радіус і тінь карток', 'ua-category-posts-grid' ); ?></th>
						<td>
							<div class="uacpg-inline-fields">
								<label>
									<?php esc_html_e( 'Радіус (px):', 'ua-category-posts-grid' ); ?>
									<input type="number" name="uacpg[card_radius]" min="0" max="40" value="<?php echo esc_attr( $s['card_radius'] ); ?>" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Тінь:', 'ua-category-posts-grid' ); ?>
									<select name="uacpg[card_shadow]">
										<option value="none" <?php selected( $s['card_shadow'], 'none' ); ?>><?php esc_html_e( 'Без тіні', 'ua-category-posts-grid' ); ?></option>
										<option value="soft" <?php selected( $s['card_shadow'], 'soft' ); ?>><?php esc_html_e( 'Легка', 'ua-category-posts-grid' ); ?></option>
										<option value="medium" <?php selected( $s['card_shadow'], 'medium' ); ?>><?php esc_html_e( 'Середня', 'ua-category-posts-grid' ); ?></option>
									</select>
								</label>
							</div>
						</td>
					</tr>
					<tr>
						<th><label for="uacpg_custom_class"><?php esc_html_e( 'Додатковий CSS-клас', 'ua-category-posts-grid' ); ?></label></th>
						<td>
							<input type="text" name="uacpg[custom_class]" id="uacpg_custom_class" value="<?php echo esc_attr( $s['custom_class'] ); ?>" class="regular-text" placeholder="my-news-grid" />
						</td>
					</tr>
				</table>
			</div>
		</div>
		<?php
	}

	public static function save_metabox( $post_id ) {
		if ( ! isset( $_POST['uacpg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uacpg_nonce'] ) ), 'uacpg_save_grid' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw   = isset( $_POST['uacpg'] ) && is_array( $_POST['uacpg'] ) ? wp_unslash( $_POST['uacpg'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean = UACPG_CPT::sanitize_settings( $raw );

		update_post_meta( $post_id, UACPG_CPT::META_KEY, $clean );
		UACPG_Query::flush_all_cache();
	}

	public static function handle_live_preview() {
		check_ajax_referer( 'uacpg_preview_nonce', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Недостатньо прав.', 'ua-category-posts-grid' ) ), 403 );
		}

		parse_str( wp_unslash( $_POST['form'] ?? '' ), $parsed ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw      = isset( $parsed['uacpg'] ) && is_array( $parsed['uacpg'] ) ? $parsed['uacpg'] : array();
		$settings = UACPG_CPT::sanitize_settings( $raw );
		$html     = UACPG_Renderer::render_grid( 0, $settings, true );

		wp_send_json_success( array( 'html' => $html ) );
	}
}
