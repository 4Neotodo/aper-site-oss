<?php get_header(); if (have_posts()) : while (have_posts()) : the_post(); the_content(); endwhile; else : echo "<p>暂无内容</p>"; endif; get_footer(); ?>
