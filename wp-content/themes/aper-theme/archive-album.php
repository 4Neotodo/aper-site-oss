<?php
/**
 * 相册归档模板
 */

get_header();

// 获取当前分类名称
$term = get_term_by('slug', get_query_var('term'), get_query_var('taxonomy'));
$category_title = $term ? $term->name : post_type_archive_title('', false);
?>

<h1 class="category-title"><?php echo esc_html($category_title); ?></h1>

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
        echo '<p>没有找到相册。</p>';
    endif;
    ?>
</div>

<?php
get_footer();
