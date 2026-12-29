<?php
/**
 * Patch S-1a-rev12 — FINAL kill fullscreen-btn & unify idle
 * =========================================================
 * ✔ 彻底 remove `.fullscreen-btn` 元素（MutationObserver 实时清除）
 * ✔ 箭头/播放键/光标 统一 idle 2 s 逻辑，换图后亦生效
 * ✔ 不再使用 .fs-visible 类 → 直接操作 style.opacity
 * ✔ 监听 slideChangeTransitionEnd + Observer，无泄漏
 */
?>
<script>
(()=>{
  const log=(...m)=>console.log('[album-fs]',...m);
  const $= (sel,root=document)=>root.querySelector(sel);
  const $$=(sel,root=document)=>Array.from(root.querySelectorAll(sel));

  /* ===== remove legacy ⛶ immediately & on mutation ===== */
  function purgeLegacy(root=document){
    $$('.fullscreen-btn',root).forEach(el=>el.remove());
  }

  /* ===== idle controls ===== */
  let idleTimer,last={x:0,y:0};
  function showControls(){
    $('.album-play-toggle-btn')?.classList.add('visible');
    setArrowOpacity(1);
    document.body.classList.remove('cursor-hidden');
  }
  function hideControls(){
    $('.album-play-toggle-btn')?.classList.remove('visible');
    setArrowOpacity(0);
    document.body.classList.add('cursor-hidden');
  }
  function resetIdle(){
    showControls();
    clearTimeout(idleTimer);
    idleTimer=setTimeout(hideControls,2000);
  }
  function setArrowOpacity(v){
    $$('.swiper-button-prev, .swiper-button-next').forEach(el=>el.style.opacity=v);
  }

  /* ===== play button ===== */
  function ensurePlayBtn(){
    let btn=$('.album-play-toggle-btn');
    if(btn) return btn;
    btn=document.createElement('button');
    btn.className='album-play-toggle-btn visible';
    btn.setAttribute('aria-label','Toggle autoplay');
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
    btn.innerHTML=svgPlay();
    document.body.appendChild(btn);
    // 暴露到元素上供其他逻辑切换
    btn._setIcon=(state)=>{ btn.innerHTML = (state==='pause')?svgPause():svgPlay(); };
    return btn;
  }
  function togglePlay(){
    const sp=window.albumSwiper, btn=ensurePlayBtn();
    if(!sp?.autoplay) return;
    if(sp.autoplay.running){sp.autoplay.stop(); btn._setIcon?btn._setIcon('play'):(btn.innerHTML='<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><polygon points="8,5 19,12 8,19" fill="currentColor"></polygon></svg>');}
    else{sp.autoplay.start(); btn._setIcon?btn._setIcon('pause'):(btn.innerHTML='<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><rect x="6" y="5" width="4" height="14" fill="currentColor"></rect><rect x="14" y="5" width="4" height="14" fill="currentColor"></rect></svg>');}
    resetIdle();
  }

  /* ===== swipers ===== */
  function onSlideEnd(){
    purgeLegacy();
    setArrowOpacity(0);
    resetIdle();
  }

  /* ===== lifecycle ===== */
  let mo, observerSlideHook;
  function activate(){
    if(document.body.classList.contains('enhanced-fs-active')) return;
    document.body.classList.add('enhanced-fs-active');

    purgeLegacy();                                         // 首帧清除
    ensurePlayBtn();
    setArrowOpacity(0);
    resetIdle();

    // 全局鼠标
    document.addEventListener('mousemove',onMove,false);
    document.addEventListener('click',onClick,false);

    // 观察 slide wrapper 出现新 ⛶
    const wrap=$('#album-lightbox .swiper-wrapper');
    mo=new MutationObserver(muts=>muts.forEach(m=>m.addedNodes.forEach(n=>n.nodeType===1&&purgeLegacy(n))));
    wrap&&mo.observe(wrap,{childList:true,subtree:true});

    // Swiper 结束动画事件
    if(window.albumSwiper){
      window.albumSwiper.on('slideChangeTransitionEnd',onSlideEnd);
      observerSlideHook=true;
    }
    log('active');
  }

  function deactivate(){
    if(!document.body.classList.contains('enhanced-fs-active')) return;
    document.body.classList.remove('enhanced-fs-active','cursor-hidden');
    clearTimeout(idleTimer);
    $('.album-play-toggle-btn')?.remove();

    document.removeEventListener('mousemove',onMove,false);
    document.removeEventListener('click',onClick,false);

    mo?.disconnect();
    if(window.albumSwiper&&observerSlideHook){
      window.albumSwiper.off('slideChangeTransitionEnd',onSlideEnd);
      observerSlideHook=false;
    }
    log('deactive');
  }

  function onMove(e){
    if(Math.abs(e.clientX-last.x)>3||Math.abs(e.clientY-last.y)>3){last={x:e.clientX,y:e.clientY};resetIdle();}
  }
  function onClick(e){ if(e.target.closest('.album-play-toggle-btn')) togglePlay(); }

  new MutationObserver(()=>{
    document.body.classList.contains('album-fs-mode')?activate():deactivate();
  }).observe(document.body,{attributes:true,attributeFilter:['class']});
})();
</script>

<style>
/* 播放按钮 — 透明无底色（与本地一致），避免任何高亮/阴影 */
body.album-fs-mode .album-play-toggle-btn{position:fixed;top:32px;right:32px;width:40px;height:40px;border-radius:50%;font:20px/40px "Helvetica Neue",Helvetica,Arial,sans-serif;color:#fff;background:none;background-color:transparent;background-image:none;border:none;box-shadow:none;cursor:pointer;opacity:0;transition:opacity .25s;z-index:2147483647!important;-webkit-appearance:none;appearance:none;outline:none;-webkit-tap-highlight-color: transparent}
body.album-fs-mode .album-play-toggle-btn.visible{opacity:.7}
body.album-fs-mode .album-play-toggle-btn.visible:hover{opacity:1}

/* 光标隐藏 */
body.album-fs-mode.cursor-hidden,body.album-fs-mode.cursor-hidden *{cursor:none!important}

/* 旧全屏按钮隐藏 (多重保险) */
body.album-fs-mode .fullscreen-btn{display:none!important;opacity:0!important;visibility:hidden!important;pointer-events:none!important}

/* 箭头 › ‹ 默认隐藏 */
body.album-fs-mode .swiper-button-next:after{content:'›';font-size:32px}
body.album-fs-mode .swiper-button-prev:after{content:'‹';font-size:32px}
body.album-fs-mode .swiper-button-next,body.album-fs-mode .swiper-button-prev{opacity:0;transition:opacity .25s}
body.album-fs-mode .swiper-button-next.fs-visible,body.album-fs-mode .swiper-button-prev.fs-visible{opacity:1}
</style> 
