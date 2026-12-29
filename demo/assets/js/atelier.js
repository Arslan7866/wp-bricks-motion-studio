/**
 * Atelier Léman — Dark Mode Editorial Frontend Controller
 * Integrates BricksMotionStudio (motion-engine.js), interactive Material & Lighting
 * Moodboard, FR/EN language switching, project archive filtering, and Commission Brief form.
 */
(function () {
  'use strict';

  const MATERIAL_SPECS = {
    limestone: {
      origin: 'Jura Quarry, Vaud',
      density: '2,480 kg/m³',
      finish: 'Honed Matte Cleft',
      acoustic: 'NRC 0.22 · Thermal Mass'
    },
    oak: {
      origin: 'Fribourg Forest, CH',
      density: '710 kg/m³',
      finish: 'Kiln-Smoked Brushed Oil',
      acoustic: 'NRC 0.64 · Slatted Baffle'
    },
    bronze: {
      origin: 'CuSn8 Architectural Alloy',
      density: '8,800 kg/m³',
      finish: 'Hand-Patinated Champagne',
      acoustic: 'Bespoke Mullion & Joinery'
    }
  };

  function initMotion() {
    if (window.BricksMotionStudio && typeof window.BricksMotionStudio.MotionEngine === 'function') {
      const engine = new window.BricksMotionStudio.MotionEngine({
        preset: 'editorial-spring'
      });
      engine.init(document);
      window.__atelierMotionEngine = engine;
    }

    const reveals = Array.from(document.querySelectorAll('[data-bms-reveal]'));
    const vh = window.innerHeight || 900;
    reveals.forEach((el, idx) => {
      const rect = el.getBoundingClientRect();
      if (rect.top < vh * 1.1) {
        setTimeout(() => el.classList.add('is-revealed'), Math.min(idx * 45, 180));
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
        { threshold: 0.08, rootMargin: '0px 0px -20px 0px' }
      );
      reveals.forEach((el) => {
        if (!el.classList.contains('is-revealed')) observer.observe(el);
      });
    } else {
      reveals.forEach((el) => el.classList.add('is-revealed'));
    }
  }

  function initMoodboard() {
    const stage = document.getElementById('moodboard-stage');
    if (!stage) return;

    const swatchBtns = Array.from(document.querySelectorAll('[data-swatch]'));
    const lightBtns = Array.from(document.querySelectorAll('[data-light-btn]'));
    const elOrigin = document.getElementById('spec-origin');
    const elDensity = document.getElementById('spec-density');
    const elFinish = document.getElementById('spec-finish');
    const elAcoustic = document.getElementById('spec-acoustic');

    swatchBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-swatch');
        const spec = MATERIAL_SPECS[key];
        if (!spec) return;
        swatchBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        if (elOrigin) elOrigin.textContent = spec.origin;
        if (elDensity) elDensity.textContent = spec.density;
        if (elFinish) elFinish.textContent = spec.finish;
        if (elAcoustic) elAcoustic.textContent = spec.acoustic;
      });
    });

    lightBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const mode = btn.getAttribute('data-light-btn');
        lightBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        stage.setAttribute('data-light', mode);
      });
    });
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
        if (text !== null) el.innerHTML = text;
      });
    };

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => applyLang(btn.getAttribute('data-lang-btn')));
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
          countEl.textContent = String(visible).padStart(2, '0') + (visible === 1 ? ' Project' : ' Projects');
        }
      });
    });
  }

  function initInquiryForm() {
    const form = document.getElementById('studio-inquiry-form');
    const status = document.getElementById('inquiry-status');
    const typologyBtns = Array.from(document.querySelectorAll('[data-typology-btn]'));
    const typologyInput = document.getElementById('inq-typology');

    typologyBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        typologyBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        if (typologyInput) typologyInput.value = btn.getAttribute('data-typology-btn');
      });
    });

    if (!form || !status) return;
    form.addEventListener('submit', (ev) => {
      ev.preventDefault();
      const name = (form.querySelector('#inq-name')?.value || '').trim();
      const email = (form.querySelector('#inq-email')?.value || '').trim();
      if (!name || !email) {
        status.textContent = 'Please enter your name and email address.';
        return;
      }
      status.textContent = 'Commission brief logged for ' + name + ' — our Geneva principals will respond within 48 hours.';
      form.reset();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initMoodboard();
    initLanguageSwitch();
    initProjectFilters();
    initInquiryForm();
  });
})();
