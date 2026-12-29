<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
    <?php wp_body_open(); ?>
    
    <header>
        <a href="<?php echo esc_url(home_url('/')); ?>" class="logo-container" title="<?php echo esc_attr(get_bloginfo('name', 'display')); ?>" rel="home">
            <?php
            // Inline the SVG logo to allow styling with CSS.
            $logo_path = get_stylesheet_directory() . '/logo.svg';
            if (file_exists($logo_path)) {
                echo '<div class="svg-logo-wrapper">';
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo file_get_contents($logo_path);
                echo '</div>';
            } else {
                // Fallback for when no logo.svg is present in the child theme
                bloginfo('name');
            }
            ?>
        </a>
        
        <nav class="main-nav">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'menu_class' => 'main-menu',
                'container' => false,
                'depth' => 3,
            ]);
            ?>
        </nav>
    </header>

    <main> 