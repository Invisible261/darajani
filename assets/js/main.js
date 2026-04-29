/**
 * Darajani — Main JavaScript
 * Handles navigation, offline detection, language toggle, and shared UI behavior
 */

(function() {
    'use strict';

    // ========== OFFLINE DETECTION ==========
    const offlineBanner = document.getElementById('offlineBanner');
    
    function showOfflineBanner() {
        if (offlineBanner) {
            offlineBanner.classList.add('show');
        }
    }
    
    function hideOfflineBanner() {
        if (offlineBanner) {
            offlineBanner.classList.remove('show');
        }
    }
    
    window.addEventListener('offline', showOfflineBanner);
    window.addEventListener('online', hideOfflineBanner);
    
    if (!navigator.onLine && offlineBanner) {
        showOfflineBanner();
    }

    // ========== NAVIGATION SCROLL EFFECT ==========
    const navbar = document.getElementById('navbar');
    
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 10) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }

    // ========== MOBILE MENU TOGGLE ==========
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const navLinks = document.getElementById('navLinks');
    
    if (hamburgerBtn && navLinks) {
        hamburgerBtn.addEventListener('click', function() {
            navLinks.classList.toggle('open');
            
            // Animate hamburger
            const spans = hamburgerBtn.querySelectorAll('span');
            if (navLinks.classList.contains('open')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(5px, -5px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });
        
        // Close menu when a link is clicked
        navLinks.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                navLinks.classList.remove('open');
                const spans = hamburgerBtn.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            });
        });
    }

    // ========== LANGUAGE TOGGLE ==========
    const langToggle = document.getElementById('langToggle');
    
    if (langToggle) {
        let currentLang = document.documentElement.lang || 'en';
        
        // Initialize from localStorage if available
        const savedLang = localStorage.getItem('darajani_lang');
        if (savedLang) {
            currentLang = savedLang;
            updateLangToggle();
        }
        
        langToggle.addEventListener('click', function() {
            currentLang = currentLang === 'en' ? 'sw' : 'en';
            localStorage.setItem('darajani_lang', currentLang);
            document.documentElement.lang = currentLang;
            updateLangToggle();
            
            // Dispatch custom event for page-specific language handling
            document.dispatchEvent(new CustomEvent('languageChanged', { detail: { lang: currentLang } }));
        });
        
        function updateLangToggle() {
            if (currentLang === 'sw') {
                langToggle.innerHTML = '🇬🇧 EN';
            } else {
                langToggle.innerHTML = '🇹🇿 SW';
            }
        }
    }

    // ========== SMOOTH SCROLL FOR ANCHOR LINKS ==========
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#') return;
            
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // ========== FLASH MESSAGE AUTO-DISMISS ==========
    const flashMessages = document.querySelectorAll('.flash-message');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.opacity = '0';
            msg.style.transform = 'translateY(-10px)';
            setTimeout(function() {
                if (msg.parentNode) {
                    msg.parentNode.removeChild(msg);
                }
            }, 300);
        }, 5000);
    });

    // ========== LAZY LOADING FALLBACK ==========
    if ('loading' in HTMLImageElement.prototype) {
        // Browser supports native lazy loading
        document.querySelectorAll('img[loading="lazy"]').forEach(function(img) {
            img.src = img.dataset.src || img.src;
        });
    } else {
        // Fallback: simple intersection observer for lazy loading
        const lazyImages = document.querySelectorAll('img[data-src]');
        
        if (lazyImages.length > 0) {
            const imageObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            lazyImages.forEach(function(img) {
                imageObserver.observe(img);
            });
        }
    }

    // ========== SCROLL ANIMATIONS ==========
    const animatedElements = document.querySelectorAll('.animate-on-scroll');
    
    if (animatedElements.length > 0) {
        const animationObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    animationObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });
        
        animatedElements.forEach(function(el) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            animationObserver.observe(el);
        });
    }

    console.log('🌿 Darajani — Tanzania\'s Digital Marketplace');
    console.log('Ready to connect.');

})();