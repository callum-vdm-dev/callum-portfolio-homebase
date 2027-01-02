document.addEventListener('DOMContentLoaded', function () {
    // Initialize syntax highlighting on public content blocks.
    if (typeof hljs !== 'undefined') {
        hljs.highlightAll();
        document.querySelectorAll('.content-dark .ql-code-block').forEach(function (el) {
            if (!el.classList.contains('hljs')) {
                hljs.highlightElement(el);
            }
        });
    }

    // Smooth-scroll or navigate to homepage contact section.
    const contactLink = document.querySelector('.scroll-to-contact');
    if (contactLink) {
        const homeUrl = contactLink.getAttribute('data-home-url') || '/';
        contactLink.addEventListener('click', function (e) {
            const currentPath = window.location.pathname;
            const isHome = currentPath === '/' || currentPath === homeUrl;

            if (isHome) {
                e.preventDefault();
                const contactSection = document.getElementById('custom-section');
                if (contactSection) {
                    contactSection.scrollIntoView({ behavior: 'smooth' });
                }
            } else {
                contactLink.setAttribute('href', homeUrl + '#custom-section');
            }
        });
    }

    // Mobile navigation drawer toggle.
    const toggle = document.querySelector('.navbar-toggle');
    const menu = document.querySelector('.navbar-menu');
    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            menu.classList.toggle('show');
        });
    }

    // Click-to-dismiss flash alerts without inline onclick handlers.
    document.addEventListener('click', function (e) {
        const flashEl = e.target.closest('[data-flash-dismiss="true"]');
        if (flashEl) {
            flashEl.classList.add('hidden', 'd-none');
        }
    });

    // Scroll-to-top button behavior.
    const scrollBtn = document.getElementById('scrollTopBtn');
    if (scrollBtn) {
        window.addEventListener('scroll', function () {
            const scrollTop = window.scrollY;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            if (docHeight <= 0) {
                scrollBtn.classList.remove('visible');
                return;
            }
            const scrollPercent = scrollTop / docHeight;
            if (scrollPercent >= 0.80) {
                scrollBtn.classList.add('visible');
            } else {
                scrollBtn.classList.remove('visible');
            }
        });

        function slowScrollToTop(duration) {
            const start = window.scrollY;
            const startTime = performance.now();

            function scrollStep(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const ease = 1 - Math.pow(1 - progress, 3);

                window.scrollTo(0, start * (1 - ease));

                if (progress < 1) {
                    requestAnimationFrame(scrollStep);
                }
            }

            requestAnimationFrame(scrollStep);
        }

        scrollBtn.addEventListener('click', function (e) {
            e.preventDefault();
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                window.scrollTo(0, 0);
            } else {
                slowScrollToTop(2000);
            }
        });
    }
});
