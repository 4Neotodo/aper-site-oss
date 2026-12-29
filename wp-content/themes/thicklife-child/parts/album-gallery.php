<?php
/**
 * Album Gallery – Step 1 (rev‑3)
 * 第二层轮播：供 /album-gallery-test/ & 单图页共用。
 * 说明：
 * - `/album-gallery-test/` 直接渲染本文件 → 可见 2 张占位图
 * - 单图页 `single-album.php` 已自行插入 <div id="album-lightbox" style="display:none;"> …</div>
 *   我们 **不** 再复制，留给脚本自动识别。
 */
?>

<section id="album-overlay" class="album-slider-wrap" style="max-width:1200px;margin:40px auto;">
  <div class="album-swiper swiper-container" style="border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,.6);">
    <!--  ✧ 占位 slide：仅供 /album-gallery-test/ 直接访问时看到效果  -->
    <div class="swiper-wrapper">
      <!-- 占位：仅 album-gallery-test 时可见；JS 打开弹层后会被清空 -->
      <div class="swiper-slide"><img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/images/placeholder.jpg'); ?>" alt=""></div>
      <div class="swiper-slide"><img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/images/placeholder.jpg'); ?>" alt=""></div>
    </div>
    <div class="swiper-button-prev"></div>
    <div class="swiper-button-next"></div>
  </div>
</section>