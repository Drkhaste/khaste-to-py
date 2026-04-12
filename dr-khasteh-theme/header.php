<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
    <?php wp_body_open(); ?>

    <header class="sticky-header">
        <div class="header-container">
            <div class="logo-area">
                <?php
                if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) {
                    the_custom_logo();
                } else {
                    echo '<a href="' . esc_url( home_url( '/' ) ) . '" class="site-title">' . get_bloginfo( 'name' ) . '</a>';
                }
                ?>
            </div>

            <nav class="main-navigation">
                <?php
                wp_nav_menu( [
                    'theme_location' => 'primary',
                    'menu_id'        => 'primary-menu',
                    'container'      => false,
                    'fallback_cb'    => false,
                ] );
                ?>
            </nav>

            <div class="header-actions">
                <?php if ( is_singular( 'topic' ) ) : ?>
                    <div class="font-settings-toggle" id="font-settings-toggle"><i class="fa-solid fa-font"></i></div>
                <?php endif; ?>
                <div class="theme-toggle" id="theme-toggle"><i class="fa-solid fa-moon" id="theme-icon"></i></div>
            </div>
        </div>
    </header>

    <?php if ( is_singular( 'topic' ) ) : ?>
    <div id="font-settings-panel" class="settings-panel">
        <h4>تنظیمات متن</h4>
        <div class="setting-item">
            <label>فونت:</label>
            <select id="font-family-select">
                <option value="Vazirmatn">وزیر</option>
                <option value="'Playpen Sans Arabic'">پلی‌پن</option>
                <option value="Zain">زین</option>
                <option value="'Noto Sans Arabic'">نوتو</option>
            </select>
        </div>
        <div class="setting-item">
            <label>اندازه متن:</label>
            <div class="font-size-controls">
                <button id="font-size-decrease">-</button>
                <span id="font-size-display">16</span>
                <button id="font-size-increase">+</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="site-content">
