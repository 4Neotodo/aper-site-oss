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
        <a href="<?php echo home_url(); ?>" class="logo-container">
            <img src="<?php echo get_stylesheet_directory_uri(); ?>/logo.svg" alt="<?php bloginfo('name'); ?>" class="logo" style="width:80px;height:auto;">
        </a>
        
        <nav class="main-nav">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'menu_class' => 'main-menu',
                'container' => false,
                'depth' => 3, // 支持多级菜单
            ]);
            ?>
        </nav>
    </header>

    <main>
