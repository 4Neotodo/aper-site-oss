<?php
/**
 * Template Name: CO-WITH AI页面模板
 */

get_header();
?>

<h1 class="category-title"><?php the_title(); ?></h1>

<?php 
// 显示页面内容
the_content();

// 获取"co-with-ai"类别下的相册
$ai_albums_args = array(
    'post_type' => 'album',
    'posts_per_page' => -1,
    'tax_query' => array(
        array(
            'taxonomy' => 'region',
            'field' => 'slug',
            'terms' => 'co-with-ai',
        ),
    ),
);

$ai_albums = new WP_Query($ai_albums_args);

if ($ai_albums->have_posts()) :
?>
    <div class="albums-grid">
        <?php
        while ($ai_albums->have_posts()) : $ai_albums->the_post();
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
else :
    echo '<p class="no-content">目前还没有AI合作类别的相册。</p>';
endif;
wp_reset_postdata();

get_footer(); 