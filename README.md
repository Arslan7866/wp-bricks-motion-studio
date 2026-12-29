# Bricks Motion Studio

A GPU-composited spring-physics motion engine, custom Bricks Builder element suite, dynamic metric tag provider, and REST CSS preview compiler for WordPress 6.4+ and PHP 8.2+ — demonstrated through **Atelier Léman**, an ultra-modern **Dark Mode** 4-page Swiss architectural & interior design commercial website.

I built this plugin to deliver agency-grade editorial motion in WordPress and Bricks Builder without jQuery, heavy animation bundles, or layout-thrashing CSS properties. Every animation strictly animates compositor-only properties (`transform` and `opacity`), honors `prefers-reduced-motion`, and compiles deterministic CSS tokens cached via WordPress transients.

---

## Commercial Client Website Showcase — Atelier Léman (Ultra-Modern Dark Mode)

The `demo/` directory contains a complete 4-page commercial architecture studio website (**Atelier Léman — Genève · Annecy**) crafted in **Matte Obsidian Dark Mode** (`#0B0B0E` void, `#141419` / `#1B1B22` elevated charcoal cards, Warm Ivory `#F5F0E8` typography, and **Champagne Gold `#D8B26E` + Burnt Amber `#E07A3F`** accents), pairing **Syne** display typography with **Manrope** body copy and **IBM Plex Mono** technical specifications. It runs directly on `assets/js/motion-engine.js` (`editorial-spring` preset, GPU parallax framing, staggered scroll reveals, magnetic links, interactive Material & Lighting Moodboard, category filtering, and `EN / FR` switching).

### 1. Home — Dark Editorial Hero
![Atelier Léman — Home Hero](docs/screenshots/01-home-hero.png)

### 2. Home — Asymmetric Architectural Bento Showcase
![Atelier Léman — Asymmetric Bento Showcase](docs/screenshots/02-home-bento-showcase.png)

### 3. Home — Interactive Material & Lighting Moodboard
![Atelier Léman — Material & Lighting Moodboard](docs/screenshots/03-home-materials-studio.png)

### 4. Home — 4-Stage SIA 102 Process Timeline & Dark Footer
![Atelier Léman — Process Timeline & Footer](docs/screenshots/04-home-process-footer.png)

### 5. Projects Archive — Filterable Architectural Works
![Atelier Léman — Projects Archive](docs/screenshots/05-projects-archive.png)

### 6. Projects Archive — Gallery Grid (Hospitality & Cultural)
![Atelier Léman — Projects Gallery Grid](docs/screenshots/06-projects-gallery-grid.png)

### 7. Case Study — Villa Cologny Dark Hero
![Atelier Léman — Villa Cologny Hero](docs/screenshots/07-case-study-hero.png)

### 8. Case Study — Interior Diptych & Technical Specification Matrix
![Atelier Léman — Villa Cologny Specifications](docs/screenshots/08-case-study-specs-gallery.png)

### 9. Studio — Practice Philosophy, Awards & Geneva / Annecy Offices
![Atelier Léman — Studio Practice](docs/screenshots/09-studio-practice.png)

### 10. Studio — Private Commission Brief & Contact
![Atelier Léman — Commission Brief](docs/screenshots/10-studio-inquiry.png)

---

## Architecture Overview

```text
wp-bricks-motion-studio/
├── wp-bricks-motion-studio.php                 # WordPress plugin bootstrap & PSR-4 autoloader
├── src/
│   ├── Core/
│   │   └── Plugin.php                          # Singleton lifecycle, conditional defer enqueue, hooks
│   ├── Motion/
│   │   ├── PresetRegistry.php                  # Typed spring preset registry & JSON schema validator
│   │   └── CssCompiler.php                     # Deterministic GPU-only CSS compiler + WP transient cache
│   ├── Bricks/
│   │   ├── Elements/
│   │   │   ├── AbstractMotionElement.php       # Stub-safe Bricks element base & shared motion controls
│   │   │   ├── KineticHero.php                 # Split-line kinetic hero + magnetic CTA element
│   │   │   ├── ParallaxShowcaseGrid.php        # GPU parallax depth grid + specular glow cards
│   │   │   ├── ScrollRevealTimeline.php        # Stagger-queued milestone timeline element
│   │   │   └── InteractivePricingMatrix.php    # Spring-sliding billing toggle & pricing matrix
│   │   └── DynamicTags/
│   │       └── MotionMetricTags.php            # {motion_preset_count}, {motion_gpu_budget}, {motion_reduced_state}
│   └── Rest/
│       └── MotionPreviewController.php         # GET /bms/v1/presets & POST /bms/v1/compile (nonce + cap guarded)
├── assets/
│   ├── css/motion-studio.css                   # Compositor-safe design tokens & reduced-motion fallbacks
│   └── js/motion-engine.js                     # Zero-jQuery ES6 spring solver, parallax, magnetic & FPS runtime
├── demo/
│   ├── index.html                              # Atelier Léman — Dark Mode Home, Bento, Moodboard & Process
│   ├── projects.html                           # Atelier Léman — Filterable Projects Archive
│   ├── project-detail.html                     # Atelier Léman — Villa Cologny Case Study & Spec Matrix
│   ├── studio.html                             # Atelier Léman — Studio Practice, Awards & Commission Brief
│   └── assets/                                 # Dark Mode CSS, JS controller & local architectural photography
├── docs/screenshots/                           # 10 verified 1440×900 HD Dark Mode screenshots
└── tests/
    ├── run-tests.php                           # PHP 8.2+ unit & integration test suite (34 assertions)
    └── motion-engine.test.mjs                  # Node ES6 unit tests for spring physics & timing math (6 suites)
```

---

## Engineering Highlights

- **Strict PHP 8.2+ & PSR-4 Design:** Every class uses `declare(strict_types=1);`, explicit typed properties, and clean dependency injection so each module can be tested and reasoned about independently.
- **Hooke's Law Spring Solver (Zero-jQuery ES6):** `assets/js/motion-engine.js` implements a sub-stepped semi-implicit Euler damped harmonic oscillator (`F = -kx - cv`) inside a single `requestAnimationFrame` loop, preventing frame-rate drift and supporting underdamped, critically damped, and overdamped curves.
- **100% GPU-Composited CSS Compilation:** `CssCompiler` emits only `transform` (`translate3d`, `scale`) and `opacity` keyframes and provides `isGpuCompositedOnly()` verification so layout-thrashing properties are never introduced.
- **Native Bricks Builder Integration:** All four custom elements register full Bricks motion controls (preset, stiffness, damping, parallax depth, stagger cadence, reduced-motion override) and extend a stub-safe base class that works cleanly even outside WordPress during automated testing.
- **Hardened REST Preview Endpoints:** `POST /wp-json/bms/v1/compile` enforces `edit_posts` capability checks, `X-WP-Nonce` verification, strict input sanitization, and bounded numeric validation before compiling preview CSS.
- **Accessibility First:** Automatically detects `prefers-reduced-motion: reduce` in both CSS and JavaScript, collapsing spatial translation and stagger delays into gentle opacity transitions.

---

## Installation & Local Preview

### WordPress / Bricks Builder Plugin
1. Copy or clone this repository into `wp-content/plugins/wp-bricks-motion-studio/`.
2. Activate **Bricks Motion Studio** in **WP Admin → Plugins**.
3. Open any page in **Bricks Builder** and insert elements from the **Motion Studio** category (`Kinetic Hero`, `Parallax Showcase Grid`, `Scroll-Reveal Timeline`, `Interactive Pricing Matrix`) or use the dynamic tags `{motion_preset_count}`, `{motion_gpu_budget}`, and `{motion_reduced_state}`.

### Standalone Commercial Website Preview
Serve the repository root locally and open `/demo/index.html`:

```bash
php -S 127.0.0.1:8080
# Open http://127.0.0.1:8080/demo/index.html
```

---

## Automated Tests

Run PHP syntax checks, the PHP 8.2+ unit/integration suite, and the Node ES6 motion engine tests:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/run-tests.php
node tests/motion-engine.test.mjs
```

Latest verified results:
- **PHP Syntax (`php -l`):** 12 / 12 files clean
- **PHP Test Suite (`tests/run-tests.php`):** 34 / 34 passed (0 failed)
- **Node ES6 Test Suite (`tests/motion-engine.test.mjs`):** 6 / 6 passed (0 failed)

---

## License

MIT License — Copyright (c) 2026 Arsalan Akram.
