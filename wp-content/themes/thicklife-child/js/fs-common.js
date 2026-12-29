// Fs common controller v1.0
(function(window,document){
  if(window.FsController) return; // singleton
  const CTRL={};
  let hideTimer=null;
  const INITIAL_DISPLAY_MS=2000;
  let firstShowDone=false;
  function qs(sel){return document.querySelector(sel);}  
  function $$$(sels){return document.querySelectorAll(sels);}  
  function showControls(){
    clearTimeout(hideTimer);
    document.body.classList.remove('cursor-hidden');
    $$('.fs-arrow, .fs-play-btn, .fs-caption-overlay').forEach(el=>el.classList.add('visible'));
    if(!firstShowDone){
      hideTimer=setTimeout(hideControls,INITIAL_DISPLAY_MS);
      firstShowDone=true;
    }
  }
  function hideControls(){
    $$('.fs-arrow, .fs-play-btn, .fs-caption-overlay').forEach(el=>el.classList.remove('visible'));
  }
  function scheduleHide(){
    clearTimeout(hideTimer);
    hideTimer=setTimeout(hideControls,2000);
  }
  function mouseMove(e){
    showControls();
    scheduleHide();
  }
  CTRL.init=function(){
    document.addEventListener('mousemove',mouseMove);
    // hover show immediate
    ['mouseenter','mouseleave'].forEach(ev=>{
      document.addEventListener(ev,e=>{
        const t=e.target;
        if(t.closest('.fs-arrow')||t.closest('.fs-play-btn')){
          if(ev==='mouseenter') showControls();
          else hideControls();
        }
      });
    });
    showControls();
  };
  window.FsController=CTRL;
})(window,document); 