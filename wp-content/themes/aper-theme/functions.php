<?php
/**
 * Aper主题功能
 */

if (!defined('_S_VERSION')) {
    define('_S_VERSION', '1.0.0');
}

/**
 * 设置主题支持
 */
function aper_setup() {
    // 添加标题标签支持
    add_theme_support('title-tag');
    
    // 添加缩略图支持
    add_theme_support('post-thumbnails');
    
    // 注册自定义导航菜单
    register_nav_menus(array(
        'primary' => '主导航菜单',
    ));
    
    // 添加HTML5支持
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ));
}
add_action('after_setup_theme', 'aper_setup');

/**
 * 加载样式和脚本
 */
function aper_scripts() {
    // 主题样式
    wp_enqueue_style('aper-style', get_stylesheet_uri(), array(), _S_VERSION);
    
    // 加载Dashicons
    wp_enqueue_style('dashicons');
    
    // 添加PhotoSwipe
    wp_enqueue_style('photoswipe', 'https://cdn.jsdelivr.net/npm/photoswipe@5.3.2/dist/photoswipe.css', array(), '5.3.2');
    wp_enqueue_script('photoswipe', 'https://cdn.jsdelivr.net/npm/photoswipe@5.3.2/dist/photoswipe.umd.min.js', array(), '5.3.2', true);
    wp_enqueue_script('photoswipe-lightbox', 'https://cdn.jsdelivr.net/npm/photoswipe@5.3.2/dist/photoswipe-lightbox.umd.min.js', array('photoswipe'), '5.3.2', true);
    
    // 主题主JS文件
    wp_enqueue_script('aper-main', get_template_directory_uri() . '/js/main.js', array('photoswipe', 'photoswipe-lightbox'), _S_VERSION, true);
}
add_action('wp_enqueue_scripts', 'aper_scripts');

/**
 * 注册自定义内容类型 - Album
 */
function aper_register_post_types() {
    // 相册类型
    register_post_type('album', array(
        'labels' => array(
            'name' => '相册',
            'singular_name' => '相册',
            'add_new' => '添加新相册',
            'add_new_item' => '添加新相册',
            'edit_item' => '编辑相册',
            'new_item' => '新相册',
            'view_item' => '查看相册',
            'search_items' => '搜索相册',
            'not_found' => '未找到相册',
            'not_found_in_trash' => '回收站中未找到相册',
        ),
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-format-gallery',
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
        'rewrite' => array('slug' => 'album'),
        'menu_position' => 5,
        'show_in_rest' => true,
    ));
}
add_action('init', 'aper_register_post_types');

/**
 * 注册自定义分类法 - 区域分类
 */
function aper_register_taxonomies() {
    // 区域分类
    register_taxonomy('region', 'album', array(
        'labels' => array(
            'name' => '区域',
            'singular_name' => '区域',
            'search_items' => '搜索区域',
            'all_items' => '所有区域',
            'edit_item' => '编辑区域',
            'update_item' => '更新区域',
            'add_new_item' => '添加新区域',
            'new_item_name' => '新区域名称',
            'menu_name' => '区域',
        ),
        'hierarchical' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'region'),
        'show_in_rest' => true,
    ));
}
add_action('init', 'aper_register_taxonomies');

/**
 * 注册相册分类法，支持多级分类
 */
function aper_register_album_category_taxonomy() {
    $labels = array(
        'name'              => '相册分类',
        'singular_name'     => '相册分类',
        'search_items'      => '搜索相册分类',
        'all_items'         => '所有相册分类',
        'parent_item'       => '父级相册分类',
        'parent_item_colon' => '父级相册分类：',
        'edit_item'         => '编辑相册分类',
        'update_item'       => '更新相册分类',
        'add_new_item'      => '添加新相册分类',
        'new_item_name'     => '新相册分类名称',
        'menu_name'         => '相册分类',
    );
    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => array('slug' => 'album-category'),
    );
    register_taxonomy('album_category', array('album'), $args);
}
add_action('init', 'aper_register_album_category_taxonomy');

/**
 * 检查ACF插件并添加选项页面
 */
function aper_acf_init() {
    if (function_exists('acf_add_options_page')) {
        acf_add_options_page(array(
            'page_title' => '主题设置',
            'menu_title' => '主题设置',
            'menu_slug' => 'theme-settings',
            'capability' => 'edit_posts',
            'redirect' => false
        ));
    }
}
add_action('acf/init', 'aper_acf_init');

/**
 * 添加ACF字段组（如果没有使用ACF导入JSON方法）
 */
function aper_acf_add_local_field_groups() {
    if (function_exists('acf_add_local_field_group')) {
        // 首页特色内容字段组
        acf_add_local_field_group(array(
            'key' => 'group_featured_items',
            'title' => '首页特色内容',
            'fields' => array(
                array(
                    'key' => 'field_featured_items',
                    'label' => '特色项目',
                    'name' => 'featured_items',
                    'type' => 'repeater',
                    'instructions' => '添加首页展示的特色项目',
                    'required' => 0,
                    'layout' => 'block',
                    'sub_fields' => array(
                        array(
                            'key' => 'field_featured_image',
                            'label' => '图片',
                            'name' => 'image',
                            'type' => 'image',
                            'return_format' => 'array',
                            'preview_size' => 'medium',
                            'required' => 1,
                        ),
                        array(
                            'key' => 'field_featured_caption',
                            'label' => '标题',
                            'name' => 'caption',
                            'type' => 'text',
                            'required' => 1,
                        ),
                        array(
                            'key' => 'field_featured_link',
                            'label' => '链接',
                            'name' => 'link',
                            'type' => 'url',
                            'required' => 0,
                        ),
                    ),
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'options_page',
                        'operator' => '==',
                        'value' => 'theme-settings',
                    ),
                ),
            ),
        ));
        
        // 相册内容字段组
        acf_add_local_field_group(array(
            'key' => 'group_album_content',
            'title' => '相册内容',
            'fields' => array(
                array(
                    'key' => 'field_album_description',
                    'label' => '描述',
                    'name' => 'description',
                    'type' => 'textarea',
                    'required' => 0,
                ),
                array(
                    'key' => 'field_album_images',
                    'label' => '图片',
                    'name' => 'images',
                    'type' => 'gallery',
                    'return_format' => 'array',
                    'preview_size' => 'medium',
                    'required' => 0,
                ),
                array(
                    'key' => 'field_album_videos',
                    'label' => '视频',
                    'name' => 'videos',
                    'type' => 'repeater',
                    'required' => 0,
                    'layout' => 'block',
                    'sub_fields' => array(
                        array(
                            'key' => 'field_video_url',
                            'label' => '视频URL',
                            'name' => 'video_url',
                            'type' => 'url',
                            'required' => 1,
                        ),
                        array(
                            'key' => 'field_video_title',
                            'label' => '视频标题',
                            'name' => 'video_title',
                            'type' => 'text',
                            'required' => 0,
                        ),
                    ),
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'album',
                    ),
                ),
            ),
        ));
        
        // 区域页面字段组
        acf_add_local_field_group(array(
            'key' => 'group_region_page',
            'title' => '区域设置',
            'fields' => array(
                array(
                    'key' => 'field_associated_region',
                    'label' => '关联区域',
                    'name' => 'associated_region',
                    'type' => 'taxonomy',
                    'instructions' => '选择此页面关联的区域分类',
                    'required' => 0,
                    'taxonomy' => 'region',
                    'field_type' => 'select',
                    'allow_null' => 1,
                    'return_format' => 'value',
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'page_template',
                        'operator' => '==',
                        'value' => 'page-region.php',
                    ),
                ),
            ),
        ));
        
        // 日历页面字段组
        acf_add_local_field_group(array(
            'key' => 'group_calendar_page',
            'title' => '日历活动',
            'fields' => array(
                array(
                    'key' => 'field_calendar_events',
                    'label' => '活动列表',
                    'name' => 'calendar_events',
                    'type' => 'repeater',
                    'instructions' => '添加日历中的活动',
                    'required' => 0,
                    'layout' => 'block',
                    'sub_fields' => array(
                        array(
                            'key' => 'field_event_date',
                            'label' => '日期',
                            'name' => 'date',
                            'type' => 'text',
                            'instructions' => '活动日期，如：2023-12-01 或 2023年12月',
                            'required' => 1,
                        ),
                        array(
                            'key' => 'field_event_title',
                            'label' => '标题',
                            'name' => 'title',
                            'type' => 'text',
                            'required' => 1,
                        ),
                        array(
                            'key' => 'field_event_description',
                            'label' => '描述',
                            'name' => 'description',
                            'type' => 'textarea',
                            'required' => 0,
                        ),
                        array(
                            'key' => 'field_event_location',
                            'label' => '地点',
                            'name' => 'location',
                            'type' => 'text',
                            'required' => 0,
                        ),
                    ),
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'page_template',
                        'operator' => '==',
                        'value' => 'page-calendar.php',
                    ),
                ),
            ),
        ));
    }
}
add_action('acf/init', 'aper_acf_add_local_field_groups');

/**
 * 使用Meta Box创建混合媒体字段（图片和视频）
 */
function aper_meta_box_fields($meta_boxes) {
    $meta_boxes[] = [
        'title'      => '相册多媒体',
        'post_types' => ['album'], // 与已存在的album文章类型关联
        'fields'     => [[
            'id'              => 'medias',
            'name'            => '图片 & 视频',
            'type'            => 'file_advanced',
            'mime_type'       => 'image,video',
            'max_file_uploads'=> 1000,
        ]],
    ];
    return $meta_boxes;
}
add_filter('rwmb_meta_boxes', 'aper_meta_box_fields');

/**
 * 显示混合媒体辅助函数
 */
function aper_display_mixed_media($post_id = null) {
    if (!function_exists('rwmb_meta')) {
        return '<!-- Meta Box插件未激活 -->';
    }
    $output = '';
    $items = rwmb_meta('medias', ['object_type' => 'post'], $post_id);
    // 添加调试信息
    error_log(print_r($items, true));
    $output .= '<pre style="color:#fff;background:#222;">'.print_r($items, true).'</pre>';
    $output .= '<pre style="color:#fff;background:#222;">'.print_r($items, true).'</pre>';
    if (!empty($items)) {
        $output .= '<div class="aper-media-gallery">';
        foreach ($items as $f) {
            if (strpos($f['mime_type'], 'video/') === 0) {
                // 视频项
                $output .= sprintf(
                    '<div class="media-item video-item"><video controls src="%s"></video></div>',
                    esc_url($f['url'])
                );
            } else {
                // 图片项
                $img_id = $f['ID'];
                $img_title = get_the_title($img_id);
                $img_caption = wp_get_attachment_caption($img_id);
                $img_desc = wp_get_post_field('post_content', $img_id);
                $output .= '<div class="media-item image-item">';
                $output .= sprintf('<img src="%s" alt="%s">', esc_url($f['url']), esc_attr($img_title));
                if ($img_title) {
                    $output .= '<div class="caption">' . esc_html($img_title) . '</div>';
                }
                if ($img_caption) {
                    $output .= '<div class="caption">' . esc_html($img_caption) . '</div>';
                }
                if ($img_desc) {
                    $output .= '<div class="desc">' . esc_html($img_desc) . '</div>';
                }
                $output .= '</div>';
            }
        }
        $output .= '</div>';
    }
    return $output;
}

function custom_upload_mimes($mimes) {
    $custom_video_mimes = array(
        'mp4|m4v' => 'video/mp4',
        'mov|qt'  => 'video/quicktime',
        'avi'     => 'video/x-msvideo',
        'wmv'     => 'video/x-ms-wmv',
    );

    foreach ($custom_video_mimes as $ext => $type) {
        $mimes[$ext] = $type;
    }

    return $mimes;
}
add_filter('upload_mimes', 'custom_upload_mimes');

function aper_allow_video_upload_fallback($data, $file, $filename, $mimes) {
    if (!is_string($filename)) {
        return $data;
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!$extension) {
        return $data;
    }

    $allowed_extensions = array('mp4', 'm4v', 'mov', 'qt', 'avi', 'wmv');
    if (!in_array($extension, $allowed_extensions, true)) {
        return $data;
    }

    $expected_mime = '';
    foreach ($mimes as $ext_pattern => $mime_type) {
        $patterns = array_map('strtolower', explode('|', $ext_pattern));
        if (in_array($extension, $patterns, true)) {
            $expected_mime = $mime_type;
            break;
        }
    }

    if (!$expected_mime && in_array($extension, array('mp4', 'm4v'), true)) {
        $expected_mime = 'video/mp4';
    }

    $needs_override = empty($data['ext']) || empty($data['type']);
    if (!$needs_override) {
        $data_ext  = strtolower($data['ext']);
        $data_type = isset($data['type']) ? strtolower($data['type']) : '';

        $needs_override = in_array($data_ext, $allowed_extensions, true)
            && (
                '' === $data_type
                || strpos($data_type, 'video/') !== 0
                || ($expected_mime && $data_type !== strtolower($expected_mime))
            );
    }

    if (!$needs_override) {
        return $data;
    }

    $real_mime = '';
    if (is_readable($file) && function_exists('mime_content_type')) {
        $real_mime = mime_content_type($file) ?: '';
    }

    if (
        $real_mime
        && !preg_match('#^(video|audio)/#', $real_mime)
        && $real_mime !== 'application/octet-stream'
    ) {
        return $data;
    }

    if ($expected_mime) {
        $data['ext']  = $extension;
        $data['type'] = $expected_mime;
    } elseif (in_array($extension, array('mp4', 'm4v'), true)) {
        $data['ext']  = 'mp4';
        $data['type'] = 'video/mp4';
    }

    return $data;
}
add_filter('wp_check_filetype_and_ext', 'aper_allow_video_upload_fallback', 99, 4);

add_filter('big_image_size_threshold', '__return_false');
