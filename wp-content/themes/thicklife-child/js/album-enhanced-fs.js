/* --- album-enhanced-fs.js — S-8 rev23 (JavaScript字符规范化修复) ----------------
 * 目标：在第三层也应用字符规范化，确保显示一致性。
 * 修复：从第二层已规范化的textContent获取数据，或直接应用规范化。
 * 思路：
 *   1. 第三层优先从第二层的规范化结果获取数据
 *   2. 如果需要从dataset获取，也应用规范化处理
 *   3. 保持所有现有功能和显隐逻辑不变
 * --------------------------------------------------------------------------- */

// 复制字符规范化函数（与album-lightbox.js保持一致）
function normalizeDisplayText(text) {
  if (!text || typeof text !== 'string') {
    return text;
  }
  
  // 字符映射表 - 将异化字符替换为标准字符  
  const charMap = {
    '\u2018': "'", '\u2019': "'", '\u201B': "'", '`': "'", '\u00B4': "'",
    '\u201C': '"', '\u201D': '"', '\u201E': '"', '\u201F': '"',
    '\u2014': '-', '\u2013': '-', '\u2026': '...',
    '「': "'", '」': "'", '『': '"', '』': '"', '，': ',', '。': '.', 
    '：': ':', '；': ';', '！': '!', '？': '?', '（': '(', '）': ')'
  };
  
  let result = text;
  for (const [from, to] of Object.entries(charMap)) {
    result = result.replace(new RegExp(from, 'g'), to);
  }
  
  return result.replace(/\s+/g, ' ').trim();
}

(()=>{
  const log = (...m)=>console.log('[album-fs]',...m);
  const $  = (s,r=document)=>r.querySelector(s);
  const $$ = (s,r=document)=>Array.from(r.querySelectorAll(s));

  /* ================= constants ================= */
  const ARROWS     = '.swiper-button-prev, .swiper-button-next';
  const IDLE_MS    = 2000;
  const MOVE_THRES = 3;
  const BTN_SEL    = '.pswp__button--fs, button[title="Toggle fullscreen"], .fullscreen-btn';
  const CENTER_AREA_SEL = '.enhanced-fs-center-click-area';

  /* ================ state ===================== */
  let idleTimer, fsBtnObserver=null;
  let last = {x:0, y:0};
  let overlaySyncBound = false; // For P1/S-2
  let centerClickBound = false; // For P1/S-3
  let captionDisplayBound = false; // For P2/S-8
  let isMouseInBottomHalf = false; // P2/S-8 鼠标位置状态

  /* ================ helpers =================== */
  function ensurePlayBtn(){
    let btn = $('.album-play-toggle-btn');
    if(btn) return btn;
    btn = document.createElement('div');
    btn.className = 'album-play-toggle-btn visible';
    btn.setAttribute('aria-label','Toggle autoplay');
    btn.setAttribute('role','button');
    btn.setAttribute('tabindex','0');
    // 使用SVG避免Emoji渲染导致的彩色底色
    const svgPlay = () => (
      '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">'
      + '<polygon points="8,5 19,12 8,19" fill="currentColor"></polygon>'
      + '</svg>'
    );
    const svgPause = () => (
      '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">'
      + '<rect x="6" y="5" width="4" height="14" fill="currentColor"></rect>'
      + '<rect x="14" y="5" width="4" height="14" fill="currentColor"></rect>'
      + '</svg>'
    );
    btn.innerHTML = svgPlay();
    // 内联抑制各类高亮/底色/阴影，确保线上覆盖顺序差异下仍无底色
    Object.assign(btn.style, {
      background: 'transparent',
      backgroundColor: 'transparent',
      backgroundImage: 'none',
      border: 'none',
      boxShadow: 'none',
      outline: 'none'
    });
    try { btn.style.setProperty('-webkit-tap-highlight-color','transparent','important'); } catch(e) { /* ignore */ }
    btn.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        btn.click();
      }
    });
    document.body.appendChild(btn);
    return btn;
  }
  const setArrowVisible = v => $$(ARROWS).forEach(el=>el.style.opacity = v ? '0.7' : '0');
  const hideArrow       = () => setArrowVisible(false);

  /* -------- arrow appearance via runtime CSS (no DOM mutation) -------- */
  let styleTag=null;
  function injectArrowCSS(){
    if(styleTag) return;
    styleTag=document.createElement('style');
    styleTag.id='album-fs-arrow-css';
    styleTag.textContent=`
      body.album-fs-mode .swiper-button-prev:after { content:'\\2039' !important; } /* ‹ */
      body.album-fs-mode .swiper-button-next:after { content:'\\203A' !important; } /* › */
    `;
    document.head.appendChild(styleTag);
  }
  function removeArrowCSS(){
    styleTag?.remove(); styleTag=null;
  }

  /* === ▼ P1/S‑2 Caption Overlay sync begin ▼ === */
  function syncFsOverlay(){
    if(!document.body.classList.contains('album-fs-mode')) return;
    const sp = window.albumSwiper; if(!sp) return;
    const sl = sp.slides[sp.activeIndex]; if(!sl) return;
    const ov = sl.querySelector('.enhanced-fs-caption-overlay'); if(!ov) return;

    /* --- Title & caption sync (直接使用已规范化的dataset数据) --- */
    const title = sl.dataset.slideTitle?.trim() || '';
    const caption = sl.dataset.slideCaption?.trim() || '';

    ov.querySelector('.enhanced-fs-title').textContent = title;
    ov.querySelector('.enhanced-fs-caption').textContent = caption;

    /* 宽度跟随图片 */
    const img = sl.querySelector('.slide-img');
    if(img) ov.style.width = img.offsetWidth + 'px';
  }

  function bindOverlaySync(){
    if(overlaySyncBound || !window.albumSwiper) return;
    syncFsOverlay(); // 首帧立即同步
    window.addEventListener('resize', syncFsOverlay, false);
    window.albumSwiper.on('slideChange', syncFsOverlay);
    overlaySyncBound = true;
  }

  function unbindOverlaySync(){
    if(!overlaySyncBound) return;
    window.removeEventListener('resize', syncFsOverlay, false);
    window.albumSwiper?.off('slideChange', syncFsOverlay);
    overlaySyncBound = false;
  }
  /* === ▲ Caption Overlay sync end ▲ === */

  /* === ▼ P1/S‑3 Center Click Area begin ▼ === */
  function bindCenterClickArea(){
    if(centerClickBound || !window.albumSwiper) return;
    
    const slides = $$(CENTER_AREA_SEL);
    slides.forEach(centerArea => {
      if(!centerArea) return;
      
      const slide = centerArea.closest('.swiper-slide');
      if(!slide) return;
      
      // P2/S-8 v2: Caption显示现在由全局鼠标移动逻辑控制，这里不再处理
      
      // 修复：点击事件不应影响鼠标光标的显示状态
      centerArea.addEventListener('click', (e) => {
        if(!document.body.classList.contains('album-fs-mode')) return;
        
        // 检查点击目标是否是视频播放按钮
        const target = e.target;
        if (target && (target.classList.contains('video-play-button') || target.closest('.video-play-button'))) {
          console.log('[enhanced-fs] Video play button clicked, ignoring center click');
          return; // 不阻止播放按钮事件，也不执行切图
        }
        
        e.stopPropagation();
        
        // 直接执行跳转，不调用resetIdle()
        // 光标显示/隐藏只由鼠标移动(>3px)控制
        window.albumSwiper.slideNext();
      });
    });
    
    centerClickBound = true;
    log('Center Click Area bound');
  }

  function unbindCenterClickArea(){
    if(!centerClickBound) return;
    // 由于事件是在动态创建的元素上绑定的，解绑时可能元素已不存在
    // 这里通过标志位控制，主要在activate/deactivate时管理
    centerClickBound = false;
  }
  /* === ▲ Center Click Area end ▲ === */

  /* === ▼ P2/S‑8 Caption Display Logic v2 begin ▼ === */
  function updateCaptionDisplay(){
    if(!document.body.classList.contains('album-fs-mode')) return;
    const sp = window.albumSwiper; if(!sp) return;
    const currentSlide = sp.slides[sp.activeIndex]; if(!currentSlide) return;
    const overlay = currentSlide.querySelector('.enhanced-fs-caption-overlay'); if(!overlay) return;

    // 对齐首页逻辑：基于鼠标位置显示/隐藏浮层
    if(isMouseInBottomHalf) {
      overlay.classList.add('visible');
    } else {
      overlay.classList.remove('visible');
    }
  }

  function bindCaptionDisplay(){
    if(captionDisplayBound || !window.albumSwiper) return;
    
    // 对齐首页：进入全屏时默认隐藏Caption (假设鼠标在上半部)
    isMouseInBottomHalf = false;
    
    // 立即设置初始状态（隐藏）
    updateCaptionDisplay();
    
    // 监听slideChange事件，确保切换后Caption状态正确
    window.albumSwiper.on('slideChange', updateCaptionDisplay);
    
    captionDisplayBound = true;
    log('Caption Display Logic v2 bound');
  }

  function unbindCaptionDisplay(){
    if(!captionDisplayBound) return;
    
    // 移除slideChange事件监听
    window.albumSwiper?.off('slideChange', updateCaptionDisplay);
    
    // 清理状态
    isMouseInBottomHalf = false;
    captionDisplayBound = false;
  }
  /* === ▲ Caption Display Logic v2 end ▲ === */

  /* -------- legacy ⛶ 临时隐藏 --------------- */
  const blurIfInside = n => n instanceof HTMLElement && n.matches(BTN_SEL) && n.blur();
  function hideLegacy(){
    $$(BTN_SEL).forEach(el=>{
      if(!el.dataset.fsHidden){
        el.dataset.fsHidden='1';
        el.dataset.origDisplay=el.style.display;
        Object.assign(el.style,{display:'none',visibility:'hidden',pointerEvents:'none'});
      }
    });
    blurIfInside(document.activeElement);
  }
  function showLegacy(){
    $$(BTN_SEL).forEach(el=>{
      if(el.dataset.fsHidden){
        el.style.display = el.dataset.origDisplay || '';
        el.style.visibility = '';
        el.style.pointerEvents = '';
        delete el.dataset.fsHidden;
        delete el.dataset.origDisplay;
      }
    });
  }
  function observeFsBtn(){
    if(fsBtnObserver) return;
    const bar = $('.pswp__top-bar') || document.body;
    fsBtnObserver = new MutationObserver(hideLegacy);
    fsBtnObserver.observe(bar,{childList:true,subtree:true});
    hideLegacy();
  }
  const stopObserveFsBtn = () => { fsBtnObserver?.disconnect(); fsBtnObserver=null; };

  /* -------------- idle control ---------------- */
  function resetIdle(){
    ensurePlayBtn().classList.add('visible');
    document.body.classList.remove('cursor-hidden');
    setArrowVisible(true);
    clearTimeout(idleTimer);
    idleTimer = setTimeout(()=>{
      $('.album-play-toggle-btn')?.classList.remove('visible');
      document.body.classList.add('cursor-hidden');
      hideArrow();
    }, IDLE_MS);
  }

  /* -------------- events ---------------------- */
  const onMouseMove = e => {
    if(Math.abs(e.clientX-last.x)>MOVE_THRES || Math.abs(e.clientY-last.y)>MOVE_THRES){
      last={x:e.clientX,y:e.clientY};
      resetIdle();
      
      // P2/S-8 v2: 对齐首页逻辑 - 更新鼠标位置状态和Caption显示
      if(captionDisplayBound) {
        const screenHeight = window.innerHeight;
        const newMouseInBottomHalf = e.clientY > screenHeight * 0.5; // 使用50%阈值
        
        // 只在位置状态改变时更新Caption显示
        if(newMouseInBottomHalf !== isMouseInBottomHalf) {
          isMouseInBottomHalf = newMouseInBottomHalf;
          updateCaptionDisplay();
        }
      }
    }
  };
  const onDocClick = e => {
    const btn = e.target.closest('.album-play-toggle-btn');
    if(!btn) return;
    const sp = window.albumSwiper;
    if(!sp?.autoplay) return;
    sp.autoplay.running ? (sp.autoplay.stop(),btn.innerHTML=('<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><polygon points="8,5 19,12 8,19" fill="currentColor"></polygon></svg>')) : (sp.autoplay.start(),btn.innerHTML=('<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><rect x="6" y="5" width="4" height="14" fill="currentColor"></rect><rect x="14" y="5" width="4" height="14" fill="currentColor"></rect></svg>'));
    resetIdle();
  };

  /* -------------- lifecycle ------------------- */
  function activate(){
    if(document.body.classList.contains('enhanced-fs-active')) return;
    document.body.classList.add('enhanced-fs-active');

    // v2.0.5a: 确保第三层全屏模式默认暂停
    const sp = window.albumSwiper;
    if(sp?.autoplay) {
      sp.autoplay.stop();
      // 确保播放按钮显示为播放状态
      const playBtn = $('.album-play-toggle-btn');
      if(playBtn) playBtn.innerHTML = '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><polygon points="8,5 19,12 8,19" fill="currentColor"></polygon></svg>';
    }

    ensurePlayBtn();
    injectArrowCSS();
    hideArrow();
    observeFsBtn();
    bindOverlaySync();      // Caption Overlay 同步
    bindCenterClickArea();  // Center Click Area 绑定
    bindCaptionDisplay();   // Caption Display Logic v2 绑定

    document.addEventListener('mousemove',onMouseMove,false);
    document.addEventListener('click',    onDocClick,false);
    log('active');
  }
  function deactivate(){
    if(!document.body.classList.contains('enhanced-fs-active')) return;
    document.body.classList.remove('enhanced-fs-active','cursor-hidden');

    clearTimeout(idleTimer);
    $('.album-play-toggle-btn')?.remove();
    removeArrowCSS();

    document.removeEventListener('mousemove',onMouseMove,false);
    document.removeEventListener('click',    onDocClick,false);

    unbindOverlaySync();     // 解除 overlay 绑定
    unbindCenterClickArea(); // 解除中央热区绑定
    unbindCaptionDisplay();  // 解除 Caption Display Logic v2 绑定

    setArrowVisible(true);
    stopObserveFsBtn();
    showLegacy();
    log('deactive');
  }

  new MutationObserver(()=>{
    document.body.classList.contains('album-fs-mode') ? activate() : deactivate();
  }).observe(document.body,{attributes:true,attributeFilter:['class']});
})();
