<?php
/**
 * 载入父主题样式 + 子主题样式
 */
add_action( 'wp_enqueue_scripts', function () {
    // 在登录页面不加载任何主题样式，防止登录问题
    if (in_array($GLOBALS['pagenow'], array('wp-login.php'))) {
        return;
    }
    
    // 父主题样式
    wp_enqueue_style( 'aper-main', get_template_directory_uri().'/style.css', [], '1.0' );

    // 子主题样式 —— 依赖 aper-main，加载顺序更靠后
    wp_enqueue_style( 'thicklife-child', get_stylesheet_uri(), [ 'aper-main' ], filemtime( get_stylesheet_directory() . '/style.css' ) );
}, 1 );

/**
 * 为相册页面加载 Swiper 和自定义灯箱脚本
 */
add_action( 'wp_enqueue_scripts', function () {
    // 仅在相册 (album) 的单页 (singular) 中加载这些脚本
    if ( is_singular('album') ) {
        // 1. Swiper CSS from CDN
        wp_enqueue_style( 'swiper-css', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', [], '11.0' );

        // 2. Swiper JS from CDN
        wp_enqueue_script( 'swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', [], '11.0', true );

        // 3. Swiper Common Initialization (our custom script)
        wp_enqueue_script( 'swiper-common', 
            get_stylesheet_directory_uri() . '/js/swiper-common.js', 
            [ 'swiper-js' ], // Depends on Swiper JS
            filemtime( get_stylesheet_directory() . '/js/swiper-common.js' ), 
            true 
        );

        // 4. Album Lightbox Core Logic (to be created)
        // This script will handle opening the lightbox and populating slides.
        wp_enqueue_script( 'album-lightbox', 
            get_stylesheet_directory_uri() . '/js/album-lightbox.js', 
            [ 'swiper-common' ], // Depends on our common Swiper init
            filemtime( get_stylesheet_directory() . '/js/album-lightbox.js' ), 
            true 
        );

        // 5. Enhanced Fullscreen Logic
        // This script adds advanced fullscreen controls and interactions.
        wp_enqueue_script( 'album-enhanced-fs', 
            get_stylesheet_directory_uri() . '/js/album-enhanced-fs.js', 
            [ 'album-lightbox' ], // Depends on the lightbox core
            filemtime( get_stylesheet_directory() . '/js/album-enhanced-fs.js' ), 
            true 
        );
    }
}, 100); // Run after the main styles are enqueued

/*  child-theme  →  functions.php  */
add_action( 'wp_enqueue_scripts', function () {

    /* —— 根据实际 handle 名称取消加载 —— */
    wp_dequeue_script( 'photoswipe' );          // 主脚本
    wp_dequeue_script( 'photoswipe-lightbox' ); // Lightbox 初始化脚本
    wp_dequeue_style ( 'photoswipe' );          // Photoswipe 自带 CSS

}, 100 );   // 优先级给 100，确保比插件 / 主题原 enqueue 运行得晚

/**
 * 把 Album Lightbox 根节点输出到 <body> 最后
 * 只在 single-album CPT 页面生效
 */
add_action( 'wp_footer', function () {

    if ( ! is_singular( 'album' ) ) return;   // 只限定相册页

    ?>
    <div id="album-lightbox" style="display:none;" aria-hidden="true">
      <button class="lightbox-close">×</button>

      <div class="swiper album-swiper">
        <div class="swiper-wrapper"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-button-next"></div>
      </div>

      <div id="album-caption-layer">
        <h3 id="album-slide-title"></h3>
        <p  id="album-slide-caption"></p>
      </div>
    </div>
    <?php
}, 5 );   // footer 阶段最早输出，保证先出 HTML、后出脚本

/* ---- Child theme: force-disable PhotoSwipe everywhere ---- */
add_action( 'wp_enqueue_scripts', function () {
    foreach ( [ 'photoswipe', 'photoswipe-lightbox' ] as $h ) {
        if ( wp_script_is( $h, 'enqueued' ) || wp_script_is( $h, 'registered' ) ) {
            wp_dequeue_script   ( $h );
            wp_deregister_script( $h );
        }
        if ( wp_style_is( $h, 'enqueued' ) || wp_style_is( $h, 'registered' ) ) {
            wp_dequeue_style    ( $h );
            wp_deregister_style ( $h );
        }
    }
}, 999 );

// 移除导航菜单项"Album Gallery Test"
add_filter( 'wp_nav_menu_objects', function( $items ) {
    foreach ( $items as $index => $item ) {
        if ( trim( $item->title ) === 'Album Gallery Test' ) {
            unset( $items[ $index ] );
        }
    }
    return array_values( $items );
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
    // ... existing code ...
}, 1 );

/**
 * thicklife-child 主题 functions.php
 * 子主题专用函数和定制化
 */

// 防止直接访问
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 字符规范化函数
 * 解决title和caption中单引号等特殊字符的异化显示问题
 * 
 * @param string $text 需要处理的文本
 * @return string 规范化后的文本
 */
function normalize_display_text( $text ) {
    if ( empty( $text ) || ! is_string( $text ) ) {
        return $text;
    }
    
    // 调试：记录原始文本（仅在开发环境）
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( 'normalize_display_text: 原始文本 = ' . $text );
    }
    
    // 字符映射表 - 将常见的异化字符替换为标准字符
    $char_map = array(
        // 单引号相关
        "\u{2018}" => "'",     // 左单引号
        "\u{2019}" => "'",     // 右单引号  
        "\u{201B}" => "'",     // 单低引号
        '`' => "'",            // 反引号
        "\u{00B4}" => "'",     // 尖锐重音符
        
        // 中文标点符号
        '「' => "'",           // 中文左引号
        '」' => "'",           // 中文右引号
        '『' => '"',           // 中文左双引号
        '』' => '"',           // 中文右双引号
        '，' => ',',           // 中文逗号
        '。' => '.',           // 中文句号
        '：' => ':',           // 中文冒号
        '；' => ';',           // 中文分号
        '！' => '!',           // 中文感叹号
        '？' => '?',           // 中文问号
        '（' => '(',           // 中文左括号
        '）' => ')',           // 中文右括号
        
        // 双引号相关
        "\u{201C}" => '"',     // 左双引号
        "\u{201D}" => '"',     // 右双引号
        "\u{201E}" => '"',     // 双低引号
        "\u{201F}" => '"',     // 双高反引号
        
        // 破折号相关
        "\u{2014}" => '-',     // 长破折号
        "\u{2013}" => '-',     // 短破折号
        
        // 省略号
        "\u{2026}" => '...',   // 省略号
        
        // 其他常见符号
        "\u{00D7}" => 'x',     // 乘号
        "\u{00F7}" => '/',     // 除号
    );
    
    // 先处理URL编码（如果文本包含%编码）
    if ( strpos( $text, '%' ) !== false ) {
        $text = urldecode( $text );
    }
    
    // 应用字符映射
    $text = strtr( $text, $char_map );
    
    // 使用WordPress内置的字符解码函数
    $text = wp_specialchars_decode( $text, ENT_QUOTES );
    
    // 移除控制字符和非打印字符
    $text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text );
    
    // 规范化空白字符
    $text = preg_replace( '/\s+/', ' ', $text );
    $text = trim( $text );
    
    // 调试：记录处理后文本（仅在开发环境）
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( 'normalize_display_text: 处理后文本 = ' . $text );
    }
    
    return $text;
}

/**
 * 获取规范化的附件标题
 * 
 * @param int $attachment_id 附件ID
 * @return string 规范化后的标题
 */
function get_normalized_attachment_title( $attachment_id ) {
    $title = get_the_title( $attachment_id );
    return normalize_display_text( $title );
}

/**
 * 获取规范化的附件说明
 * 
 * @param int $attachment_id 附件ID  
 * @return string 规范化后的说明
 */
function get_normalized_attachment_caption( $attachment_id ) {
    $caption = wp_get_attachment_caption( $attachment_id );
    return normalize_display_text( $caption );
}
/**

 * 视频播放功能支持函数
 * 添加日期：2025-09-02
 * 用途：为媒体库视频播放功能提供后端支持
 */

/**
 * 检测附件是否为视频文件
 * 
 * @param int $attachment_id 附件ID
 * @return bool 是否为视频文件
 */
function is_video_attachment( $attachment_id ) {
    if ( ! $attachment_id || ! is_numeric( $attachment_id ) ) {
        return false;
    }
    
    $mime_type = get_post_mime_type( $attachment_id );
    
    if ( ! $mime_type ) {
        return false;
    }
    
    // 检查MIME类型是否以 'video/' 开头
    return strpos( $mime_type, 'video/' ) === 0;
}

/**
 * 获取视频附件的播放URL
 * 
 * @param int $attachment_id 附件ID
 * @return string|false 视频URL或false
 */
function get_video_attachment_url( $attachment_id ) {
    if ( ! is_video_attachment( $attachment_id ) ) {
        return false;
    }
    
    $video_url = wp_get_attachment_url( $attachment_id );
    
    // 确保URL有效
    if ( ! $video_url || ! filter_var( $video_url, FILTER_VALIDATE_URL ) ) {
        return false;
    }
    
    return $video_url;
}

/**
 * 获取支持的视频MIME类型列表
 * 
 * @return array 支持的视频MIME类型
 */
function get_supported_video_mime_types() {
    return array(
        'video/mp4',
        'video/webm', 
        'video/ogg',
        'video/quicktime', // .mov files
        'video/x-msvideo', // .avi files
        'video/x-ms-wmv',  // .wmv files
    );
}

/**
 * 检测视频文件是否为支持的格式
 * 
 * @param int $attachment_id 附件ID
 * @return bool 是否为支持的视频格式
 */
function is_supported_video_format( $attachment_id ) {
    if ( ! is_video_attachment( $attachment_id ) ) {
        return false;
    }
    
    $mime_type = get_post_mime_type( $attachment_id );
    $supported_types = get_supported_video_mime_types();
    
    return in_array( $mime_type, $supported_types, true );
}