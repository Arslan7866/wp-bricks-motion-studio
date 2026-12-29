/**
 * Bricks Motion Studio — Zero-jQuery Vanilla ES6 Frontend Motion Runtime
 *
 * Implements:
 * - Hooke's law damped harmonic oscillator (SpringSolver)
 * - IntersectionObserver scroll-choreographed reveals with stagger queues
 * - GPU-composited parallax layers (translate3d only)
 * - Magnetic CTA buttons with spring return
 * - Pointer-tracked specular card glow
 * - Live FPS & GPU composite monitor
 * - Automatic prefers-reduced-motion graceful degradation
 *
 * @author Arsalan Akram
 * @license MIT
 */
(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  }
  if (root) {
    root.BricksMotionStudio = api;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  const DEFAULT_PRESETS = {
    'editorial-spring': {
      slug: 'editorial-spring',
      label: 'Editorial Spring',
      stiffness: 190,
      damping: 24,
      mass: 1.0,
      staggerMs: 75,
      scrollThreshold: 0.18,
      parallaxDepth: 0.28,
      translateY: 36,
      scaleFrom: 0.96,
      reducedMotion: 'fade'
    },
    'magnetic-parallax': {
      slug: 'magnetic-parallax',
      label: 'Magnetic Parallax',
      stiffness: 260,
      damping: 22,
      mass: 0.9,
      staggerMs: 60,
      scrollThreshold: 0.15,
      parallaxDepth: 0.48,
      translateY: 48,
      scaleFrom: 0.94,
      reducedMotion: 'fade'
    },
    'swiss-stagger': {
      slug: 'swiss-stagger',
      label: 'Swiss Stagger',
      stiffness: 310,
      damping: 35,
      mass: 1.0,
      staggerMs: 50,
      scrollThreshold: 0.20,
      parallaxDepth: 0.16,
      translateY: 26,
      scaleFrom: 0.98,
      reducedMotion: 'opacity-only'
    },
    'reduced-motion': {
      slug: 'reduced-motion',
      label: 'Reduced Motion',
      stiffness: 220,
      damping: 36,
      mass: 1.0,
      staggerMs: 0,
      scrollThreshold: 0.10,
      parallaxDepth: 0.0,
      translateY: 0,
      scaleFrom: 1.0,
      reducedMotion: 'instant'
    }
  };

  /**
   * Hooke's Law Damped Harmonic Oscillator:
   *   F_spring  = -k * (x - target)
   *   F_damper  = -c * v
   *   a         = (F_spring + F_damper) / m
   */
  class SpringSolver {
    constructor(options = {}) {
      this.stiffness = Number.isFinite(options.stiffness) ? options.stiffness : 190;
      this.damping = Number.isFinite(options.damping) ? options.damping : 24;
      this.mass = Number.isFinite(options.mass) && options.mass > 0 ? options.mass : 1.0;
      this.precision = Number.isFinite(options.precision) ? options.precision : 0.001;
      this.position = Number.isFinite(options.initial) ? options.initial : 0;
      this.target = Number.isFinite(options.target) ? options.target : this.position;
      this.velocity = 0;
    }

    configure({ stiffness, damping, mass } = {}) {
      if (Number.isFinite(stiffness)) this.stiffness = Math.max(20, Math.min(800, stiffness));
      if (Number.isFinite(damping)) this.damping = Math.max(2, Math.min(120, damping));
      if (Number.isFinite(mass) && mass > 0) this.mass = Math.max(0.1, Math.min(10, mass));
    }

    setTarget(nextTarget) {
      this.target = nextTarget;
    }

    reset(position, target = position) {
      this.position = position;
      this.target = target;
      this.velocity = 0;
    }

    /**
     * Advance the oscillator by dt seconds using semi-implicit Euler integration
     * with sub-stepping for numerical stability at any frame rate.
     */
    step(dtSeconds) {
      const clampedDt = Math.min(Math.max(dtSeconds, 0), 0.064);
      const maxSubStep = 1 / 120;
      let remaining = clampedDt;

      while (remaining > 0) {
        const h = Math.min(remaining, maxSubStep);
        const displacement = this.position - this.target;
        const springForce = -this.stiffness * displacement;
        const dampingForce = -this.damping * this.velocity;
        const acceleration = (springForce + dampingForce) / this.mass;

        this.velocity += acceleration * h;
        this.position += this.velocity * h;
        remaining -= h;
      }

      if (this.isSettled()) {
        this.position = this.target;
        this.velocity = 0;
      }

      return this.position;
    }

    isSettled() {
      return (
        Math.abs(this.target - this.position) <= this.precision &&
        Math.abs(this.velocity) <= this.precision
      );
    }

    dampingRatio() {
      return this.damping / (2 * Math.sqrt(this.stiffness * this.mass));
    }

    /**
     * Sample a normalized 0 -> 1 curve for SVG visualizer rendering.
     */
    sampleCurve(steps = 64, durationSeconds = 1.1) {
      const probe = new SpringSolver({
        stiffness: this.stiffness,
        damping: this.damping,
        mass: this.mass,
        initial: 0,
        target: 1,
        precision: 0.0001
      });
      const dt = durationSeconds / Math.max(1, steps);
      const points = [];
      for (let i = 0; i <= steps; i++) {
        points.push({
          t: Number((i / steps).toFixed(4)),
          value: Number(probe.position.toFixed(4))
        });
        probe.step(dt);
      }
      return points;
    }
  }

  /**
   * Compute deterministic stagger delay in milliseconds, honoring reduced-motion.
   */
  function computeStaggerDelay(index, staggerMs, reducedMotion = false) {
    if (reducedMotion || index <= 0 || staggerMs <= 0) {
      return 0;
    }
    const safeIndex = Math.max(0, Math.floor(index));
    const safeStagger = Math.max(0, Math.min(500, staggerMs));
    return safeIndex * safeStagger;
  }

  /**
   * Compute GPU parallax Y offset in pixels, clamped to prevent over-travel.
   */
  function computeParallaxOffset(viewportProgress, depth, maxTravelPx = 56, reducedMotion = false) {
    if (reducedMotion || depth <= 0) {
      return 0;
    }
    const clampedProgress = Math.max(-1, Math.min(1, viewportProgress));
    const clampedDepth = Math.max(0, Math.min(1, depth));
    return Number((clampedProgress * clampedDepth * maxTravelPx).toFixed(2));
  }

  /**
   * Main DOM motion orchestrator.
   */
  class MotionEngine {
    constructor(options = {}) {
      this.presets = Object.assign({}, DEFAULT_PRESETS, options.presets || {});
      this.activePreset = this.presets[options.initialPreset] || this.presets['editorial-spring'];
      this.stiffness = this.activePreset.stiffness;
      this.damping = this.activePreset.damping;
      this.mass = this.activePreset.mass;
      this.forceReducedMotion = Boolean(options.forceReducedMotion);
      this.osReducedMotion = typeof window !== 'undefined' && window.matchMedia
        ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
        : false;

      this.activeSprings = new Set();
      this.parallaxNodes = [];
      this.magneticBindings = [];
      this.revealObserver = null;
      this.rafId = null;
      this.lastFrameTime = 0;
      this.fpsFrames = 0;
      this.fpsLastSample = 0;
      this.currentFps = 60;
      this.onTelemetry = typeof options.onTelemetry === 'function' ? options.onTelemetry : null;
    }

    isReducedMotion() {
      return this.forceReducedMotion || this.osReducedMotion || this.activePreset.slug === 'reduced-motion';
    }

    init(root = typeof document !== 'undefined' ? document : null) {
      if (!root) return;
      this.root = root;
      this.applyRootTokens();
      this.setupRevealObserver();
      this.setupParallaxLayers();
      this.setupMagneticButtons();
      this.setupSpecularCards();
      this.startLoop();
    }

    setPreset(slug) {
      const next = this.presets[slug];
      if (!next) return this.activePreset;
      this.activePreset = next;
      this.stiffness = next.stiffness;
      this.damping = next.damping;
      this.mass = next.mass;
      this.forceReducedMotion = slug === 'reduced-motion';
      this.applyRootTokens();
      this.emitTelemetry();
      return next;
    }

    setSpringParams({ stiffness, damping, mass } = {}) {
      if (Number.isFinite(stiffness)) this.stiffness = Math.max(20, Math.min(800, stiffness));
      if (Number.isFinite(damping)) this.damping = Math.max(2, Math.min(120, damping));
      if (Number.isFinite(mass) && mass > 0) this.mass = Math.max(0.1, Math.min(10, mass));
      this.applyRootTokens();
      this.emitTelemetry();
    }

    applyRootTokens() {
      if (typeof document === 'undefined') return;
      const docEl = document.documentElement;
      docEl.setAttribute('data-bms-active-preset', this.activePreset.slug);
      docEl.style.setProperty('--bms-stiffness', String(this.stiffness));
      docEl.style.setProperty('--bms-damping', String(this.damping));
      docEl.style.setProperty('--bms-stagger', (this.isReducedMotion() ? 0 : this.activePreset.staggerMs) + 'ms');
      docEl.style.setProperty('--bms-parallax-depth', String(this.isReducedMotion() ? 0 : this.activePreset.parallaxDepth));
    }

    setupRevealObserver() {
      if (!this.root) return;
      const nodes = Array.from(this.root.querySelectorAll('[data-bms-reveal]'));
      if (typeof IntersectionObserver === 'undefined') {
        nodes.forEach((node) => this.animateReveal(node, 0));
        return;
      }

      if (this.revealObserver) {
        this.revealObserver.disconnect();
      }

      this.revealObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const node = entry.target;
            const index = Number(node.getAttribute('data-bms-stagger-index') || 0);
            const delay = computeStaggerDelay(index, this.activePreset.staggerMs, this.isReducedMotion());
            this.animateReveal(node, delay);
            this.revealObserver.unobserve(node);
          });
        },
        { threshold: this.activePreset.scrollThreshold, rootMargin: '0px 0px -4% 0px' }
      );

      nodes.forEach((node) => {
        if (!node.classList.contains('bms-revealed')) {
          this.revealObserver.observe(node);
        }
      });
    }

    animateReveal(node, delayMs = 0) {
      const reduced = this.isReducedMotion();
      const startY = reduced ? 0 : this.activePreset.translateY;
      const startScale = reduced ? 1 : this.activePreset.scaleFrom;

      node.style.opacity = '0';
      node.style.transform = 'translate3d(0, ' + startY + 'px, 0) scale(' + startScale + ')';

      const launch = () => {
        if (reduced) {
          node.style.transition = 'opacity 180ms ease-out';
          node.style.opacity = '1';
          node.style.transform = 'translate3d(0, 0, 0) scale(1)';
          node.classList.add('bms-revealed');
          return;
        }

        node.style.transition = 'none';
        const solver = new SpringSolver({
          stiffness: this.stiffness,
          damping: this.damping,
          mass: this.mass,
          initial: 0,
          target: 1,
          precision: 0.0015
        });

        this.activeSprings.add({
          solver,
          onUpdate: (progress) => {
            const clampedOpacity = Math.max(0, Math.min(1, progress * 1.25));
            const currentY = startY * (1 - progress);
            const currentScale = startScale + (1 - startScale) * progress;
            node.style.opacity = clampedOpacity.toFixed(3);
            node.style.transform =
              'translate3d(0, ' + currentY.toFixed(2) + 'px, 0) scale(' + currentScale.toFixed(4) + ')';
          },
          onComplete: () => {
            node.style.opacity = '1';
            node.style.transform = 'translate3d(0, 0, 0) scale(1)';
            node.classList.add('bms-revealed');
          }
        });
      };

      if (delayMs > 0) {
        setTimeout(launch, delayMs);
      } else {
        launch();
      }
    }

    replayAll() {
      if (!this.root) return;
      const nodes = Array.from(this.root.querySelectorAll('[data-bms-reveal]'));
      nodes.forEach((node, idx) => {
        node.classList.remove('bms-revealed');
        const staggerAttr = node.getAttribute('data-bms-stagger-index');
        const order = staggerAttr !== null ? Number(staggerAttr) : Math.min(idx, 6);
        const rect = node.getBoundingClientRect();
        const inView = rect.top < window.innerHeight * 1.05 && rect.bottom > -40;
        if (inView) {
          const delay = computeStaggerDelay(order, this.activePreset.staggerMs, this.isReducedMotion());
          this.animateReveal(node, delay);
        }
      });
      this.setupRevealObserver();
    }

    setupParallaxLayers() {
      if (!this.root) return;
      this.parallaxNodes = Array.from(this.root.querySelectorAll('[data-bms-parallax-layer]')).map((el) => ({
        el,
        depth: parseFloat(el.getAttribute('data-bms-parallax-layer') || '0.25')
      }));
    }

    updateParallax() {
      if (typeof window === 'undefined' || this.parallaxNodes.length === 0) return;
      const vh = window.innerHeight || 900;
      const reduced = this.isReducedMotion();
      const globalMultiplier = this.activePreset.parallaxDepth > 0 ? this.activePreset.parallaxDepth / 0.28 : 0;

      for (const item of this.parallaxNodes) {
        const rect = item.el.getBoundingClientRect();
        const centerOffset = (rect.top + rect.height * 0.5 - vh * 0.5) / vh;
        const effectiveDepth = Math.min(1, item.depth * globalMultiplier);
        const y = computeParallaxOffset(centerOffset, effectiveDepth, 44, reduced);
        item.el.style.setProperty('--bms-parallax-y', y + 'px');
      }
    }

    setupMagneticButtons() {
      if (!this.root) return;
      const buttons = Array.from(this.root.querySelectorAll('[data-bms-magnetic]'));
      buttons.forEach((btn) => {
        const strength = parseFloat(btn.getAttribute('data-bms-magnetic') || '0.32');
        const solverX = new SpringSolver({ stiffness: 260, damping: 20, mass: 0.8, initial: 0, target: 0 });
        const solverY = new SpringSolver({ stiffness: 260, damping: 20, mass: 0.8, initial: 0, target: 0 });

        const binding = { btn, solverX, solverY };
        this.magneticBindings.push(binding);

        btn.addEventListener('pointermove', (ev) => {
          if (this.isReducedMotion()) return;
          const rect = btn.getBoundingClientRect();
          const dx = (ev.clientX - (rect.left + rect.width / 2)) * strength;
          const dy = (ev.clientY - (rect.top + rect.height / 2)) * strength;
          solverX.setTarget(Math.max(-18, Math.min(18, dx)));
          solverY.setTarget(Math.max(-12, Math.min(12, dy)));
        });

        btn.addEventListener('pointerleave', () => {
          solverX.setTarget(0);
          solverY.setTarget(0);
        });
      });
    }

    setupSpecularCards() {
      if (!this.root) return;
      const cards = Array.from(this.root.querySelectorAll('[data-bms-specular="true"]'));
      cards.forEach((card) => {
        card.addEventListener('pointermove', (ev) => {
          const rect = card.getBoundingClientRect();
          const x = ((ev.clientX - rect.left) / rect.width) * 100;
          const y = ((ev.clientY - rect.top) / rect.height) * 100;
          card.style.setProperty('--bms-glow-x', x.toFixed(1) + '%');
          card.style.setProperty('--bms-glow-y', y.toFixed(1) + '%');
        });
      });
    }

    /**
     * Animate a numeric value or sliding indicator using the active spring solver.
     */
    animateSpring(from, to, onUpdate, onComplete) {
      if (this.isReducedMotion()) {
        onUpdate(to);
        if (onComplete) onComplete();
        return;
      }

      const solver = new SpringSolver({
        stiffness: this.stiffness,
        damping: this.damping,
        mass: this.mass,
        initial: from,
        target: to,
        precision: 0.002
      });

      this.activeSprings.add({ solver, onUpdate, onComplete });
    }

    startLoop() {
      if (typeof requestAnimationFrame === 'undefined') return;
      if (this.rafId !== null) return;

      const tick = (now) => {
        if (!this.lastFrameTime) {
          this.lastFrameTime = now;
          this.fpsLastSample = now;
        }
        const dt = Math.min((now - this.lastFrameTime) / 1000, 0.05);
        this.lastFrameTime = now;

        // Step active spring animations
        for (const task of Array.from(this.activeSprings)) {
          const val = task.solver.step(dt);
          task.onUpdate(val);
          if (task.solver.isSettled()) {
            this.activeSprings.delete(task);
            if (task.onComplete) task.onComplete();
          }
        }

        // Step magnetic buttons
        for (const m of this.magneticBindings) {
          if (!m.solverX.isSettled() || !m.solverY.isSettled()) {
            const x = m.solverX.step(dt);
            const y = m.solverY.step(dt);
            m.btn.style.transform = 'translate3d(' + x.toFixed(2) + 'px, ' + y.toFixed(2) + 'px, 0)';
          }
        }

        // Update GPU parallax layers
        this.updateParallax();

        // Sample FPS every 500ms
        this.fpsFrames += 1;
        if (now - this.fpsLastSample >= 500) {
          const elapsed = (now - this.fpsLastSample) / 1000;
          this.currentFps = Math.min(120, Math.max(30, Math.round(this.fpsFrames / elapsed)));
          this.fpsFrames = 0;
          this.fpsLastSample = now;
          this.emitTelemetry();
        }

        this.rafId = requestAnimationFrame(tick);
      };

      this.rafId = requestAnimationFrame(tick);
    }

    emitTelemetry() {
      if (!this.onTelemetry) return;
      const probe = new SpringSolver({
        stiffness: this.stiffness,
        damping: this.damping,
        mass: this.mass
      });
      this.onTelemetry({
        preset: this.activePreset.slug,
        label: this.activePreset.label,
        stiffness: this.stiffness,
        damping: this.damping,
        mass: this.mass,
        dampingRatio: Number(probe.dampingRatio().toFixed(2)),
        fps: this.currentFps,
        reducedMotion: this.isReducedMotion(),
        activeSprings: this.activeSprings.size
      });
    }
  }

  return {
    DEFAULT_PRESETS,
    SpringSolver,
    MotionEngine,
    computeStaggerDelay,
    computeParallaxOffset
  };
});
