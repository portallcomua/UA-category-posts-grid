<?php
/**
 * Template for a single post card inside the grid.
 * Can be overridden in theme: your-theme/ua-category-posts-grid/card-item.php
 *
 * Available variables:
 * @var WP_Post $post
 * @var int     $post_id
 * @var array   $settings
 * @var string  $permalink
 * @var string  $title
 * @var string  $target
 * @var string  $rel_attr
 * @var string  $excerpt
 * @var string  $placeholder_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_thumb      = has_post_thumbnail( $post_id );
$show_thumb     = ! empty( $settings['show_thumb'] ) && ( $has_thumb || 'placeholder' === ( $settings['thumb_fallback'] ?? 'hide' ) );
$ratio          = $settings['thumb_ratio'] ?? '16/9';
$thumb_classes  = array( 'uacpg-card-thumb' );
if ( 'fixed' === $ratio ) {
	$thumb_classes[] = 'uacpg-ratio-fixed';
} elseif ( 'auto' === $ratio ) {
	$thumb_classes[] = 'uacpg-ratio-auto';
} else {
	$thumb_classes[] = 'uacpg-ratio-aspect';
}

$categories     = ! empty( $settings['show_category_badge'] ) ? get_the_category( $post_id ) : array();
$badge_pos      = $settings['category_badge_pos'] ?? 'above_title';
$badge_mode     = $settings['category_badge_mode'] ?? 'first';
$card_clickable = ! empty( $settings['card_clickable'] );
$card_classes   = array( 'uacpg-card' );
if ( $card_clickable ) {
	$card_classes[] = 'uacpg-card-clickable';
}

$title_tag     = $settings['title_tag'] ?? 'h3';
$title_classes = array( 'uacpg-card-title' );
if ( ! empty( $settings['title_clamp'] ) ) {
	$title_classes[] = 'uacpg-title-clamped';
}

$btn_style = $settings['read_more_style'] ?? 'filled';
?>
<article class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>" data-post-id="<?php echo esc_attr( $post_id ); ?>">
	<?php if ( $show_thumb ) : ?>
		<div class="uacpg-card-media">
			<?php if ( ! empty( $settings['thumb_link'] ) ) : ?>
				<a
					href="<?php echo esc_url( $permalink ); ?>"
					class="<?php echo esc_attr( implode( ' ', $thumb_classes ) ); ?>"
					target="<?php echo esc_attr( $target ); ?>"
					<?php echo $rel_attr ? 'rel="' . esc_attr( $rel_attr ) . '"' : ''; ?>
					aria-label="<?php echo esc_attr( $title ); ?>"
				>
			<?php else : ?>
				<div class="<?php echo esc_attr( implode( ' ', $thumb_classes ) ); ?>">
			<?php endif; ?>

				<?php if ( $has_thumb ) : ?>
					<?php
					echo get_the_post_thumbnail(
						$post_id,
						$settings['thumb_size'] ?? 'medium_large',
						array(
							'loading' => 'lazy',
							'alt'     => esc_attr( get_post_meta( get_post_thumbnail_id( $post_id ), '_wp_attachment_image_alt', true ) ?: $title ),
						)
					);
					?>
				<?php elseif ( ! empty( $placeholder_url ) ) : ?>
					<img src="<?php echo esc_url( $placeholder_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
				<?php else : ?>
					<span class="uacpg-thumb-placeholder" aria-hidden="true"></span>
				<?php endif; ?>

			<?php if ( ! empty( $settings['thumb_link'] ) ) : ?>
				</a>
			<?php else : ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $categories ) && 'over_thumb' === $badge_pos ) : ?>
				<div class="uacpg-badges uacpg-badges-overlay">
					<?php
					$display_cats = ( 'first' === $badge_mode ) ? array_slice( $categories, 0, 1 ) : $categories;
					foreach ( $display_cats as $cat ) :
						?>
						<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="uacpg-cat-badge">
							<?php echo esc_html( $cat->name ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="uacpg-card-body">
		<?php if ( ! empty( $categories ) && ( 'above_title' === $badge_pos || ! $show_thumb ) ) : ?>
			<div class="uacpg-badges">
				<?php
				$display_cats = ( 'first' === $badge_mode ) ? array_slice( $categories, 0, 1 ) : $categories;
				foreach ( $display_cats as $cat ) :
					?>
					<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="uacpg-cat-badge">
						<?php echo esc_html( $cat->name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $settings['show_date'] ) || ! empty( $settings['show_author'] ) ) : ?>
			<div class="uacpg-card-meta">
				<?php if ( ! empty( $settings['show_date'] ) ) : ?>
					<time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>">
						<?php echo esc_html( get_the_date( '', $post ) ); ?>
					</time>
				<?php endif; ?>
				<?php if ( ! empty( $settings['show_date'] ) && ! empty( $settings['show_author'] ) ) : ?>
					<span class="uacpg-meta-sep" aria-hidden="true">·</span>
				<?php endif; ?>
				<?php if ( ! empty( $settings['show_author'] ) ) : ?>
					<span><?php echo esc_html( get_the_author_meta( 'display_name', $post->post_author ) ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $settings['show_title'] ) ) : ?>
			<<?php echo esc_attr( $title_tag ); ?> class="<?php echo esc_attr( implode( ' ', $title_classes ) ); ?>">
				<?php if ( ! empty( $settings['title_link'] ) ) : ?>
					<a
						href="<?php echo esc_url( $permalink ); ?>"
						class="<?php echo $card_clickable ? 'uacpg-stretched-link' : ''; ?>"
						target="<?php echo esc_attr( $target ); ?>"
						<?php echo $rel_attr ? 'rel="' . esc_attr( $rel_attr ) . '"' : ''; ?>
					>
						<?php echo esc_html( $title ); ?>
					</a>
				<?php else : ?>
					<?php echo esc_html( $title ); ?>
				<?php endif; ?>
			</<?php echo esc_attr( $title_tag ); ?>>
		<?php endif; ?>

		<?php if ( ! empty( $settings['show_excerpt'] ) && '' !== $excerpt ) : ?>
			<p class="uacpg-card-excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $settings['show_read_more'] ) ) : ?>
			<div class="uacpg-card-footer">
				<a
					href="<?php echo esc_url( $permalink ); ?>"
					class="uacpg-read-more uacpg-btn-<?php echo esc_attr( $btn_style ); ?><?php echo ( $card_clickable && empty( $settings['title_link'] ) ) ? ' uacpg-stretched-link' : ''; ?>"
					target="<?php echo esc_attr( $target ); ?>"
					<?php echo $rel_attr ? 'rel="' . esc_attr( $rel_attr ) . '"' : ''; ?>
					aria-label="<?php echo esc_attr( sprintf( '%s: %s', $settings['read_more_text'] ?? __( 'Читати далі', 'ua-category-posts-grid' ), $title ) ); ?>"
				>
					<?php echo esc_html( $settings['read_more_text'] ?? __( 'Читати далі', 'ua-category-posts-grid' ) ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</article>
