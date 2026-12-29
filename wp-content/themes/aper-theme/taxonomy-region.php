<?php
/**
 * 区域分类模板
 * 用于显示特定区域（中国、欧洲、亚洲等）的相册
 */

get_header();

// 获取当前区域
$current_region = get_queried_object();
?>

<h1 class="category-title"><?php echo esc_html($current_region->name); ?></h1>

<div class="albums-grid">
    <?php 
    if (have_posts()) :
        while (have_posts()) : the_post();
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
    <?php 
        endwhile;
    else :
        echo '<p>此区域暂无相册。</p>';
    endif;
    ?>
</div>

<?php
get_footer(); 