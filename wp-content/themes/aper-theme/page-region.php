<?php
/**
 * Template Name: 区域页面模板
 * 用于展示区域首页
 */

get_header();

// 获取当前页面关联的区域（通过ACF字段）
$region_slug = (function_exists('get_field') ? get_field('associated_region') : null); 

// 设置区域名称
$region_names = array(
    'into-china' => '中国',
    'into-europe' => '欧洲',
    'into-asia' => '亚洲',
    'life' => 'Life',
    'co-with-ai' => 'CO-WITH AI',
    'calendar' => 'Calendar'
);

// 获取区域名称
$page_title = isset($region_names[$region_slug]) ? $region_names[$region_slug] : get_the_title();
?>

<h1 class="category-title"><?php echo esc_html($page_title); ?></h1>

<?php
// 当前页面内容
the_content();

// 获取区域下的专辑
$albums_args = array(
    'post_type' => 'album',
    'posts_per_page' => -1,
    'orderby' => 'date',
    'order' => 'DESC',
);

// 如果有关联区域，则添加分类条件
if ($region_slug) {
    $albums_args['tax_query'] = array(
        array(
            'taxonomy' => 'region',
            'field' => 'slug',
            'terms' => $region_slug,
        ),
    );
}

$albums_query = new WP_Query($albums_args);

if ($albums_query->have_posts()) :
?>
    <div class="albums-grid">
        <?php
        while ($albums_query->have_posts()) : $albums_query->the_post();
            $thumbnail = get_the_post_thumbnail_url(get_the_ID(), 'large');
            if (!$thumbnail) {
                $thumbnail = get_stylesheet_directory_uri() . '/images/placeholder.jpg';
            }
        ?>
            <a href="<?php the_permalink(); ?>">
                <figure>
                    <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
                    <figcaption><?php the_title(); ?></figcaption>
                </figure>
            </a>
        <?php endwhile; ?>
    </div>
<?php
endif;
wp_reset_postdata();

get_footer();
