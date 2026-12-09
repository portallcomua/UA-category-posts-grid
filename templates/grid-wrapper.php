<?php
/**
 * Template for grid wrapper, section header, cards container, and View All button.
 *
 * Available variables:
 * @var int    $grid_id
 * @var array  $settings
 * @var string $dom_id
 * @var string $cards_html
 * @var string $view_all_url
 * @var bool   $has_more
 * @var array  $loaded_ids
 * @var int    $total_found
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wrapper_classes = array(
	'uacpg-wrapper',
	'uacpg-layout-' . sanitize_html_class( $settings['card_layout'] ?? 'vertical' ),
	'uacpg-shadow-' . sanitize_html_class( $settings['card_shadow'] ?? 'soft' ),
);

if ( ! empty( $settings['use_theme_styles'] ) ) {
	$wrapper_classes[] = 'uacpg-theme-inherit';
}

if ( ! empty( $settings['custom_class'] ) ) {
	$wrapper_classes[] = $settings['custom_class'];
}

$inline_vars       = UACPG_Renderer::build_inline_vars( $settings );
$show_view_all     = ! empty( $settings['show_view_all'] );
$view_all_action   = $settings['view_all_action'] ?? 'self';
$view_all_position = $settings['view_all_position'] ?? 'bottom';
$view_all_align    = $settings['view_all_align'] ?? 'center';
$view_all_text     = $settings['view_all_text'] ?? __( 'Дивитись всі', 'ua-category-posts-grid' );
$show_header_row   = ! empty( $settings['section_title_show'] ) && ! empty( $settings['section_title'] );
$show_btn_in_head  = $show_view_all && 'header' === $view_all_position && ! in_array( $view_all_action, array( 'ajax', 'pagination' ), true );
$show_btn_bottom   = $show_view_all && 'pagination' !== $view_all_action && ( 'bottom' === $view_all_position || 'ajax' === $view_all_action );
$title_tag         = $settings['section_title_tag'] ?? 'h2';
?>
<section
	id="<?php echo esc_attr( $dom_id ); ?>"
	class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>"
	style="<?php echo esc_attr( $inline_vars ); ?>"
	data-grid-id="<?php echo esc_attr( $grid_id ); ?>"
	data-initial-count="<?php echo esc_attr( count( $loaded_ids ) ); ?>"
	data-offset="<?php echo esc_attr( count( $loaded_ids ) ); ?>"
	data-loaded-ids="<?php echo esc_attr( implode( ',', $loaded_ids ) ); ?>"
	data-end-behavior="<?php echo esc_attr( $settings['ajax_end_behavior'] ?? 'hide' ); ?>"
	data-end-text="<?php echo esc_attr( $settings['ajax_end_text'] ?? '' ); ?>"
	data-allow-collapse="<?php echo esc_attr( ! empty( $settings['ajax_allow_collapse'] ) ? '1' : '0' ); ?>"
	data-collapse-text="<?php echo esc_attr( $settings['ajax_collapse_text'] ?? __( 'Згорнути', 'ua-category-posts-grid' ) ); ?>"
>
	<?php if ( $show_header_row || $show_btn_in_head ) : ?>
		<div class="uacpg-section-header">
			<?php if ( $show_header_row ) : ?>
				<<?php echo esc_attr( $title_tag ); ?> class="uacpg-section-title">
					<?php echo esc_html( $settings['section_title'] ); ?>
				</<?php echo esc_attr( $title_tag ); ?>>
			<?php endif; ?>

			<?php if ( $show_btn_in_head ) : ?>
				<a
					href="<?php echo esc_url( $view_all_url ); ?>"
					class="uacpg-view-all-btn uacpg-view-all-header-link"
					<?php if ( '_blank' === $view_all_action ) : ?>
						target="_blank" rel="noopener noreferrer"
					<?php endif; ?>
				>
					<?php echo esc_html( $view_all_text ); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="uacpg-grid" aria-live="polite">
		<?php echo $cards_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside card-item.php ?>
	</div>

	<?php if ( ! empty( $pagination_html ) ) : ?>
		<nav class="uacpg-pagination" aria-label="<?php esc_attr_e( 'Навігація сторінками записів', 'ua-category-posts-grid' ); ?>">
			<?php echo wp_kses_post( $pagination_html ); ?>
		</nav>
	<?php endif; ?>

	<?php if ( $show_btn_bottom ) : ?>
		<?php if ( 'ajax' === $view_all_action ) : ?>
			<?php if ( $has_more && $grid_id > 0 ) : ?>
				<div class="uacpg-view-all-wrap uacpg-align-<?php echo esc_attr( $view_all_align ); ?>">
					<button
						type="button"
						class="uacpg-view-all-btn uacpg-ajax-load-btn"
						data-default-text="<?php echo esc_attr( $view_all_text ); ?>"
						data-loading-text="<?php echo esc_attr( $settings['ajax_loading_text'] ?? __( 'Завантаження...', 'ua-category-posts-grid' ) ); ?>"
					>
						<span class="uacpg-btn-label"><?php echo esc_html( $view_all_text ); ?></span>
						<span class="uacpg-btn-spinner" aria-hidden="true"></span>
					</button>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<div class="uacpg-view-all-wrap uacpg-align-<?php echo esc_attr( $view_all_align ); ?>">
				<a
					href="<?php echo esc_url( $view_all_url ); ?>"
					class="uacpg-view-all-btn"
					<?php if ( '_blank' === $view_all_action ) : ?>
						target="_blank" rel="noopener noreferrer"
					<?php endif; ?>
				>
					<?php echo esc_html( $view_all_text ); ?>
				</a>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
