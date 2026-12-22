/* ===========================================================================
   ExploreNepal — progressive enhancement (vanilla JS, no dependencies)
   Everything here is optional: the site works with JavaScript disabled.
   =========================================================================== */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        /* ---------------------------------------------------- mobile nav */
        var toggle = document.querySelector('[data-nav-toggle]');
        var nav = document.getElementById('mainNav');
        if (toggle && nav) {
            toggle.addEventListener('click', function () {
                var open = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            // Close the menu when a link is clicked (mobile).
            nav.addEventListener('click', function (event) {
                if (event.target.tagName === 'A' && window.innerWidth <= 860) {
                    nav.classList.remove('is-open');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        /* ---------------------------------------------------- flash dismiss */
        document.querySelectorAll('.flash-close').forEach(function (button) {
            button.addEventListener('click', function () {
                var flash = button.closest('.flash');
                if (flash) {
                    flash.style.transition = 'opacity .2s ease';
                    flash.style.opacity = '0';
                    setTimeout(function () { flash.remove(); }, 200);
                }
            });
        });

        // Auto-hide success messages after a while.
        document.querySelectorAll('.flash-success').forEach(function (flash) {
            setTimeout(function () {
                flash.style.transition = 'opacity .4s ease';
                flash.style.opacity = '0';
                setTimeout(function () { flash.remove(); }, 400);
            }, 6000);
        });

        /* ---------------------------------------------------- confirm actions */
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });

        /* ---------------------------------------------------- checkbox pills */
        document.querySelectorAll('.checkbox-pill input[type="checkbox"]').forEach(function (input) {
            var sync = function () {
                input.closest('.checkbox-pill').classList.toggle('is-checked', input.checked);
            };
            input.addEventListener('change', sync);
            sync();
        });

        /* ---------------------------------------------------- back to top */
        var backToTop = document.getElementById('backToTop');
        if (backToTop) {
            var onScroll = function () {
                backToTop.classList.toggle('is-visible', window.scrollY > 500);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
            backToTop.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        /* ---------------------------------------------------- favourite buttons */
        // Give instant visual feedback; the form still posts normally.
        document.querySelectorAll('form .js-favorite').forEach(function (button) {
            button.addEventListener('click', function () {
                button.classList.toggle('is-active');
            });
        });

        /* ---------------------------------------------------- hero quick search */
        var heroForm = document.querySelector('.hero-search');
        if (heroForm) {
            var input = heroForm.querySelector('input[name="q"]');
            if (input) {
                window.setTimeout(function () { input.focus(); }, 400);
            }
        }

        /* ---------------------------------------------------- route planner stops */
        var routeForm = document.getElementById('routeForm');
        if (routeForm) {
            var stops = routeForm.querySelectorAll('input[name="stops[]"]');
            stops.forEach(function (stop, index) {
                // Reveal the next stop field once the current one is filled in.
                stop.addEventListener('input', function () {
                    if (stop.value.trim() !== '' && stops[index + 1]) {
                        stops[index + 1].closest('.form-group').style.opacity = '1';
                    }
                });
                if (index > 0 && stop.value.trim() === '') {
                    stop.closest('.form-group').style.opacity = '.7';
                }
            });
        }

        /* ---------------------------------------------------- lazy image fallback */
        document.querySelectorAll('img').forEach(function (img) {
            img.addEventListener('error', function () {
                img.style.background = '#e3eefa';
                img.style.minHeight = '120px';
                img.alt = img.alt || 'Image unavailable';
            });
        });
    });
})();
