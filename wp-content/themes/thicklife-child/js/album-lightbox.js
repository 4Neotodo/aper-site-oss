/**
 * album-lightbox.js – Rev-16 (JavaScript字符规范化修复)
 * - 在JavaScript层面应用字符规范化，确保第二层显示正确
 * - 添加normalizeDisplayText函数处理异化字符
 * - 保持所有现有功能不变
 */

// JavaScript版本的字符规范化函数
function normalizeDisplayText(text) {
  if (!text || typeof text !== 'string') {
    return text;
  }
  
  // 字符映射表 - 将异化字符替换为标准字符
  const charMap = {
    // 单引号相关
    '\u2018': "'", // 左单引号
    '\u2019': "'", // 右单引号 (8217)
    '\u201B': "'", // 单低引号
    '`': "'",      // 反引号
    '\u00B4': "'", // 尖锐重音符
    
    // 双引号相关
    '\u201C': '"', // 左双引号
    '\u201D': '"', // 右双引号
    '\u201E': '"', // 双低引号
    '\u201F': '"', // 双高反引号
    
    // 破折号相关
    '\u2014': '-', // 长破折号
    '\u2013': '-', // 短破折号
    
    // 省略号
    '\u2026': '...', // 省略号
    
    // 中文标点符号
    '「': "'",     // 中文左引号
    '」': "'",     // 中文右引号
    '『': '"',     // 中文左双引号
    '』': '"',     // 中文右双引号
    '，': ',',     // 中文逗号
    '。': '.',     // 中文句号
    '：': ':',     // 中文冒号
    '；': ';',     // 中文分号
    '！': '!',     // 中文感叹号
    '？': '?',     // 中文问号
    '（': '(',     // 中文左括号
    '）': ')'      // 中文右括号
  };
  
  // 应用字符映射
  let result = text;
  for (const [from, to] of Object.entries(charMap)) {
    result = result.replace(new RegExp(from, 'g'), to);
  }
  
  // 规范化空白字符
  result = result.replace(/\s+/g, ' ').trim();
  
  return result;
}

/**
 * VideoPlaybackManager - 视频播放管理核心类
 * 负责视频播放状态管理、播放按钮创建和视频元素管理
 */
class VideoPlaybackManager {
  // 播放状态常量
  static STATES = {
    IDLE: 'idle',
    LOADING: 'loading', 
    PLAYING: 'playing',
    PAUSED: 'paused'
  };

  constructor(slideElement) {
    this.slideElement = slideElement;
    this.state = VideoPlaybackManager.STATES.IDLE;
    this.videoElement = null;
    this.playButton = null;
    this.videoSrc = null;
    this.isVideo = false;
    
    // 检测视频类型和获取视频源
    this._detectVideoType();
    
    // 绑定方法上下文
    this._handlePlayButtonClick = this._handlePlayButtonClick.bind(this);
    this._handleVideoLoadStart = this._handleVideoLoadStart.bind(this);
    this._handleVideoCanPlay = this._handleVideoCanPlay.bind(this);
    this._handleVideoPlay = this._handleVideoPlay.bind(this);
    this._handleVideoPause = this._handleVideoPause.bind(this);
    this._handleVideoError = this._handleVideoError.bind(this);
  }

  /**
   * 检测幻灯片是否为视频类型并获取视频源
   */
  _detectVideoType() {
    if (!this.slideElement) return;
    
    this.isVideo = this.slideElement.dataset.type === 'video';
    this.videoSrc = this.slideElement.dataset.videoSrc;
    
    console.log('[VideoPlaybackManager] Video detection:', {
      isVideo: this.isVideo,
      videoSrc: this.videoSrc,
      slideElement: this.slideElement
    });
  }

  /**
   * 创建半透明播放按钮
   * @returns {HTMLElement} 播放按钮元素
   */
  createPlayButton() {
    if (!this.isVideo || this.playButton) return this.playButton;

    const button = document.createElement('div');
    button.className = 'video-play-button';
    // 使用SVG避免Emoji渲染导致的彩色底色
    const svgPlay = () => (
      '<svg viewBox="0 0 24 24" width="48" height="48" aria-hidden="true" focusable="false">'
      + '<polygon points="8,5 19,12 8,19" fill="currentColor"></polygon>'
      + '</svg>'
    );
    const svgPause = () => (
      '<svg viewBox="0 0 24 24" width="48" height="48" aria-hidden="true" focusable="false">'
      + '<rect x="6" y="5" width="4" height="14" fill="currentColor"></rect>'
      + '<rect x="14" y="5" width="4" height="14" fill="currentColor"></rect>'
      + '</svg>'
    );
    const setIcon = (state) => {
      if (!button) return;
      switch(state){
        case 'pause': button.innerHTML = svgPause(); break;
        case 'loading': button.innerHTML = '…'; break; // 简洁文本，避免Emoji
        case 'error': button.innerHTML = '!'; break;
        case 'play':
        default: button.innerHTML = svgPlay();
      }
    };
    setIcon('play');
    button.setAttribute('role', 'button');
    button.setAttribute('tabindex', '0');
    button.setAttribute('aria-label', '播放视频');
    
    // 添加样式
    Object.assign(button.style, {
      position: 'absolute',
      top: '50%',
      left: '50%',
      transform: 'translate(-50%, -50%)',
      width: '80px',
      height: '80px',
      borderRadius: '50%',
      color: 'white',
      border: 'none',
      fontSize: '24px',
      cursor: 'pointer',
      zIndex: '2147483647', // 最高z-index，确保在所有元素之上
      transition: 'all 0.3s ease',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      pointerEvents: 'auto', // 确保可以接收点击事件
      background: 'transparent',
      backgroundColor: 'transparent',
      backgroundImage: 'none',
      boxShadow: 'none',
      outline: 'none'
    });

    // 进一步内联抑制移动端/桌面端高亮（确保线上覆盖顺序差异也能无底色）
    try {
      button.style.setProperty('-webkit-tap-highlight-color', 'transparent', 'important');
    } catch (e) { /* ignore */ }

    // 添加悬停效果
    button.addEventListener('mouseenter', () => {
      button.style.transform = 'translate(-50%, -50%) scale(1.1)';
    });

    button.addEventListener('mouseleave', () => {
      button.style.transform = 'translate(-50%, -50%) scale(1)';
    });
    
    // 绑定点击事件 - 使用箭头函数保持this上下文
    button.addEventListener('click', (event) => this._handlePlayButtonClick(event));
    button.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        this._handlePlayButtonClick(event);
      }
    });

    this.playButton = button;
    // 暴露内部方法供其它流程更新图标
    this._setPlayButtonIcon = (state) => setIcon(state);
    return button;
  }

  /**
   * 创建HTML5视频元素
   * @returns {HTMLVideoElement} 视频元素
   */
  createVideoPlayer() {
    if (!this.isVideo || !this.videoSrc || this.videoElement) return this.videoElement;

    const video = document.createElement('video');
    video.className = 'slide-video';
    video.src = this.videoSrc;
    video.controls = true;
    video.preload = 'metadata';
    
    // 添加样式 - 恢复原始方案
    Object.assign(video.style, {
      position: 'absolute',
      top: '0',
      left: '0',
      width: '100%',
      height: '100%',
      objectFit: 'contain',
      backgroundColor: '#000',
      zIndex: '15',
      display: 'none' // 初始隐藏，播放时显示
    });
    
    // 添加更多视频属性确保兼容性
    video.setAttribute('playsinline', 'true');
    video.setAttribute('webkit-playsinline', 'true');
    video.muted = false; // 确保不是静音
    
    console.log('[VideoPlaybackManager] Video element created with src:', this.videoSrc);

    // 绑定视频事件 - 使用箭头函数保持this上下文
    video.addEventListener('loadstart', () => this._handleVideoLoadStart());
    video.addEventListener('loadedmetadata', () => {
      console.log('[VideoPlaybackManager] Video metadata loaded:', {
        videoWidth: video.videoWidth,
        videoHeight: video.videoHeight,
        duration: video.duration
      });
    });
    video.addEventListener('canplay', () => this._handleVideoCanPlay());
    video.addEventListener('play', () => this._handleVideoPlay());
    video.addEventListener('pause', () => this._handleVideoPause());
    video.addEventListener('ended', () => this._handleVideoEnded());
    video.addEventListener('error', (error) => this._handleVideoError(error));

    this.videoElement = video;
    return video;
  }

  /**
   * 播放按钮点击处理
   */
  _handlePlayButtonClick(event) {
    // 强制阻止所有事件传播
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();
    
    console.log('[VideoPlaybackManager] Play button clicked - implementing video playback');
    console.log('[VideoPlaybackManager] Video source:', this.videoSrc);
    
    // 显示加载状态
    if (this.playButton && this._setPlayButtonIcon) {
      this._setPlayButtonIcon('loading');
      this.playButton.style.backgroundColor = 'transparent';
    }
    
    // 创建视频播放器（如果还没有）
    if (!this.videoElement) {
      this.createVideoPlayer();
      
      // 将视频播放器添加到DOM
      if (this.videoElement) {
        const imgWrapper = this.slideElement.querySelector('.slide-img-wrapper');
        if (imgWrapper) {
          imgWrapper.appendChild(this.videoElement);
          console.log('[VideoPlaybackManager] Video player added to DOM');
        }
      }
    } else {
      // 视频元素已存在，确保它在正确的DOM位置和状态
      console.log('[VideoPlaybackManager] Video element exists, checking state');
      
      const imgWrapper = this.slideElement.querySelector('.slide-img-wrapper');
      if (imgWrapper && !imgWrapper.contains(this.videoElement)) {
        imgWrapper.appendChild(this.videoElement);
        console.log('[VideoPlaybackManager] Re-attached video element to DOM');
      }
      
      // 如果不是从暂停状态恢复，重置播放位置
      if (this.getState() !== VideoPlaybackManager.STATES.PAUSED) {
        this.videoElement.currentTime = 0;
        console.log('[VideoPlaybackManager] Reset video to beginning');
      }
    }
    
    // 验证视频源
    if (!this.videoSrc) {
      console.error('[VideoPlaybackManager] No video source available');
      this._handleVideoError(new Error('No video source'));
      return;
    }

    // 开始播放视频
    if (this.videoElement) {
      this._setState(VideoPlaybackManager.STATES.LOADING);
      
      console.log('[VideoPlaybackManager] Starting video playback:', {
        src: this.videoElement.src,
        readyState: this.videoElement.readyState,
        networkState: this.videoElement.networkState,
        videoWidth: this.videoElement.videoWidth,
        videoHeight: this.videoElement.videoHeight
      });
      
      this.videoElement.play().then(() => {
        console.log('[VideoPlaybackManager] Video playback started successfully');
      }).catch(error => {
        console.error('[VideoPlaybackManager] Play failed:', error);
        console.error('[VideoPlaybackManager] Video element details:', {
          src: this.videoElement.src,
          readyState: this.videoElement.readyState,
          networkState: this.videoElement.networkState,
          error: this.videoElement.error
        });
        this._handleVideoError(error);
      });
    } else {
      console.error('[VideoPlaybackManager] Failed to create video element');
      this._handleVideoError(new Error('Failed to create video element'));
    }
  }

  /**
   * 视频开始加载处理
   */
  _handleVideoLoadStart() {
    console.log('[VideoPlaybackManager] Video load start');
    this._setState(VideoPlaybackManager.STATES.LOADING);
  }

  /**
   * 视频可以播放处理
   */
  _handleVideoCanPlay() {
    console.log('[VideoPlaybackManager] Video can play');
    if (this.state === VideoPlaybackManager.STATES.LOADING) {
      // 等待视频元数据加载完成
      if (this.videoElement.videoWidth === 0 || this.videoElement.videoHeight === 0) {
        console.log('[VideoPlaybackManager] Video dimensions not ready, waiting...');
        // 监听loadedmetadata事件
        this.videoElement.addEventListener('loadedmetadata', () => {
          this._showVideoPlayer();
        }, { once: true });
        return;
      }
      
      this._showVideoPlayer();
    }
  }

  /**
   * 显示视频播放器
   */
  _showVideoPlayer() {
    console.log('[VideoPlaybackManager] Showing video player');
    
    // 隐藏播放按钮
    if (this.playButton) {
      this.playButton.style.display = 'none';
      this._setPlayButtonIcon && this._setPlayButtonIcon('pause');
    }
    
    // 隐藏原始图片：使用 visibility 隐藏以保留容器尺寸（避免再次播放时容器塌陷导致黑屏）
    const originalImg = this.slideElement.querySelector('.slide-img');
    if (originalImg) {
      originalImg.style.visibility = 'hidden';
      originalImg.style.opacity = '0';
      // 不使用 display: none，确保 .slide-img-wrapper 维持尺寸
      console.log('[VideoPlaybackManager] Original image hidden (visibility)');
    }
    
    // 获取容器尺寸
    const imgWrapper = this.slideElement.querySelector('.slide-img-wrapper');
    if (!imgWrapper) {
      console.error('[VideoPlaybackManager] No img-wrapper found');
      return;
    }
    
    // 确保视频元素在正确的容器中
    if (!imgWrapper.contains(this.videoElement)) {
      imgWrapper.appendChild(this.videoElement);
    }
    
    // 确保视频正确显示：占满容器，由 object-fit: contain 控制居中与等比
    Object.assign(this.videoElement.style, {
      display: 'block',
      visibility: 'visible',
      opacity: '1',
      position: 'absolute',
      top: '0',
      left: '0',
      width: '100%',
      height: '100%',
      maxWidth: '100%',
      maxHeight: '100%',
      objectFit: 'contain',
      backgroundColor: '#000',
      zIndex: '15',
      transform: 'none',
      border: 'none'
    });
    
    console.log('[VideoPlaybackManager] Video element styles reset for display:', {
      display: this.videoElement.style.display,
      visibility: this.videoElement.style.visibility,
      opacity: this.videoElement.style.opacity,
      zIndex: this.videoElement.style.zIndex
    });
    
    // 确保容器有正确的定位上下文
    if (imgWrapper) {
      const wrapperStyle = getComputedStyle(imgWrapper);
      if (wrapperStyle.position === 'static') {
        imgWrapper.style.position = 'relative';
        console.log('[VideoPlaybackManager] Set wrapper position to relative');
      }
    }
    
    console.log('[VideoPlaybackManager] Video player displayed with forced dimensions and red border');
    
    // 调试信息：输出视频元素的详细状态
    setTimeout(() => {
      console.log('[VideoPlaybackManager] Video element final state:', {
        src: this.videoElement.src,
        display: this.videoElement.style.display,
        visibility: this.videoElement.style.visibility,
        opacity: this.videoElement.style.opacity,
        zIndex: this.videoElement.style.zIndex,
        width: this.videoElement.offsetWidth,
        height: this.videoElement.offsetHeight,
        clientWidth: this.videoElement.clientWidth,
        clientHeight: this.videoElement.clientHeight,
        parent: this.videoElement.parentElement?.className,
        videoWidth: this.videoElement.videoWidth,
        videoHeight: this.videoElement.videoHeight,
        readyState: this.videoElement.readyState,
        currentTime: this.videoElement.currentTime,
        duration: this.videoElement.duration,
        computedStyle: {
          position: getComputedStyle(this.videoElement).position,
          top: getComputedStyle(this.videoElement).top,
          left: getComputedStyle(this.videoElement).left,
          width: getComputedStyle(this.videoElement).width,
          height: getComputedStyle(this.videoElement).height,
          zIndex: getComputedStyle(this.videoElement).zIndex
        }
      });
      
      // 检查最终位置
      const rect = this.videoElement.getBoundingClientRect();
      console.log('[VideoPlaybackManager] Video final position:', {
        top: rect.top,
        left: rect.left,
        right: rect.right,
        bottom: rect.bottom,
        width: rect.width,
        height: rect.height,
        isVisible: rect.width > 0 && rect.height > 0
      });
      
      // 检查容器状态
      const wrapperRect = imgWrapper.getBoundingClientRect();
      console.log('[VideoPlaybackManager] Container wrapper position:', {
        top: wrapperRect.top,
        left: wrapperRect.left,
        width: wrapperRect.width,
        height: wrapperRect.height
      });
    }, 100);
  }

  /**
   * 视频开始播放处理
   */
  _handleVideoPlay() {
    console.log('[VideoPlaybackManager] Video playing');
    this._setState(VideoPlaybackManager.STATES.PLAYING);
    
    // 兜底：若因二次播放未触发 canplay/loadedmetadata，确保立即展示视频
    if (this.videoElement) {
      const hidden = this.videoElement.style.display === 'none' || this.videoElement.style.visibility === 'hidden' || this.videoElement.style.opacity === '0';
      if (hidden) {
        this._showVideoPlayer();
      }
    }

    // 隐藏播放按钮（防止仍显示在画面中央）
    if (this.playButton) {
      this.playButton.style.display = 'none';
    }
    
    // 暂停轮播自动播放
    if (window.albumSwiper && window.albumSwiper.autoplay) {
      window.albumSwiper.autoplay.stop();
      console.log('[VideoPlaybackManager] Autoplay paused for video');
    }
  }

  /**
   * 视频暂停处理 - 简化版：保持标准HTML5视频行为
   */
  _handleVideoPause() {
    console.log('[VideoPlaybackManager] Video paused - keeping standard behavior');
    this._setState(VideoPlaybackManager.STATES.PAUSED);
    
    // 恢复轮播自动播放
    if (window.albumSwiper && window.albumSwiper.autoplay) {
      window.albumSwiper.autoplay.start();
      console.log('[VideoPlaybackManager] Autoplay resumed after video pause');
    }
    
    // 简化需求：视频暂停时保持在播放画面，不回到feature图
    // 这样可以确保进度条等控制功能正常工作
    console.log('[VideoPlaybackManager] Video paused, maintaining video display for controls');
  }

  /**
   * 视频结束处理
   */
  _handleVideoEnded() {
    console.log('[VideoPlaybackManager] Video ended');
    this._setState(VideoPlaybackManager.STATES.IDLE);
    
    // 恢复轮播自动播放
    if (window.albumSwiper && window.albumSwiper.autoplay) {
      window.albumSwiper.autoplay.start();
      console.log('[VideoPlaybackManager] Autoplay resumed after video ended');
    }
    
    // 视频结束后恢复原始状态
    this._restoreOriginalState();
  }

  /**
   * 停止视频播放
   */
  stopPlayback() {
    if (this.videoElement && !this.videoElement.paused) {
      this.videoElement.pause();
      console.log('[VideoPlaybackManager] Video playback stopped');
    }
    
    // 重置视频元素状态，确保下次播放正常
    if (this.videoElement) {
      // 仅重置到开头，避免立即 load() 造成首帧丢失导致“黑屏有声”
      this.videoElement.currentTime = 0;
    }
    
    this._restoreOriginalState();
  }

  /**
   * 恢复原始状态（显示图片，隐藏视频，显示播放按钮）
   */
  _restoreOriginalState() {
    // 恢复轮播自动播放
    if (window.albumSwiper && window.albumSwiper.autoplay) {
      window.albumSwiper.autoplay.start();
      console.log('[VideoPlaybackManager] Autoplay resumed');
    }
    
    // 显示原始图片（完全恢复可见性）
    const originalImg = this.slideElement.querySelector('.slide-img');
    if (originalImg) {
      originalImg.style.visibility = 'visible';
      originalImg.style.opacity = '1';
      originalImg.style.display = 'block';
    }
    
    // 完全重置视频播放器状态
    if (this.videoElement) {
      this.videoElement.style.display = 'none';
      this.videoElement.style.visibility = 'hidden';
      this.videoElement.style.opacity = '0';
      this.videoElement.style.border = 'none';
      console.log('[VideoPlaybackManager] Video element fully reset');
    }
    
    // 重置播放按钮状态
    if (this.playButton) {
      this.playButton.style.display = 'block';
      this._setPlayButtonIcon && this._setPlayButtonIcon('play');
      this.playButton.style.backgroundColor = 'transparent';
    }
    
    // 重置内部状态
    this._setState(VideoPlaybackManager.STATES.IDLE);
    
    console.log('[VideoPlaybackManager] Original state fully restored');
  }

  /**
   * 视频错误处理
   */
  _handleVideoError(error) {
    console.error('[VideoPlaybackManager] Video error:', error);
    this._setState(VideoPlaybackManager.STATES.IDLE);
    
    // 显示错误信息
    if (this.playButton) {
      this._setPlayButtonIcon && this._setPlayButtonIcon('error');
      this.playButton.style.backgroundColor = 'transparent';
      this.playButton.setAttribute('aria-label', '视频加载失败');
    }
  }

  /**
   * 设置播放状态
   * @param {string} newState 新状态
   */
  _setState(newState) {
    const oldState = this.state;
    this.state = newState;
    console.log(`[VideoPlaybackManager] State changed: ${oldState} -> ${newState}`);
  }

  /**
   * 获取当前播放状态
   * @returns {string} 当前状态
   */
  getState() {
    return this.state;
  }

  /**
   * 检查是否为视频幻灯片
   * @returns {boolean} 是否为视频
   */
  isVideoSlide() {
    return this.isVideo;
  }

  /**
   * 暂停视频播放
   */
  pause() {
    if (this.videoElement && !this.videoElement.paused) {
      this.videoElement.pause();
    }
  }

  /**
   * 恢复视频播放
   */
  resume() {
    if (this.videoElement && this.videoElement.paused && this.state === VideoPlaybackManager.STATES.PAUSED) {
      this.videoElement.play().catch(error => {
        console.error('[VideoPlaybackManager] Resume failed:', error);
      });
    }
  }

  /**
   * 清理资源
   */
  cleanup() {
    // 移除事件监听器
    if (this.playButton) {
      this.playButton.removeEventListener('click', this._handlePlayButtonClick);
      if (this.playButton.parentNode) {
        this.playButton.parentNode.removeChild(this.playButton);
      }
    }

    if (this.videoElement) {
      this.videoElement.removeEventListener('loadstart', this._handleVideoLoadStart);
      this.videoElement.removeEventListener('canplay', this._handleVideoCanPlay);
      this.videoElement.removeEventListener('play', this._handleVideoPlay);
      this.videoElement.removeEventListener('pause', this._handleVideoPause);
      this.videoElement.removeEventListener('ended', this._handleVideoEnded);
      this.videoElement.removeEventListener('error', this._handleVideoError);
      
      // 暂停并清理视频
      this.videoElement.pause();
      this.videoElement.src = '';
      this.videoElement.load();
      
      if (this.videoElement.parentNode) {
        this.videoElement.parentNode.removeChild(this.videoElement);
      }
    }

    // 重置状态
    this.state = VideoPlaybackManager.STATES.IDLE;
    this.videoElement = null;
    this.playButton = null;
    
    console.log('[VideoPlaybackManager] Cleanup completed');
  }
}

(() => {
  const thumbs = document.querySelectorAll('.album-thumb');
  const overlay = document.getElementById('album-lightbox');
  let swiper = null;
  let detachUIListeners = null;

  if (!overlay || !thumbs.length) return;

  /* ---------- Dynamic Caption Width Adjustment (from Homepage) ---------- */
  function adjustCaptionWidth() {
    if (document.body.classList.contains('album-fs-mode')) return;
    
    const slides = overlay.querySelectorAll('.swiper-slide');
    slides.forEach(slideEl => {
      const img = slideEl.querySelector('.slide-img');
      const captionContainer = slideEl.querySelector('.slide-caption-container');
      if (img && captionContainer) {
        if (img.complete && img.naturalWidth > 0) {
          captionContainer.style.width = `${img.offsetWidth}px`;
        } else {
          img.addEventListener('load', function onImgLoad() {
            if (!document.body.classList.contains('album-fs-mode') && captionContainer) {
              captionContainer.style.width = `${this.offsetWidth}px`;
            }
            this.removeEventListener('load', onImgLoad);
          });
        }
      }
    });
  }

  /* ---------- Fullscreen Toggle (Exposed to global scope) ---------- */
  window.albumToggleFullScreen = (e) => {
    e && e.stopPropagation();
    if (!document.fullscreenElement) {
      document.body.classList.add('album-fs-mode');
      document.documentElement.requestFullscreen().catch(err => console.error(err));
    } else {
      if (document.exitFullscreen) document.exitFullscreen();
    }
  };
  
  document.addEventListener('fullscreenchange', () => {
    if (!document.fullscreenElement) {
      document.body.classList.remove('album-fs-mode', 'cursor-hidden');
    }
  });

  /* ---------- Build Slide Structure ---------- */
  function buildSlides() {
    const wrapper = overlay.querySelector('.swiper-wrapper');
    wrapper.innerHTML = '';
    
    thumbs.forEach(t => {
      const originalTitle   = t.dataset.title   || t.title   || '';
      const originalCaption = t.dataset.caption || '';
      
      // 应用字符规范化
      const normalizedTitle = normalizeDisplayText(originalTitle);
      const normalizedCaption = normalizeDisplayText(originalCaption);
      
      // 视频类型检测逻辑
      const isVideo = t.dataset.type === 'video';
      
      const slide = document.createElement('div');
      slide.className = 'swiper-slide';
      // 存储规范化后的数据到dataset，供第三层使用
      slide.dataset.slideTitle   = normalizedTitle;
      slide.dataset.slideCaption = normalizedCaption;
      
      // 为视频幻灯片复制 data-type 和 data-video-src 属性
      slide.dataset.type = t.dataset.type || 'image';
      if (isVideo && t.dataset.videoSrc) {
        slide.dataset.videoSrc = t.dataset.videoSrc;
      }
      
      // Debug logging for verification (can be removed in production)
      if (isVideo) {
        console.log('[album-lightbox] Video slide created:', {
          type: slide.dataset.type,
          videoSrc: slide.dataset.videoSrc,
          title: normalizedTitle
        });
      }
      
      // 创建主体HTML结构（不包含可能有异化字符的部分）
      slide.innerHTML = `
        <div class="slide-content-wrapper">
          <div class="slide-img-box">
            <div class="slide-img-wrapper">
              <img src="${t.dataset.full || t.href || t.src}" alt="${normalizedTitle}" class="slide-img">
              <div class="fullscreen-btn" role="button" tabindex="0" onclick="albumToggleFullScreen(event)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();albumToggleFullScreen(event)}">⛶</div>
              <!-- P1/S‑2 预注入浮层，交由 album‑enhanced‑fs.js 同步 -->
              <div class="enhanced-fs-caption-overlay">
                <div class="enhanced-fs-title"></div>
                <div class="enhanced-fs-caption"></div>
              </div>
              <!-- P1/S‑3 中央热区，交由 album‑enhanced‑fs.js 处理事件 -->
              <div class="enhanced-fs-center-click-area"></div>
            </div>
          </div>
        </div>`;
      
      // 使用DOM方式安全创建caption，使用规范化的数据
      if (normalizedTitle) {
        const captionContainer = document.createElement('div');
        captionContainer.className = 'slide-caption-container';
        
        const titleElement = document.createElement('div');
        titleElement.className = 'slide-title';
        titleElement.textContent = normalizedTitle;
        
        captionContainer.appendChild(titleElement);
        slide.querySelector('.slide-content-wrapper').appendChild(captionContainer);
      }
      
      // 视频播放功能集成 - 第二阶段：完整播放功能
      if (isVideo) {
        // 创建VideoPlaybackManager实例
        const videoManager = new VideoPlaybackManager(slide);
        
        // 延迟添加播放按钮，确保DOM结构完整
        setTimeout(() => {
          const playButton = videoManager.createPlayButton();
          if (playButton) {
            const imgWrapper = slide.querySelector('.slide-img-wrapper');
            if (imgWrapper) {
              // 设置极高的z-index，确保在全屏第三层的 center-click-area 之上
              // center-click-area 的 z-index 为 2147483640，这里设置为 2147483646
              playButton.style.zIndex = '2147483646';
              playButton.style.pointerEvents = 'auto';
              
              imgWrapper.appendChild(playButton);
              console.log('[album-lightbox] Video play button added to slide');
            }
          }
        }, 100);
        
        // 存储videoManager供后续使用
        slide.videoManager = videoManager;
      }
      
      wrapper.appendChild(slide);
    });
  }

  /* ---------- UI Auto-Hide Logic (Exact Homepage Implementation) ---------- */
  function createUIAutoHideManager(swiperContainer) {
    function hideUI() {
      swiperContainer.classList.add('hide-swiper-ui');
    }
    function showUI() {
      swiperContainer.classList.remove('hide-swiper-ui');
    }
    
    // Initial hide after 1 second (like homepage)
    const initialHideTimer = setTimeout(hideUI, 1000);
    
    // Attach mouse event listeners
    swiperContainer.addEventListener('mousemove', showUI);
    swiperContainer.addEventListener('mouseleave', hideUI);
    
    // Return cleanup function
    return () => {
      clearTimeout(initialHideTimer);
      swiperContainer.removeEventListener('mousemove', showUI);
      swiperContainer.removeEventListener('mouseleave', hideUI);
      swiperContainer.classList.remove('hide-swiper-ui');
    };
  }

  /* ---------- Open/Close Lightbox ---------- */
  function openLightbox(startIndex = 0) {
    if (swiper) return;

    buildSlides();
    
    // 显示overlay，使用absolute定位跟随滚动
    overlay.style.display = 'block';
    overlay.style.pointerEvents = 'none';
    overlay.style.position = 'absolute';
    overlay.style.top = '0';
    overlay.style.left = '0';
    overlay.style.width = '100vw';
    overlay.style.minHeight = '100vh'; // 使用minHeight而不是height
    overlay.style.zIndex = '1'; // Lower than header/footer
    
    document.body.classList.add('album-overlay-active');

    const swiperContainer = overlay.querySelector('.album-swiper');
    if (swiperContainer) {
      swiperContainer.style.pointerEvents = 'auto';
    }
    
    swiper = new Swiper(swiperContainer, {
      effect: 'fade',
      loop: thumbs.length > 1,
      fadeEffect: { crossFade: true },
      speed: 900,
      // v2.0.5a: 添加autoplay配置，对齐首页设置
      autoplay: {
        delay: 3000,
        disableOnInteraction: false,
        pauseOnMouseEnter: false,
      },
      navigation: {
        nextEl: overlay.querySelector('.swiper-button-next'),
        prevEl: overlay.querySelector('.swiper-button-prev')
      },
      keyboard: { enabled: true, onlyInViewport: false },
      on: {
        slideChangeTransitionStart: function() {
          // 简化需求B方式：切图时停止播放并回到feature图
          const currentSlide = this.slides[this.previousIndex];
          if (currentSlide && currentSlide.videoManager) {
            const manager = currentSlide.videoManager;
            // 如果视频正在播放、加载或暂停，都停止并恢复到feature图状态
            if (manager.getState() === VideoPlaybackManager.STATES.PLAYING || 
                manager.getState() === VideoPlaybackManager.STATES.LOADING ||
                manager.getState() === VideoPlaybackManager.STATES.PAUSED) {
              console.log(`[Swiper] Stopping video and restoring feature image on slide ${this.previousIndex}`);
              manager.stopPlayback(); // 这会调用_restoreOriginalState()
            }
          }
        },
        slideChangeTransitionEnd: function() {
          adjustCaptionWidth();
        },
        init: function() {
          adjustCaptionWidth();
          // Listen for image load events
          this.slides.forEach(slideEl => {
            const img = slideEl.querySelector('.slide-img');
            if (img && !img.complete) {
              img.addEventListener('load', adjustCaptionWidth);
            }
          });
        }
      }
    });
    
    window.albumSwiper = swiper;           // 暴露到全局供增强脚本使用
    // v2.0.5a: 移除第二层默认暂停，让第二层保持正常播放
    // 第三层全屏模式的暂停逻辑由 album-enhanced-fs.js 负责

    swiper.slideToLoop(startIndex, 0);

    // Start UI auto-hide
    if (swiperContainer) {
      detachUIListeners = createUIAutoHideManager(swiperContainer);
    }
    
    // Listen for window resize
    window.addEventListener('resize', adjustCaptionWidth);
  }

  function closeLightbox() {
    if (!swiper) return;

    // 清理VideoPlaybackManager实例
    const slides = overlay.querySelectorAll('.swiper-slide');
    slides.forEach(slide => {
      if (slide.videoManager) {
        slide.videoManager.cleanup();
        slide.videoManager = null;
        console.log('[album-lightbox] VideoPlaybackManager cleaned up');
      }
    });

    // Cleanup UI listeners
    if (detachUIListeners) {
      detachUIListeners();
      detachUIListeners = null;
    }

    swiper.destroy(true, true);
    swiper = null;
    
    // Reset all styles
    const swiperContainer = overlay.querySelector('.album-swiper');
    if (swiperContainer) swiperContainer.style.pointerEvents = '';
    
    overlay.style.display = 'none';
    overlay.style.pointerEvents = '';
    overlay.style.position = '';
    overlay.style.top = '';
    overlay.style.left = '';
    overlay.style.width = '';
    overlay.style.minHeight = ''; // 重置minHeight
    overlay.style.zIndex = '';
    
    document.body.classList.remove('album-overlay-active');
    window.removeEventListener('resize', adjustCaptionWidth);
  }

  /* ---------- Event Bindings ---------- */
  thumbs.forEach((thumb, i) =>
    thumb.addEventListener('click', e => { e.preventDefault(); openLightbox(i); })
  );

  overlay.querySelector('.lightbox-close')?.addEventListener('click', closeLightbox);

window.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeLightbox();
});
})();
