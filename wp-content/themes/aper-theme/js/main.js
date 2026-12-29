/**
 * Aper主题脚本
 */

document.addEventListener('DOMContentLoaded', function() {
    // 初始化 PhotoSwipe （如果存在Gallery）
    if (document.querySelector('.pswp-gallery')) {
        const lightbox = new PhotoSwipeLightbox({
            gallery: '.pswp-gallery',
            children: 'a',
            pswpModule: PhotoSwipe
        });
        lightbox.init();
    }

    // 添加导航菜单当前项标记
    highlightCurrentNavItem();

    // 添加页面加载动画
    const main = document.querySelector('main');
    if (main) {
        setTimeout(() => {
            main.classList.add('loaded');
        }, 100);
    }
});

/**
 * 标记当前导航菜单项
 */
function highlightCurrentNavItem() {
    const navLinks = document.querySelectorAll('nav a');
    const currentUrl = window.location.href;
    
    navLinks.forEach(link => {
        // 移除所有current-menu-item类
        link.classList.remove('current-menu-item');
        
        // 如果链接匹配当前URL，添加current-menu-item类
        if (currentUrl.includes(link.getAttribute('href'))) {
            link.classList.add('current-menu-item');
        }
        
        // 特殊情况：首页
        if (link.getAttribute('href') === window.location.origin + '/' && 
            currentUrl === window.location.origin + '/') {
            link.classList.add('current-menu-item');
        }
    });
} 