<?php
/**
 * 首页模板 - 幻灯片轮播 (Fullscreen Enhanced - v3)
 * Rev‑01 (sha‑PLACEHOLDER)
 */
get_header();
$slides_path = get_stylesheet_directory() . '/home-slides.json';
$slides_json = file_exists($slides_path) ? file_get_contents($slides_path) : '[]';
$slides = json_decode($slides_json, true) ?: [];
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<div class="swiper homepage-swiper">
  <div class="swiper-wrapper">
    <?php foreach ($slides as $slide_index => $slide):
      global $wpdb;
      $img_id      = $wpdb->get_var($wpdb->prepare(
                        "SELECT ID FROM {$wpdb->posts} WHERE guid LIKE %s LIMIT 1",
                        '%' . basename($slide['img_url'])
                      ));
      $img_title_from_db   = $img_id ? get_normalized_attachment_title($img_id) : '';
      $display_title = !empty($img_title_from_db) ? $img_title_from_db : normalize_display_text($slide['title']);

      $img_caption_from_wp = $img_id ? get_normalized_attachment_caption($img_id) : '';
      $display_caption = !empty($img_caption_from_wp) ? $img_caption_from_wp : normalize_display_text($slide['caption']);
      if (empty($display_caption)) {
          $display_caption = '';
      }
    ?>
      <div class="swiper-slide"
           data-slide-title="<?php echo esc_attr($display_title); ?>"
           data-slide-caption="<?php echo esc_attr($display_caption); ?>">
        <div class="slide-content-wrapper">
          <div class="slide-img-box">
            <div class="slide-img-wrapper">
              <img src="<?php echo esc_url($slide['img_url']); ?>"
                   data-src="<?php echo esc_url($slide['img_url']); ?>"
                   class="slide-img swiper-lazy"
                   loading="lazy"
                   alt="<?php echo esc_attr($display_title); ?>">
              <div class="swiper-lazy-preloader"></div>
              <a href="<?php echo esc_url($slide['album_link']); ?>" class="slide-click-target"></a>
              <button class="fullscreen-btn" onclick="toggleFullScreen(event)">⛶</button>
              <div class="enhanced-fs-caption-overlay">
                  <div class="enhanced-fs-title"></div>
                  <div class="enhanced-fs-caption"></div>
              </div>
              <div class="enhanced-fs-center-click-area"></div>
            </div>
          </div>
          <?php if ($display_title): ?>
            <div class="slide-caption-container">
              <div class="slide-title"><?php echo esc_html($display_title); ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="swiper-button-prev custom-swiper-btn"></div>
  <div class="swiper-button-next custom-swiper-btn"></div>
  <button class="enhanced-fs-play-btn">&#9654;</button>
</div>

<style>
/* —— Phase 1 修复：统一居中定位系统 —— */
/* 首页轮播 - 固定居中于浏览器可见区域 */
.swiper.homepage-swiper {
  position: fixed !important; /* 固定定位 */
  top: 50% !important; /* 垂直居中 */
  left: 50% !important; /* 水平居中 */
  transform: translate(-50%, -50%) !important; /* 真正居中 */
  width: 100vw; 
  height: calc(100dvh - var(--hdr) - var(--ftr)) !important; /* 恢复动态高度 */
  display: flex; 
  align-items: center; 
  justify-content: center; 
  background: transparent;
  overflow: visible; 
  z-index: 9999; /* 与相册轮播一致的z-index */
}

/* Header/Footer固定定位 - 首页 */
body.home .site-header,
body.home header,
body.home #masthead {
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  width: 100% !important;
  z-index: 10000 !important;
  background: #101219 !important; /* 确保背景色 */
}

body.home .site-footer,
body.home footer {
  position: fixed !important;
  bottom: 0 !important;
  left: 0 !important;
  width: 100% !important;
  z-index: 10000 !important;
  background: #101219 !important; /* 确保背景色 */
}

body.home .footer-separator {
  position: fixed !important;
  bottom: 80px !important; /* 调整到footer上方 - 可手动调整此数值，增大向上移动 */
  left: 0 !important;
  width: 100% !important;
  z-index: 10001 !important;
}

/* 首页禁用滚动条 */
body.home {
  overflow: hidden !important;
}

/* 其他样式保持不变 */
.swiper-wrapper { height:100%; display:flex; align-items:center; }
.swiper-slide  { position:relative; display:flex; align-items:center; justify-content:center; height:100%; }
.slide-content-wrapper { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; height: 100%;}
.slide-img-box{ position:relative; display:flex; align-items:center; justify-content:center; width:100%; flex:1 1 auto; }
.slide-img-wrapper { position: relative; display: inline-block; margin: auto; text-align: center; }
.slide-img {
  display: block; max-width: 72vw; max-height: 62vh; object-fit: contain;
  border-radius: 8px; background: #222; box-shadow: 0 4px 24px rgba(0,0,0,0.12); position: relative;
}
.slide-click-target { position: absolute; top: 15%; left: 15%; width: 70%; height: 70%; z-index: 15; cursor: pointer;}
.slide-caption-container {
  width: 100%; /* This width will be adjusted by JS to match image */
  max-width: 72vw; /* Fallback, JS should override */
  margin: 0 auto; padding-top: 0.4em;
  display: flex; justify-content: flex-end; pointer-events: none; box-sizing: border-box;
}
.slide-title {
  font-family: '繁Think黑', 'PingFang SC', 'Microsoft YaHei', sans-serif; font-weight: 100;
  color: #fff; background: none; padding: 0; margin: 0; text-align: right;
  font-size: 0.85rem; white-space: nowrap; letter-spacing: 0.5px; width: 100%; padding-right: 1em;
}
.fullscreen-btn { /* This is the original button to ENTER fullscreen */
  display: block !important; position: absolute; z-index: 20; top: 0.7em; right: 0.7em;
  font-size: 2em; color: #888; background: none; border: none; border-radius: 0;
  padding: 0; cursor: pointer; font-family: '繁Think黑', 'PingFang SC', 'Microsoft YaHei', sans-serif;
  box-shadow: none; opacity: 0; transition: opacity 0.3s; pointer-events: none;
}
.swiper .slide-img-wrapper:hover .fullscreen-btn { opacity: 1 !important; pointer-events: auto !important; }
.custom-swiper-btn {
  position:absolute; top:50%; transform:translateY(-50%); width:40px; height:40px;
  display:flex; align-items:center; justify-content:center; font-size:12px!important;
  color:#bbb!important; opacity:.7; background:transparent!important; cursor:pointer;
  transition:opacity .2s; z-index:10;
}
.hide-swiper-ui .custom-swiper-btn,
.hide-swiper-ui .fullscreen-btn { opacity: 0; pointer-events: none;}
.swiper:hover .custom-swiper-btn { opacity:1; }
.swiper-button-prev { left:2vw; }
.swiper-button-next { right:2vw; }
.swiper-button-prev::after { content:'‹'; font-size:1.2em!important; }
.swiper-button-next::after { content:'›'; font-size:1.2em!important; }

/* Original Fullscreen Styles (Partial - Hiding elements & basic image scaling) */
body.fullscreen-swiper-mode .site-header,
body.fullscreen-swiper-mode .site-navigation, /* WordPress Site Navigation */
body.fullscreen-swiper-mode footer, /* WordPress Footer */
body.fullscreen-swiper-mode #wpadminbar, /* WordPress Admin Bar */
body.fullscreen-swiper-mode .fullscreen-btn, /* Original button hidden IN fullscreen */
body.fullscreen-swiper-mode .slide-caption-container, /* Original caption hidden IN fullscreen */
body.fullscreen-swiper-mode .slide-click-target /* Hide album link area IN fullscreen */ {
  display:none!important;
}
body.fullscreen-swiper-mode { /* Ensure body itself doesn't show scrollbars */
    overflow: hidden !important;
}
body.fullscreen-swiper-mode .swiper.homepage-swiper {
    position: fixed !important; /* Ensure it covers viewport */
    top: 0 !important; left: 0 !important;
    width: 100vw !important; height: 100vh !important;
    background:#000 !important;
    z-index: 2147483647 !important; /* Max z-index often used by lightboxes */
    margin:0 !important; padding:0 !important; transform: none !important;
}
body.fullscreen-swiper-mode .slide-img-wrapper { /* Ensure wrapper centers image correctly */
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
}
body.fullscreen-swiper-mode .slide-img {
    max-width:100vw !important; max-height:100vh !important;
    object-fit: contain !important; /* This ensures full image is visible and aspect ratio maintained */
    border-radius:0 !important; box-shadow:none !important;
    background: transparent !important; /* Image background should be transparent if image has alpha */
}
/* —— End of Original Styles —— */


/* —— New Enhanced Fullscreen Styles —— */
/* These styles only apply when 'fullscreen-swiper-mode' is active */

/* Enhanced FS Navigation Arrows (using existing .custom-swiper-btn) */
body.fullscreen-swiper-mode .custom-swiper-btn {
  color: #fff !important;
  opacity: 0 !important; /* Initially hidden in enhanced FS - with !important to override hover */
  pointer-events: none !important; /* Prevent interaction unless explicitly enabled */
  transition: opacity 0.3s ease;
  z-index: 2147483649; /* Above image, below potential browser UI */
  position: fixed !important; /* 固定位置 */
  top: 50% !important; /* 垂直居中 */
  transform: translateY(-50%) !important;
}

body.fullscreen-swiper-mode .swiper-button-prev { left: 12px !important; }
body.fullscreen-swiper-mode .swiper-button-next { right: 12px !important; }

/* Override all hover behaviors in fullscreen mode */
body.fullscreen-swiper-mode .swiper:hover .custom-swiper-btn,
body.enhanced-fs-active .swiper:hover .custom-swiper-btn {
  opacity: 0 !important; /* Force arrows to stay hidden on hover in fullscreen mode */
}

/* Class to show FS controls (arrows) - with highest specificity */
body.fullscreen-swiper-mode .custom-swiper-btn.enhanced-fs-arrow-visible,
body.fullscreen-swiper-mode .swiper-button-prev.enhanced-fs-arrow-visible,
body.fullscreen-swiper-mode .swiper-button-next.enhanced-fs-arrow-visible {
  opacity: 0.7 !important;
  pointer-events: auto !important;
}
body.fullscreen-swiper-mode .custom-swiper-btn.enhanced-fs-arrow-visible:hover,
body.fullscreen-swiper-mode .swiper-button-prev.enhanced-fs-arrow-visible:hover,
body.fullscreen-swiper-mode .swiper-button-next.enhanced-fs-arrow-visible:hover {
  opacity: 1 !important;
}


/* Enhanced FS Caption Overlay */
.enhanced-fs-caption-overlay {
  position: absolute; 
  bottom: 0px; 
  left: 50%;
  transform: translateX(-50%);
  width: auto;
  max-width: 100%;
  background: rgba(50, 50, 50, 0.75);
  color: #fff; 
  padding: 10px 0px; 
  box-sizing: border-box;
  text-align: left; 
  opacity: 0; 
  visibility: hidden;
  transition: opacity 0.3s ease, visibility 0s linear 0.3s;
  z-index: 2147483648; 
  pointer-events: none;
  display: none; 
}
body.fullscreen-swiper-mode .slide-img-wrapper .enhanced-fs-caption-overlay {
    display: flex;
    flex-direction: column;
    padding-top: 10px; /* 减小顶部内边距，从20px减少到10px */
    padding-bottom: 20px; /* 保持底部内边距不变 */
    min-height: 90px; /* 原来是60px，再增加50%，即90px */
}

body.fullscreen-swiper-mode .enhanced-fs-caption-overlay.visible {
  opacity: 1;
  visibility: visible;
  transition-delay: 0s;
  pointer-events: auto;
}
.enhanced-fs-title {
  font-family: '繁Think黑', 'PingFang SC', 'Microsoft YaHei', sans-serif;
  font-weight: 100;
  font-size: 1.1rem;
  margin-top: 0; /* 去除顶部边距 */
  margin-bottom: 0.3em; /* 略微减小底部边距 */
  text-indent: 2ch;
  align-self: flex-start; /* 使标题靠左上对齐 */
}
.enhanced-fs-caption {
  font-family: '繁Think黑', 'PingFang SC', 'Microsoft YaHei', sans-serif;
  font-weight: 100;
  font-size: 0.9rem;
  line-height: 1.5;
  text-indent: 2ch;
  padding-left: 0.5ch;
  margin-top: 0; /* 去除顶部边距 */
  align-self: flex-start; /* 使内容靠左上对齐 */
}

/* Enhanced FS Center Click Area */
.enhanced-fs-center-click-area {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: 2147483640;
    cursor: pointer;
    display: none;
}
body.fullscreen-swiper-mode .enhanced-fs-center-click-area {
    display: block;
}

/* 添加PLAY按钮样式 */
.enhanced-fs-play-btn {
  position: absolute;
  top: 20px;
  right: 20px;
  width: 40px;
  height: 40px;
  background: rgba(50, 50, 50, 0.5);
  border: 1px solid rgba(180, 180, 180, 0.6);
  border-radius: 50%;
  color: #aaa;
  font-size: 18px;
  cursor: pointer;
  display: none;
  opacity: 0;
  transition: opacity 0.3s ease;
  z-index: 2147483649;
}

.enhanced-fs-play-btn.visible {
  opacity: 1;
}

body.fullscreen-swiper-mode .enhanced-fs-play-btn {
  display: block;
  position: fixed;
  top: 20px;
  right: 20px;
}

/* 鼠标隐藏样式 */
body.fullscreen-swiper-mode.cursor-hidden {
  cursor: none;
}

body.fullscreen-swiper-mode.cursor-hidden .enhanced-fs-play-btn,
body.fullscreen-swiper-mode.cursor-hidden .custom-swiper-btn,
body.fullscreen-swiper-mode.cursor-hidden .enhanced-fs-caption-overlay {
  cursor: none;
}

/* —— Responsive (Original, preserved) —— */
@media (max-width:850px){
  .swiper.homepage-swiper { height:46vw; min-height:220px; }
  .slide-img { max-height:44vw; }
  .slide-title{ font-size:.73rem; }
  .fullscreen-btn { right: 0.5em; font-size: 1.4em; }
  .slide-caption-container { max-width: 90vw; padding-top: 0.3em; }
  /* Enhanced FS Responsive */
  .enhanced-fs-title { font-size: 1rem; }
  .enhanced-fs-caption { font-size: 0.8rem; }
  /* 全屏模式文本框响应式 */
  body.fullscreen-swiper-mode .slide-img-wrapper .enhanced-fs-caption-overlay {
    min-height: 75px; /* 原来是50px，增加50% */
    padding-top: 8px; /* 减小顶部内边距 */
    padding-bottom: 15px;
  }
}
@media (max-width:600px){
  .swiper.homepage-swiper { height:38vw; min-height:120px; }
  .slide-img { max-height:32vw; }
  .slide-title{ font-size:.68rem; }
  .fullscreen-btn { right: 0.4em; font-size: 1.2em; }
  .slide-caption-container { max-width: 95vw; padding-top: 0.2em; }
  /* Enhanced FS Responsive */
  .enhanced-fs-title { font-size:0.9rem; }
  .enhanced-fs-caption { font-size:0.8rem; }
  /* 全屏模式文本框响应式 */
  body.fullscreen-swiper-mode .slide-img-wrapper .enhanced-fs-caption-overlay {
    min-height: 68px; /* 原来是45px，增加50% */
    padding-top: 6px; /* 减小顶部内边距 */
    padding-bottom: 12px;
  }
}

/* ===== FIXED STYLES ===== */
/* 全屏模式下隐藏右上角按钮 */
body.fullscreen-swiper-mode .fullscreen-btn {
  opacity: 0 !important;
  pointer-events: none !important;
  z-index: -1 !important;
  display: none !important;
}

/* 文本框尺寸自适应 */
body.fullscreen-swiper-mode .enhanced-fs-caption-overlay {
  min-height: 30px;
  transition: height 0.3s ease;
}

/* 全局鼠标隐藏控制 - 确保覆盖所有元素 */
body.cursor-hidden,
body.cursor-hidden * {
  cursor: none !important;  /* 强制覆盖所有局部cursor声明 */
}

/* 确保标题在hide-swiper-ui时仍然可见 */
.hide-swiper-ui .slide-caption-container,
.hide-swiper-ui .slide-title {
  opacity: 1 !important;
  pointer-events: auto !important;
  display: flex !important;
}

/* 强制显示轮播图标题 - 最高优先级 */
.swiper.homepage-swiper .slide-caption-container,
body.home .slide-caption-container {
  display: flex !important;
  opacity: 1 !important;
  visibility: visible !important;
  pointer-events: auto !important;
}

.swiper.homepage-swiper .slide-title,
body.home .slide-title {
  display: block !important;
  opacity: 1 !important;
  visibility: visible !important;
  color: #fff !important;
}
</style>
<script>
// Original: 首页UI自动隐藏与鼠标唤出 - Preserved
(function(){
  function hideUI() {
    document.querySelector('.swiper.homepage-swiper')?.classList.add('hide-swiper-ui');
  }
  function showUI() {
    document.querySelector('.swiper.homepage-swiper')?.classList.remove('hide-swiper-ui');
  }
  if (!document.fullscreenElement && !document.body.classList.contains('fullscreen-swiper-mode')) {
    setTimeout(hideUI, 1000);
    const swiperContainer = document.querySelector('.swiper.homepage-swiper');
    if (swiperContainer) {
        swiperContainer.addEventListener('mousemove', showUI);
        swiperContainer.addEventListener('mouseleave', hideUI);
    }
  }
})();

// Original: 全屏打开/关闭 - Preserved and slightly modified
function toggleFullScreen(e) {
  e && e.stopPropagation();

  if (!document.fullscreenElement) {
    document.body.classList.add('fullscreen-swiper-mode');
    document.documentElement.requestFullscreen().then(() => {
        initializeEnhancedFullscreen();
    }).catch(err => {
        document.body.classList.remove('fullscreen-swiper-mode');
    });
  } else {
    if (document.exitFullscreen) {
      document.exitFullscreen(); // fullscreenchange listener will handle termination
    }
  }
}
document.addEventListener('fullscreenchange', () => {
  if (!document.fullscreenElement) {
    document.body.classList.remove('fullscreen-swiper-mode');
    document.body.classList.remove('cursor-hidden');
    terminateEnhancedFullscreen();
  } else {
    if (document.body.classList.contains('fullscreen-swiper-mode') &&
        !document.body.classList.contains('enhanced-fs-active')) {
        initializeEnhancedFullscreen();
    }
  }
});


// ===== FIXED SWIPER INITIALIZATION =====
const swiper = window.swiper = new Swiper('.homepage-swiper', {
  loop: true,
  preloadImages: false,
  lazy: {
      loadPrevNext: true,
      loadPrevNextAmount: 2,
      loadOnTransitionStart: false, // revert to default to prevent race
  },
  autoplay: {
    delay: 5000,
    disableOnInteraction: false,
    pauseOnMouseEnter: true
  },
  speed: 900,
  effect: 'fade',
  fadeEffect: { crossFade: true },
  navigation: {
    nextEl: '.swiper-button-next',
    prevEl: '.swiper-button-prev',
  },
  centeredSlides: true,
  slidesPerView: 1,
  grabCursor: true,
  on: {
      // 初始化时先停表
      init() {
          const self=this;
          setTimeout(()=>{ if(!self.autoplay.running) self.autoplay.start(); },1500);
      },
      slideChangeTransitionEnd() {
          if (document.body.classList.contains('fullscreen-swiper-mode') &&
              document.body.classList.contains('enhanced-fs-active')) {
              handleEnhancedFsSlideChange(this);
          } else { adjustCaptionWidth(); }
      },
      // 保持原有init逻辑
      init: function() {
          adjustCaptionWidth();
          this.slides.forEach(slideEl => {
            const img = slideEl.querySelector('.slide-img');
            if (img && !img.complete) {
                img.addEventListener('load', adjustCaptionWidth);
            }
          });
      }
  }
});


// Original: 点击 & 键盘 切换 (部分保留) - Preserved
let originalLastClick = 0; 
document.addEventListener('click', e => {
  if (document.body.classList.contains('fullscreen-swiper-mode') &&
      !document.body.classList.contains('enhanced-fs-active')) {
    if (e.target.closest('.slide-click-target')) return;
    if (e.target.classList.contains('slide-img') && Date.now()-originalLastClick>350) {
      e.preventDefault();
      window.swiper.slideNext();
      originalLastClick = Date.now();
    }
  }
}, true);

document.addEventListener('keydown', e => {
  // 首页第一层（正常状态）键盘切图 - v2.0.6 修复
  if (!document.body.classList.contains('fullscreen-swiper-mode') && 
      !document.body.classList.contains('enhanced-fs-active')) {
    if (e.key==='ArrowRight') { e.preventDefault(); window.swiper.slideNext(); }
    if (e.key==='ArrowLeft')  { e.preventDefault(); window.swiper.slidePrev(); }
    if (e.key==='f' || e.key==='F') { toggleFullScreen(e); } // F键进入全屏
  }
  // 第二层（普通全屏模式）键盘切图
  else if (document.body.classList.contains('fullscreen-swiper-mode') &&
           !document.body.classList.contains('enhanced-fs-active')) {
    if (e.key==='ArrowRight') { e.preventDefault(); window.swiper.slideNext(); }
    if (e.key==='ArrowLeft')  { e.preventDefault(); window.swiper.slidePrev(); }
    if (e.key==='Escape')     { toggleFullScreen(e); }
  }
});


// Original: 确保标题容器宽度始终与图片一致 - Preserved and improved
function adjustCaptionWidth() {
  if (document.body.classList.contains('fullscreen-swiper-mode')) return;
  document.querySelectorAll('.swiper-slide').forEach(slideEl => {
    const img = slideEl.querySelector('.slide-img');
    const captionContainer = slideEl.querySelector('.slide-caption-container');
    if (img && captionContainer) {
      if (img.complete && img.naturalWidth > 0) {
          captionContainer.style.width = `${img.offsetWidth}px`;
      } else {
          img.addEventListener('load', function onImgLoad() {
              if (!document.body.classList.contains('fullscreen-swiper-mode') && captionContainer) {
                  captionContainer.style.width = `${this.offsetWidth}px`;
              }
              this.removeEventListener('load', onImgLoad);
          });
      }
    }
  });
}
window.addEventListener('resize', adjustCaptionWidth);


// ===== FIXED ENHANCED FULLSCREEN LOGIC =====
let enhancedFsControlsTimeout;
let enhancedFsAutoplayTimeout;
let initialArrowsShownTimeout = null;
let enhancedFsMouseX = 0;
let isMouseInCenter = false;
let isMouseInBottomHalf = false;
let currentActiveSlide = null;
let isAutoplayActive = false;
let mouseIdleTimer = null;
let lastMouseMoveTime = Date.now();
let controlsHideTimer = null; // 控件隐藏计时器
let lastMouseMovePos = { x: 0, y: 0 }; // 记录最后鼠标位置

function initializeEnhancedFullscreen() {
    if (document.body.classList.contains('enhanced-fs-active')) return;
    document.body.classList.add('enhanced-fs-active');

    swiper.autoplay.stop();
    // 重置播放状态
    isAutoplayActive = false;
    document.querySelector('.enhanced-fs-play-btn').textContent = '\u25B6';

    document.addEventListener('mousemove', enhancedFsMouseMoveHandler);
    document.addEventListener('keydown', enhancedFsKeydownHandler);

    // 设置当前活动幻灯片
    currentActiveSlide = swiper.slides[swiper.activeIndex];
    
    // 明确获取所有需要显示的控件
    const playBtn = document.querySelector('.enhanced-fs-play-btn');
    const prevBtn = document.querySelector('.swiper-button-prev');
    const nextBtn = document.querySelector('.swiper-button-next');
    
    // 显示箭头和PLAY按钮2秒
    if (playBtn) playBtn.classList.add('visible');
    if (prevBtn) prevBtn.classList.add('enhanced-fs-arrow-visible');
    if (nextBtn) nextBtn.classList.add('enhanced-fs-arrow-visible');
    
    // 清除任何可能存在的超时
    clearTimeout(initialArrowsShownTimeout);
    clearTimeout(controlsHideTimer);
    
    // 设置2秒后隐藏控件的计时器
    initialArrowsShownTimeout = setTimeout(() => {
        if (playBtn) playBtn.classList.remove('visible');
        if (prevBtn) prevBtn.classList.remove('enhanced-fs-arrow-visible');
        if (nextBtn) nextBtn.classList.remove('enhanced-fs-arrow-visible');
        initialArrowsShownTimeout = null;
    }, 2000);
    
    handleEnhancedFsSlideChange(swiper);
    startMouseIdleCheck(); // 立即开始检测鼠标闲置
}

function terminateEnhancedFullscreen() {
    if (!document.body.classList.contains('enhanced-fs-active')) return;
    document.body.classList.remove('enhanced-fs-active');
    document.body.classList.remove('cursor-hidden');

    document.removeEventListener('mousemove', enhancedFsMouseMoveHandler);
    document.removeEventListener('keydown', enhancedFsKeydownHandler);

    clearTimeout(enhancedFsControlsTimeout);
    clearTimeout(enhancedFsAutoplayTimeout);
    clearTimeout(mouseIdleTimer);
    clearTimeout(initialArrowsShownTimeout);
    clearTimeout(controlsHideTimer);
    
    isAutoplayActive = false;

    document.querySelectorAll('.enhanced-fs-caption-overlay.visible, .enhanced-fs-play-btn.visible').forEach(element => {
        element.classList.remove('visible');
    });
    document.querySelectorAll('.custom-swiper-btn').forEach(arrow => {
        arrow.classList.remove('enhanced-fs-arrow-visible');
    });
}

function startMouseIdleCheck() {
    // 先清除可能存在的计时器
    clearTimeout(mouseIdleTimer);
    
    function checkMouseIdle() {
        const currentTime = Date.now();
        // 如果鼠标停止移动2秒，隐藏鼠标
        if (currentTime - lastMouseMoveTime > 2000) {
            document.body.classList.add('cursor-hidden');
        } else {
            mouseIdleTimer = setTimeout(checkMouseIdle, 200);
        }
    }
    // 立即开始检查
    mouseIdleTimer = setTimeout(checkMouseIdle, 200);
}

function resetMouseIdle() {
    // 显示鼠标
    document.body.classList.remove('cursor-hidden');
    // 重置鼠标闲置计时器
    clearTimeout(mouseIdleTimer);
    startMouseIdleCheck();
}

function toggleAutoplay(event) {
    event.stopPropagation();
    const playBtn = document.querySelector('.enhanced-fs-play-btn');
    
    if (!isAutoplayActive) {
        isAutoplayActive = true;
        playBtn.textContent = '\u23F8'; // 暂停符号
        playBtn.classList.add('visible');
        
        // 2秒后隐藏播放按钮
        clearTimeout(controlsHideTimer);
        controlsHideTimer = setTimeout(() => {
            if (!isMouseMoving()) {
                playBtn.classList.remove('visible');
            }
        }, 2000);
        
        startSlideAutoplay();
    } else {
        isAutoplayActive = false;
        playBtn.textContent = '\u25B6'; // 播放符号
        
        // 2秒后隐藏播放按钮
        clearTimeout(controlsHideTimer);
        controlsHideTimer = setTimeout(() => {
            if (!isMouseMoving() && !isMouseInPlayBtnZone) {
                playBtn.classList.remove('visible');
            }
        }, 2000);
        
        clearTimeout(enhancedFsAutoplayTimeout);
    }
}

// 检查鼠标是否在移动
function isMouseMoving() {
    const currentTime = Date.now();
    return currentTime - lastMouseMoveTime < 100; // 100ms内有移动则认为在移动
}

function startSlideAutoplay() {
    if (!isAutoplayActive) return;
    
    clearTimeout(enhancedFsAutoplayTimeout);
    enhancedFsAutoplayTimeout = setTimeout(() => {
        if (isAutoplayActive) {
            swiper.slideNext();
            startSlideAutoplay();
        }
    }, 3000);
}

// 定义全局变量追踪鼠标是否在播放按钮区域
let isMouseInPlayBtnZone = false;

function enhancedFsMouseMoveHandler(e) {
    if (!document.body.classList.contains('enhanced-fs-active')) return;
    
    // 检查鼠标是否真的移动了
    const hasMoved = (Math.abs(e.clientX - lastMouseMovePos.x) > 3 || 
                      Math.abs(e.clientY - lastMouseMovePos.y) > 3);
    
    if (!hasMoved) return;
    
    // 更新最后鼠标位置
    lastMouseMovePos = { x: e.clientX, y: e.clientY };
    
    // 更新最后鼠标移动时间
    lastMouseMoveTime = Date.now();
    document.body.classList.remove('cursor-hidden');
    
    // 重启鼠标闲置检测
    resetMouseIdle();
    
    if (initialArrowsShownTimeout !== null) return;
    
    enhancedFsMouseX = e.clientX;
    
    const screenWidth = window.innerWidth;
    const screenHeight = window.innerHeight;
    const leftBoundary = screenWidth * 0.2;
    const rightBoundary = screenWidth * 0.8;
    const playBtnArea = {
        top: 0,
        right: screenWidth,
        bottom: screenHeight * 0.125,
        left: screenWidth * 0.875
    };
    
    const isInLeftZone = enhancedFsMouseX < leftBoundary;
    const isInRightZone = enhancedFsMouseX > rightBoundary;
    isMouseInPlayBtnZone = e.clientX > playBtnArea.left && e.clientX < playBtnArea.right &&
                       e.clientY > playBtnArea.top && e.clientY < playBtnArea.bottom;
    
    isMouseInCenter = !(isInLeftZone || isInRightZone);
    isMouseInBottomHalf = e.clientY > screenHeight * 0.6;
    
    // 显示播放按钮
    const playBtn = document.querySelector('.enhanced-fs-play-btn');
    if (playBtn) {
        if (isMouseInPlayBtnZone || isAutoplayActive) {
            playBtn.classList.add('visible');
            
            // 设置2秒后隐藏按钮的计时器
            clearTimeout(controlsHideTimer);
            controlsHideTimer = setTimeout(() => {
                if (!isMouseMoving()) {
                    // 如果是播放状态或者鼠标不在按钮区域，隐藏按钮
                    if (!isMouseInPlayBtnZone && !isAutoplayActive) {
                        playBtn.classList.remove('visible');
                    } else if (isAutoplayActive) {
                        // 播放状态下，无论鼠标位置，2秒后都隐藏
                        playBtn.classList.remove('visible');
                    }
                }
            }, 2000);
        } else {
            playBtn.classList.remove('visible');
        }
    }
    
    // 显示/隐藏文本框
    if (currentActiveSlide) {
        const overlay = currentActiveSlide.querySelector('.slide-img-wrapper .enhanced-fs-caption-overlay');
        if (overlay) {
            if (isMouseInCenter && isMouseInBottomHalf) {
                overlay.classList.add('visible');
                
                // 2秒后隐藏文本框
                clearTimeout(controlsHideTimer);
                controlsHideTimer = setTimeout(() => {
                    if (!isMouseMoving()) {
                        overlay.classList.remove('visible');
                    }
                }, 2000);
            } else {
                overlay.classList.remove('visible');
            }
        }
    }
    
    // 左右箭头逻辑
    const prevBtn = document.querySelector('.swiper-button-prev');
    const nextBtn = document.querySelector('.swiper-button-next');
    
    if (prevBtn && isInLeftZone && !isAutoplayActive) {
        prevBtn.classList.add('enhanced-fs-arrow-visible');
        
        // 2秒后隐藏
        clearTimeout(controlsHideTimer);
        controlsHideTimer = setTimeout(() => {
            if (!isMouseMoving()) {
                prevBtn.classList.remove('enhanced-fs-arrow-visible');
            }
        }, 2000);
    } else if (prevBtn) {
        prevBtn.classList.remove('enhanced-fs-arrow-visible');
    }
    
    if (nextBtn && isInRightZone && !isAutoplayActive) {
        nextBtn.classList.add('enhanced-fs-arrow-visible');
        
        // 2秒后隐藏
        clearTimeout(controlsHideTimer);
        controlsHideTimer = setTimeout(() => {
            if (!isMouseMoving()) {
                nextBtn.classList.remove('enhanced-fs-arrow-visible');
            }
        }, 2000);
    } else if (nextBtn) {
        nextBtn.classList.remove('enhanced-fs-arrow-visible');
    }
}

// 绑定PLAY按钮点击事件
document.querySelectorAll('.enhanced-fs-play-btn').forEach(btn => {
    btn.addEventListener('click', toggleAutoplay);
});

// 修改中心区域点击事件
document.querySelectorAll('.swiper-slide').forEach(slideEl => {
    const centerArea = slideEl.querySelector('.enhanced-fs-center-click-area');
    const captionOverlay = slideEl.querySelector('.slide-img-wrapper .enhanced-fs-caption-overlay');

    if (centerArea && captionOverlay) {
        centerArea.addEventListener('mouseenter', (e) => {
            if (document.body.classList.contains('enhanced-fs-active')) {
                const mouseY = e.clientY;
                const screenHeight = window.innerHeight;
                isMouseInBottomHalf = mouseY > screenHeight * 0.6;
                
                if (isMouseInBottomHalf) {
                    captionOverlay.classList.add('visible');
                }
            }
        });
        
        centerArea.addEventListener('mouseleave', () => {
            if (document.body.classList.contains('enhanced-fs-active')) {
                captionOverlay.classList.remove('visible');
            }
        });
        
        centerArea.addEventListener('click', (e) => {
            if (document.body.classList.contains('enhanced-fs-active')) {
                e.stopPropagation();
                if (isAutoplayActive) {
                    // 如果在自动播放，点击时停止
                    isAutoplayActive = false;
                    clearTimeout(enhancedFsAutoplayTimeout);
                    const playBtn = document.querySelector('.enhanced-fs-play-btn');
                    if (playBtn) {
                        playBtn.textContent = '\u25B6';
                        if (!isMouseInPlayBtnZone) {
                            playBtn.classList.remove('visible');
                        }
                    }
                }
                swiper.slideNext();
            }
        });
    }
});

// ===== FIXED: 箭头显示逻辑 =====
function handleEnhancedFsSlideChange(swiperInstance) {
    if (!document.body.classList.contains('enhanced-fs-active')) return;

    const currentSlideEl = swiperInstance.slides[swiperInstance.activeIndex];
    if (!currentSlideEl) return;
    
    currentActiveSlide = currentSlideEl;

    // 更新文本框内容
    const title = currentSlideEl.dataset.slideTitle || '';
    const caption = currentSlideEl.dataset.slideCaption || '';

    const slideImgWrapper = currentSlideEl.querySelector('.slide-img-wrapper');
    const overlay = slideImgWrapper ? slideImgWrapper.querySelector('.enhanced-fs-caption-overlay') : null;
    
    if (overlay) {
        const titleEl = overlay.querySelector('.enhanced-fs-title');
        const captionEl = overlay.querySelector('.enhanced-fs-caption');
        if (titleEl) titleEl.textContent = title;
        if (captionEl) captionEl.textContent = caption;
        
        // 调整文本框尺寸
        adjustCaptionOverlaySize(currentSlideEl);
        
        // 根据鼠标位置决定是否显示文本框
        if (isMouseInCenter && isMouseInBottomHalf) {
            overlay.classList.add('visible');
        } else {
            overlay.classList.remove('visible');
        }
    }
    
    // 不再显示控制箭头 - 按照需求移除
}

// ===== FIXED: 文本框尺寸自适应 =====
function adjustCaptionOverlaySize(slideEl) {
    const img = slideEl.querySelector('.slide-img');
    const overlay = slideEl.querySelector('.enhanced-fs-caption-overlay');
    if (!img || !overlay) return;

    // 获取图片实际尺寸
    const imgWidth = img.offsetWidth;
    
    // 设置文本框宽度与图片相同
    overlay.style.width = `${imgWidth}px`;
    
    // 获取文本内容
    const titleEl = overlay.querySelector('.enhanced-fs-title');
    const captionEl = overlay.querySelector('.enhanced-fs-caption');
    
    // 如果标题和内容都存在，计算合适的高度
    if (titleEl && captionEl && document.body.classList.contains('fullscreen-swiper-mode')) {
        // 先清除任何预设的高度，让内容自然流动
        overlay.style.height = 'auto';
        
        // 获取内容总高度
        const titleHeight = titleEl.offsetHeight;
        const captionHeight = captionEl.offsetHeight;
        const contentHeight = titleHeight + captionHeight;
        
        // 考虑内边距
        const paddingTop = parseInt(window.getComputedStyle(overlay).paddingTop) || 10;
        const paddingBottom = parseInt(window.getComputedStyle(overlay).paddingBottom) || 20;
        
        // 确保至少有足够的高度显示内容，再增加一些空间
        const minContentHeight = contentHeight + paddingTop + paddingBottom;
        
        // 设置高度为内容高度的1.8倍，但不少于90px (原来是1.2倍，现在增加50%)
        const finalHeight = Math.max(minContentHeight * 1.8, 90);
        overlay.style.height = `${finalHeight}px`;
    }
}

// ===== FIXED: 键盘处理 =====
function enhancedFsKeydownHandler(e) {
    if (!document.body.classList.contains('enhanced-fs-active')) return;
    
    // 当自动播放开启且按下方向键时，停止自动播放
    if (isAutoplayActive && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
        isAutoplayActive = false;
        clearTimeout(enhancedFsAutoplayTimeout);
        const playBtn = document.querySelector('.enhanced-fs-play-btn');
        if (playBtn) {
            playBtn.textContent = '\u25B6';
            if (!isMouseInPlayBtnZone) {
                playBtn.classList.remove('visible');
            }
        }
    }

    if (e.key === 'ArrowRight') { 
        e.preventDefault(); 
        swiper.slideNext(); 
    }
    if (e.key === 'ArrowLeft') { 
        e.preventDefault(); 
        swiper.slidePrev(); 
    }
    if (e.key === 'Escape') { 
        toggleFullScreen(e); 
    }
}

// ===== FIXED: 中心区域交互 =====
document.querySelectorAll('.swiper-slide').forEach(slideEl => {
    const centerArea = slideEl.querySelector('.enhanced-fs-center-click-area');
    const captionOverlay = slideEl.querySelector('.slide-img-wrapper .enhanced-fs-caption-overlay');

    if (centerArea && captionOverlay) {
        centerArea.addEventListener('mouseenter', (e) => {
            if (document.body.classList.contains('enhanced-fs-active')) {
                const mouseY = e.clientY;
                const screenHeight = window.innerHeight;
                isMouseInBottomHalf = mouseY > screenHeight * 0.6;
                
                if (isMouseInBottomHalf) {
                    captionOverlay.classList.add('visible');
                }
            }
        });
        
        centerArea.addEventListener('mouseleave', () => {
            if (document.body.classList.contains('enhanced-fs-active')) {
                captionOverlay.classList.remove('visible');
            }
        });
        
        centerArea.addEventListener('click', (e) => {
            if (document.body.classList.contains('enhanced-fs-active')) {
                e.stopPropagation();
                if (isAutoplayActive) {
                    // 如果在自动播放，点击时停止
                    isAutoplayActive = false;
                    clearTimeout(enhancedFsAutoplayTimeout);
                    const playBtn = document.querySelector('.enhanced-fs-play-btn');
                    if (playBtn) {
                        playBtn.textContent = '\u25B6';
                        if (!isMouseInPlayBtnZone) {
                            playBtn.classList.remove('visible');
                        }
                    }
                }
                swiper.slideNext();
            }
        });
    }
});

// 窗口大小变化时调整文本框
window.addEventListener('resize', () => {
    if (document.body.classList.contains('enhanced-fs-active') && currentActiveSlide) {
        adjustCaptionOverlaySize(currentActiveSlide);
    }
});

// ===== FIXED enhancedFsShowControlsAndResetTimers 函数 =====
function enhancedFsShowControlsAndResetTimers() {
    // 空函数，保留以避免其他地方调用出错
}

// ===== 全新的鼠标闲置检测机制 =====
(function() {
  const IDLE_TIMEOUT = 2000;       // 2秒闲置时间
  const MOVE_THRESHOLD = 2;        // 最小移动阈值（像素）
  
  let idleTimer = null;
  let lastX = null, lastY = null;
  let isInBottomHalf = false;      // 跟踪鼠标是否在屏幕下半部
  
  // 隐藏鼠标
  function hideCursor() {
    document.body.classList.add('cursor-hidden');
    // 在鼠标隐藏后重新检查文本框显示状态
    if (isInBottomHalf) {
      updateCaptionOverlay();
    }
  }
  
  // 重置闲置计时器
  function resetIdle() {
    document.body.classList.remove('cursor-hidden');
    clearTimeout(idleTimer);
    idleTimer = setTimeout(hideCursor, IDLE_TIMEOUT);
  }
  
  // 检测鼠标是否移动超过阈值
  function movedEnough(e) {
    if (lastX === null) { 
      lastX = e.screenX; 
      lastY = e.screenY; 
      return true; 
    }
    
    const dx = Math.abs(e.screenX - lastX);
    const dy = Math.abs(e.screenY - lastY);
    
    if (dx >= MOVE_THRESHOLD || dy >= MOVE_THRESHOLD) {
      lastX = e.screenX;
      lastY = e.screenY;
      return true;
    }
    
    return false;
  }
  
  // 更新文本框显示状态
  function updateCaptionOverlay() {
    if (!document.body.classList.contains('fullscreen-swiper-mode')) return;
    
    const currentSlideEl = swiper.slides[swiper.activeIndex];
    if (!currentSlideEl) return;
    
    const overlay = currentSlideEl.querySelector('.slide-img-wrapper .enhanced-fs-caption-overlay');
    if (!overlay) return;
    
    // 先调整尺寸，确保高度计算正确
    adjustCaptionOverlaySize(currentSlideEl);
    
    // 如果鼠标在屏幕下半部，始终显示文本框，不受鼠标隐藏影响
    if (isInBottomHalf) {
      overlay.classList.add('visible');
      // 直接设置样式，确保覆盖任何CSS过渡效果
      overlay.style.opacity = "1";
      overlay.style.visibility = "visible";
      overlay.style.transition = "none";
    } else {
      overlay.classList.remove('visible');
      overlay.style.opacity = "";
      overlay.style.visibility = "";
      overlay.style.transition = "";
    }
  }
  
  // 覆盖原始的控件隐藏计时器
  if (typeof controlsHideTimer !== 'undefined') {
    clearTimeout(controlsHideTimer);
  }
  
  // 鼠标移动：更新位置信息并处理文本框显示
  window.addEventListener('mousemove', e => {
    if (document.body.classList.contains('fullscreen-swiper-mode')) {
      // 更新鼠标位置信息
      const screenHeight = window.innerHeight;
      isInBottomHalf = e.clientY > screenHeight * 0.5;
      
      // 更新文本框显示
      updateCaptionOverlay();
      
      // 处理鼠标闲置检测
      if (movedEnough(e)) {
        resetIdle();
      }
    }
  });
  
  // 监听轮播切换事件，确保切换后文本框状态正确
  if (typeof swiper !== 'undefined') {
    swiper.on('slideChangeTransitionEnd', function() {
      if (document.body.classList.contains('fullscreen-swiper-mode')) {
        setTimeout(updateCaptionOverlay, 50);
      }
    });
  }
  
  // 点击、滚轮、触摸操作都算作活动
  ['mousedown', 'wheel', 'touchstart'].forEach(ev => 
    window.addEventListener(ev, (e) => {
      if (document.body.classList.contains('fullscreen-swiper-mode')) {
        resetIdle();
        // 确保文本框状态正确
        updateCaptionOverlay();
      }
    })
  );
  
  // 键盘事件特殊处理：方向键不触发鼠标显示，但更新文本框状态
  window.addEventListener('keydown', (e) => {
    if (document.body.classList.contains('fullscreen-swiper-mode')) {
      // 方向键不触发鼠标显示，但需要更新文本框状态
      if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
        // 延迟一点执行，确保轮播已经切换
        setTimeout(updateCaptionOverlay, 100);
      } else {
        resetIdle();
      }
    }
  });
  
  // 仅在全屏模式下启用闲置检测
  function handleFullscreenChange() {
    if (document.fullscreenElement && document.body.classList.contains('fullscreen-swiper-mode')) {
      resetIdle();
      // 获取当前鼠标位置，判断是否在下半屏
      const mouseY = typeof event !== 'undefined' && event.clientY ? event.clientY : 0;
      isInBottomHalf = mouseY > window.innerHeight * 0.5;
      // 初始化文本框状态
      setTimeout(updateCaptionOverlay, 100);
    } else {
      clearTimeout(idleTimer);
      document.body.classList.remove('cursor-hidden');
      isInBottomHalf = false;
    }
  }
  
  // 监听全屏变化
  document.addEventListener('fullscreenchange', handleFullscreenChange);
  
  // 修复与增强现有文本框交互
  document.querySelectorAll('.slide-img-wrapper .enhanced-fs-center-click-area').forEach(area => {
    area.addEventListener('mouseenter', (e) => {
      if (document.body.classList.contains('fullscreen-swiper-mode') && e.clientY > window.innerHeight * 0.5) {
        isInBottomHalf = true;
        updateCaptionOverlay();
      }
    });
  });
})();
</script>

<?php get_footer(); ?>