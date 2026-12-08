<?php
/**
 * Plugin Name: Сітка записів з категорій (Шорткод)
 * Description: Виводить записи з вказаних категорій у вигляді адаптивної сітки з фото, заголовком, уривком та кнопкою. Використання: [category_posts cat="1,2" cols="3" rows="2" words="20"]
 * Version: 1.0
 * Author: Custom Dev
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Захист від прямого доступу до файлу
}

// 1. Підключення CSS-стилів плагіна
function cpg_enqueue_inline_styles() {
    $custom_css = '
        .custom-posts-grid {
            display: grid;
            grid-template-columns: repeat(var(--cols, 3), 1fr);
            gap: 24px;
            margin: 20px 0;
        }
        .custom-post-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .custom-post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }
        .custom-post-thumb {
            display: block;
            width: 100%;
            height: 200px;
            overflow: hidden;
        }
        .custom-post-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .custom-post-content {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .custom-post-title {
            margin: 0 0 12px 0;
            font-size: 1.25rem;
            line-height: 1.4;
        }
        .custom-post-title a {
            color: #111827;
            text-decoration: none;
        }
        .custom-post-title a:hover {
            color: #2563eb;
        }
        .custom-post-excerpt {
            margin: 0 0 20px 0;
            color: #4b5563;
            font-size: 0.95rem;
            line-height: 1.6;
            flex-grow: 1;
        }
        .custom-post-btn {
            display: inline-block;
            align-self: flex-start;
            padding: 10px 18px;
            background-color: #2563eb;
            color: #ffffff !important;
            text-decoration: none !important;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: background-color 0.2s ease;
        }
        .custom-post-btn:hover {
            background-color: #1d4ed8;
        }
        @media (max-width: 992px) {
            .custom-posts-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 600px) {
            .custom-posts-grid {
                grid-template-columns: 1fr;
            }
        }
    ';
    wp_register_style( 'cpg-grid-styles', false );
    wp_enqueue_style( 'cpg-grid-styles' );
    wp_add_inline_style( 'cpg-grid-styles', $custom_css );
}
add_action( 'wp_enqueue_scripts', 'cpg_enqueue_inline_styles' );

// 2. Реєстрація шорткоду [category_posts]
function cpg_category_posts_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'cat'   => '',
        'cols'  => 3,
        'rows'  => 2,
        'words' => 20,
    ), $atts, 'category_posts' );

    $cols = max( 1, intval( $atts['cols'] ) );
    $rows = max( 1, intval( $atts['rows'] ) );
    $total_posts = $cols * $rows;

    $args = array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $total_posts,
        'ignore_sticky_posts' => 1,
    );

    if ( ! empty( $atts['cat'] ) ) {
        $args['cat'] = sanitize_text_field( $atts['cat'] );
    }

    $query = new WP_Query( $args );
    $output = '';

    if ( $query->have_posts() ) {
        $output .= '<div class="custom-posts-grid" style="--cols: ' . $cols . ';">';

        while ( $query->have_posts() ) {
            $query->the_post();
            $excerpt = wp_trim_words( get_the_excerpt(), intval( $atts['words'] ), '...' );
            
            $output .= '<article class="custom-post-card">';
            
            if ( has_post_thumbnail() ) {
                $output .= '<a href="' . esc_url( get_permalink() ) . '" class="custom-post-thumb">';
                $output .= get_the_post_thumbnail( get_the_ID(), 'medium_large' );
                $output .= '</a>';
            }

            $output .= '<div class="custom-post-content">';
            $output .= '<h3 class="custom-post-title"><a href="' . esc_url( get_permalink() ) . '">' . get_the_title() . '</a></h3>';
            $output .= '<p class="custom-post-excerpt">' . esc_html( $excerpt ) . '</p>';
            $output .= '<a href="' . esc_url( get_permalink() ) . '" class="custom-post-btn">Читати далі</a>';
            $output .= '</div>';
            $output .= '</article>';
        }

        $output .= '</div>';
        wp_reset_postdata();
    } else {
        $output .= '<p>Записів у вказаних категоріях не знайдено.</p>';
    }

    return $output;
}
add_shortcode( 'category_posts', 'cpg_category_posts_shortcode' );
