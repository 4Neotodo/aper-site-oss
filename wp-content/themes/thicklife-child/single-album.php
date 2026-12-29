<?php
/**
 * The template for displaying single Album posts
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package Aper_Theme
 */

get_header();
?>

<!--
======================================================================
| Album Page Styles                                                  |
|--------------------------------------------------------------------|
| 您可以在下方 <style> 标签中调整相册页面的样式。                  |
| 主要通过 CSS 变量控制，方便统一修改。                              |
======================================================================
-->
<style>
/* --- 样式控制区 --- */
:root {
    /* 字体: 请将 --wp--preset--font-family--source-serif-4 替换为您主题导航栏实际使用的字体变量 */
    --album-text-font-family: '繁Think黑', 'PingFang SC', 'Microsoft YaHei', sans-serif;
    
    /* 颜色: 尝试自动适配主题颜色，如果效果不佳，请手动指定颜色值 */
    --album-background-color: var(--wp--preset--color--base,rgba(50, 50, 50, 0.75)); /* 页面背景色 */
    --album-card-background-color: var(--wp--preset--color--contrast, #161926); /* 卡片背景色 */
    --album-text-color: var(--wp--preset--color--contrast-2,rgb(225, 225, 225)); /* 主要文字颜色title */
    --album-text-light-color: var(--wp--preset--color--secondary,rgb(156, 156, 156)); /* 次要文字颜色caption */

    /* 布局 */
    --album-grid-gap: 1.5rem; /* 网格间距 */
}

.album-container {
    width: 100%;
    /* 宽度: 尝试使用主题的全局 "wide" 尺寸变量, 如果不存在则默认为 1200px */
    max-width: var(--wp--style--global--wide-size, 1200px);
    margin-left: auto;
    margin-right: auto;
    padding: 1rem 1.5rem; /* 上下及左右内边距 */
    box-sizing: border-box;
}

.album-title {
    font-family: var('PingFang SC', 'Microsoft YaHei', sans-serif;);
    font-size: 1.4rem; /* 标题字体大小 (已调小) */
    font-weight: 600;
    text-align: left;
    margin-bottom: 2rem; /* (已调小) */
    color:rgb(205, 205, 205);
}

/* --- 网格布局控制区 --- */
.album-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr); /* 桌面端四列 */
    gap: var(--album-grid-gap);
}

/* --- 卡片样式控制区 --- */
.album-card {
    background-color: var(--album-card-background-color);
    border-radius: 8px;
    overflow: hidden;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid rgba(0,0,0,0.05);
}

.album-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.08);
}

.album-card__image-wrapper {
    width: 100%;
    padding-top: 75%; /* 固定图片框宽高比为 4:3 */
    position: relative;
    overflow: hidden;
    background-color: #e9e9e9; /* 图片加载前占位符颜色 */
}

.album-card__image-wrapper img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover; /* 图片自适应填充，不变形 */
}

.album-card__info {
    padding: 1rem;
    font-family: var(--album-text-font-family);
    color: var(--album-text-color);
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    justify-content: flex-start; /* 顶对齐 */
}

.album-card__title,
.album-card__caption {
    margin: 0;
    padding: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.5; /* 确保行高 */
}

.album-card__title {
    font-size: 0.75rem;
    font-weight: 300;/* 字体粗细*/
    margin-bottom: 0.25rem;
}

.album-card__caption {
    font-size: 0.75rem;
    color: var(--album-text-light-color);
}

/* --- 响应式布局 --- */
@media (max-width: 1024px) {
    .album-grid {
        grid-template-columns: repeat(3, 1fr); /* 平板设备三列 */
    }
}

@media (max-width: 768px) {
    .album-grid {
        grid-template-columns: repeat(2, 1fr); /* 移动设备两列 */
    }
     .album-title {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .album-grid {
        grid-template-columns: 1fr; /* 小尺寸移动设备单列 */
    }
}

.album-no-images {
    text-align: center;
    font-size: 1.2rem;
    padding: 3rem 0;
    color: var(--album-text-light-color);
}

/* 覆盖父主题main元素的顶部内边距，为fixed header预留空间 */
body.single-album main,
body.single-album #main,
body.single-album .site-main {
    padding-top: 60px !important; /* 调整到合适的值，原父主题为120px */
}

/* 相册第一层专用：防止隐藏的lightbox影响页面高度计算 */
body.single-album:not(.album-overlay-active) #album-lightbox {
    height: 0 !important;
    overflow: hidden !important;
    position: absolute !important;
    top: -9999px !important;
    left: -9999px !important;
}

/* 相册第一层：基础 footer 样式（后续由 JS 动态控制固定或不固定） */
body.single-album footer {
    padding: 10px 30px !important;
}

body.single-album .footer-separator {
    margin-bottom: 10px !important; /* 默认值，可被下方更具体规则覆盖 */
}

/* 多图（非 album-footer-fixed）模式：提升分割线距 footer 间距，对齐视觉 */
body.single-album:not(.album-footer-fixed) .footer-separator {
    margin-bottom: 42px !important; /* 提升至50px，与其他页面对齐 */
}

/* 视频占位符样式 (任务2) */
.video-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    min-height: 200px;
    background-color: #2a2a2a;
    color: #ffffff;
    font-size: 1.2rem;
    font-weight: 500;
    border-radius: 4px;
    position: relative;
}

.video-placeholder::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 0;
    height: 0;
    border-left: 20px solid #ffffff;
    border-top: 12px solid transparent;
    border-bottom: 12px solid transparent;
    margin-left: 6px;
}
/* ===== Footer Dynamic Mode (album-footer-fixed) ===== */
body.single-album.album-footer-fixed {
    overflow: hidden !important; /* 禁用滚动条 */
}

body.single-album.album-footer-fixed footer {
    position: fixed !important;
    bottom: 0 !important;
    left: 0 !important;
    width: 100% !important;
    z-index: 1000 !important;
    background: #101219 !important; /* 与主题一致 */
}

body.single-album.album-footer-fixed .footer-separator {
    position: fixed !important;
    bottom: 80px !important; /* 与多图模式视觉对齐，可再微调 */
    left: 0 !important;
    width: 100% !important;
    z-index: 1001 !important;
}
body.single-album.album-footer-fixed.album-overlay-active footer {
  z-index: 10000 !important; /* 覆盖后续同级规则，保证显示 */
}
body.single-album.album-footer-fixed.album-overlay-active .footer-separator {
  position: fixed !important;
  bottom: 80px !important; /* 与 overlay 其它页保持一致 */
  left: 0 !important;
  width: 100% !important;
  z-index: 10001 !important; /* 位于 footer 之上 */
}
</style>

<div id="primary" class="content-area">
    <main id="main" class="site-main">

        <?php
        // 使用单一、连续的 PHP 块来重写整个 a-posts 循环，以保证代码的健壮性
        while ( have_posts() ) {
            the_post();

            // --- 容器开始 ---
            echo '<div class="album-container">';

            // --- 标题 ---
            // 注意：使用 get_the_title() 而不是 the_title()，因为我们在 PHP 块内部
            // 应用字符规范化处理
            echo '<h1 class="album-title">' . esc_html( normalize_display_text( get_the_title() ) ) . '</h1>';

            // --- 图片获取与展示逻辑 ---
            $image_ids = function_exists('rwmb_meta') ? rwmb_meta( 'medias', ['size' => 'large'] ) : [];
            
            if ( ! empty($image_ids) && is_array(current($image_ids)) ) {
                $image_ids = wp_list_pluck( $image_ids, 'ID' );
            }

            if ( ! empty( $image_ids ) && is_array( $image_ids ) ) {
                // 如果有图片，则显示网格
                echo '<div class="album-grid">';

                foreach ( $image_ids as $image_id ) {
                    $image_title     = get_normalized_attachment_title( $image_id );
                    $image_caption   = get_normalized_attachment_caption( $image_id );

                    if ( false === $image_caption ) {
                        $image_caption = '';
                    }

                    // 新增：视频检测逻辑 (任务2)
                    $is_video = is_video_attachment( $image_id );
                    
                    if ( $is_video ) {
                        // 对于视频文件：使用特色图片作为显示图片，视频URL单独存储
                        $video_url = get_video_attachment_url( $image_id );
                        $thumbnail_id = get_post_thumbnail_id( $image_id );
                        
                        if ( $thumbnail_id ) {
                            // 有特色图片：使用特色图片
                            $full_image_url = wp_get_attachment_image_url( $thumbnail_id, 'full' );
                            $thumb_image_tag = wp_get_attachment_image( $thumbnail_id, 'large' );
                        } else {
                            // 无特色图片：使用默认占位符或视频第一帧（暂时留空，后续可改进）
                            $full_image_url = '';
                            $thumb_image_tag = '<div class="video-placeholder">📹 视频</div>';
                        }
                        $data_type = 'video';
                    } else {
                        // 对于图片文件：保持原有逻辑
                        $full_image_url = wp_get_attachment_image_url( $image_id, 'full' );
                        $thumb_image_tag = wp_get_attachment_image( $image_id, 'large' );
                        $video_url = '';
                        $data_type = 'image';
                    }
                    
                    // 构建数据属性字符串
                    $data_attributes = sprintf(
                        'data-full="%s" data-title="%s" data-caption="%s" data-type="%s"%s',
                        esc_url( $full_image_url ),
                        esc_attr( $image_title ),
                        esc_attr( $image_caption ),
                        esc_attr( $data_type ),
                        $is_video ? sprintf( ' data-video-src="%s"', esc_url( $video_url ) ) : ''
                    );

                    // Re-introducing the card structure for proper styling,
                    // while keeping the necessary elements for the lightbox JS.
                    printf(
                        '<a href="%s" class="album-card album-thumb" %s>' .
                            '<div class="album-card__image-wrapper">' .
                                '%s' . // The full <img> tag from wp_get_attachment_image() goes here.
                            '</div>' .
                            '<div class="album-card__info">' .
                                '<h3 class="album-card__title">%s</h3>' .
                                '<p class="album-card__caption">%s</p>' .
                            '</div>' .
                        '</a>',
                        esc_url( $full_image_url ),
                        $data_attributes, // 使用构建的数据属性字符串
                        $thumb_image_tag,
                        esc_html( $image_title ),
                        esc_html( $image_caption )
                    );
                }

                echo '</div>'; // 关闭 album-grid

            } else {
                // 如果没有图片，则显示提示信息
                echo '<p class="album-no-images">暂无图片</p>';
            }

            // --- 容器结束 ---
            echo '</div><!-- .album-container -->';

        } // 结束 while a-posts
        ?>

    </main><!-- #main -->
</div><!-- #primary -->

<?php
// 引入 Swiper 灯箱的 HTML 结构
get_template_part('parts/swiper-lightbox');

get_footer();

?>
<script>
// 相册第一层：动态切换 footer 固定模式
document.addEventListener('DOMContentLoaded', function () {
  function toggleFooterMode() {
    const body = document.body;
    if (!body.classList.contains('single-album') || body.classList.contains('album-overlay-active')) return;

    const header = document.querySelector('header');
    const footer = document.querySelector('footer');
    const main   = document.querySelector('main');
    if (!header || !footer || !main) return;

    const headerH = header.offsetHeight || 0;
    const footerH = footer.offsetHeight || 0;
    const mainH   = main.scrollHeight   || 0;

    if (window.innerHeight >= headerH + mainH + footerH) {
      body.classList.add('album-footer-fixed');
    } else {
      body.classList.remove('album-footer-fixed');
    }
  }

  toggleFooterMode();
  window.addEventListener('resize', toggleFooterMode);

  // === 相册第一层：字符规范化补丁 (v2.0.9) ===
  function normalizeAlbumCardTexts() {
    if (typeof normalizeDisplayText !== 'function') return; // 依赖全局函数

    // 规范化卡片标题与描述
    document.querySelectorAll('.album-card__title, .album-card__caption').forEach(el => {
      const normalized = normalizeDisplayText(el.textContent);
      if (normalized !== el.textContent) {
        el.textContent = normalized;
      }
    });

    // 同步修正 dataset，供第二层 Lightbox 使用
    document.querySelectorAll('.album-thumb').forEach(el => {
      if (el.dataset.title) {
        el.dataset.title = normalizeDisplayText(el.dataset.title);
      }
      if (el.dataset.caption) {
        el.dataset.caption = normalizeDisplayText(el.dataset.caption);
      }
    });
  }

  // 初次执行
  normalizeAlbumCardTexts();
});
</script>
<?php 