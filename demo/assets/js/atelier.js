/**
 * Atelier Léman — Editorial Frontend Controller
 * Connects the commercial website directly to BricksMotionStudio (motion-engine.js)
 * for GPU-composited scroll reveals, subtle parallax framing, and magnetic editorial links.
 */
(function () {
  'use strict';

  function initMotion() {
    if (window.BricksMotionStudio && typeof window.BricksMotionStudio.MotionEngine === 'function') {
      const engine = new window.BricksMotionStudio.MotionEngine({
        preset: 'editorial-spring'
      });
      engine.init(document);
      window.__atelierMotionEngine = engine;
    }

    // Ensure above-the-fold and in-viewport elements settle smoothly on first paint
    const reveals = Array.from(document.querySelectorAll('[data-bms-reveal]'));
    const vh = window.innerHeight || 900;
    reveals.forEach((el, idx) => {
      const rect = el.getBoundingClientRect();
      if (rect.top < vh * 1.05) {
        const delay = Math.min(idx * 55, 240);
        setTimeout(() => el.classList.add('is-revealed'), delay);
      }
    });

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-revealed');
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
      );
      reveals.forEach((el) => {
        if (!el.classList.contains('is-revealed')) {
          observer.observe(el);
        }
      });
    } else {
      reveals.forEach((el) => el.classList.add('is-revealed'));
    }
  }

  function initLanguageSwitch() {
    const buttons = Array.from(document.querySelectorAll('[data-lang-btn]'));
    if (!buttons.length) return;

    const applyLang = (lang) => {
      document.documentElement.lang = lang;
      buttons.forEach((btn) => {
        btn.classList.toggle('is-active', btn.getAttribute('data-lang-btn') === lang);
      });
      document.querySelectorAll('[data-i18n-en]').forEach((el) => {
        const text = el.getAttribute(lang === 'fr' ? 'data-i18n-fr' : 'data-i18n-en');
        if (text !== null) {
          el.innerHTML = text;
        }
      });
    };

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const lang = btn.getAttribute('data-lang-btn');
        applyLang(lang);
      });
    });
  }

  function initProjectFilters() {
    const filterButtons = Array.from(document.querySelectorAll('[data-filter]'));
    const items = Array.from(document.querySelectorAll('[data-category]'));
    const countEl = document.getElementById('archive-count');
    if (!filterButtons.length || !items.length) return;

    filterButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const category = btn.getAttribute('data-filter');
        filterButtons.forEach((b) => b.classList.toggle('is-active', b === btn));

        let visible = 0;
        items.forEach((item) => {
          const match = category === 'all' || item.getAttribute('data-category') === category;
          item.classList.toggle('is-hidden', !match);
          if (match) {
            visible += 1;
            item.classList.add('is-revealed');
          }
        });

        if (countEl) {
          const padded = String(visible).padStart(2, '0');
          countEl.textContent = padded + (visible === 1 ? ' Project' : ' Projects');
        }
      });
    });
  }

  function initInquiryForm() {
    const form = document.getElementById('studio-inquiry-form');
    const status = document.getElementById('inquiry-status');
    if (!form || !status) return;

    form.addEventListener('submit', (ev) => {
      ev.preventDefault();
      const name = (form.querySelector('#inq-name')?.value || '').trim();
      const email = (form.querySelector('#inq-email')?.value || '').trim();
      if (!name || !email) {
        status.textContent = 'Please enter your name and email address.';
        return;
      }
      status.textContent =
        'Thank you, ' + name + '. Your project inquiry has been logged for our Geneva studio.';
      form.reset();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initLanguageSwitch();
    initProjectFilters();
    initInquiryForm();
  });
})();
