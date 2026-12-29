/**
 * Swiper Common (v1.4) — 2025-06-13
 * 依赖：swiper@11
 *
 * 提供：window.initAlbumSwiper(startIndex, thumbs)
 * 说明：不再提前声明 titleEl / captionEl，改成每次回调里即时 querySelector。
 */

window.initAlbumSwiper = function (startIndex, thumbs) {

  const swiper = new Swiper('.album-swiper', {
    effect   : 'fade',
    keyboard : { enabled: true },
    navigation : {
      nextEl: '.swiper-button-next',
      prevEl: '.swiper-button-prev'
    },
    on : {
      init       : updateCap,
      slideChange: updateCap
    }
  });

  swiper.slideTo(startIndex);

  /* -------- 更新标题 / 说明 -------- */
  function updateCap(sw) {
    // sw = 当前 Swiper 实例（回调第 1 参数 or this）
    const t = thumbs[ sw.realIndex ];
    if (!t) return;

    const titleEl   = document.getElementById('album-slide-title');
    const captionEl = document.getElementById('album-slide-caption');
    if (!titleEl || !captionEl) return;       // DOM 尚未渲染时直接返回

    titleEl.textContent   = t.dataset.title   || '';
    captionEl.textContent = t.dataset.caption || '';
  }

  return swiper;
};

/* -------- 动态计算相册可用高度，写进 CSS 变量 -------- */
function setViewportVars() {
  const headerH = document.querySelector('header')?.offsetHeight || 0;
  const footerH = document.querySelector('footer')?.offsetHeight || 0;

  const root = document.documentElement.style;
  root.setProperty('--hdr', `${headerH}px`);
  root.setProperty('--ftr', `${footerH}px`);
}

window.addEventListener('resize', setViewportVars);
document.addEventListener('DOMContentLoaded', setViewportVars);
