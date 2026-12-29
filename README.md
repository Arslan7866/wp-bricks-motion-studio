# Bricks Motion Studio

A GPU-composited spring-physics motion engine, custom Bricks Builder element suite, dynamic metric tag provider, and REST CSS preview compiler for WordPress 6.4+ and PHP 8.2+ — demonstrated through **Atelier Léman**, a 4-page Swiss editorial architecture & interior design commercial website.

I built this plugin to deliver agency-grade editorial motion in WordPress and Bricks Builder without jQuery, heavy animation bundles, or layout-thrashing CSS properties. Every animation strictly animates compositor-only properties (`transform` and `opacity`), honors `prefers-reduced-motion`, and compiles deterministic CSS tokens cached via WordPress transients.

---

## Commercial Client Website Showcase — Atelier Léman

The `demo/` directory contains a complete 4-page commercial architecture studio website (**Atelier Léman — Geneva · Annecy · Thonon-les-Bains**) powered directly by `assets/js/motion-engine.js` (`editorial-spring` preset, GPU parallax framing, staggered scroll reveals, magnetic editorial links, and `FR / EN` switching).

### 1. Home — Asymmetric Editorial Hero & Selected Works
Warm alabaster & espresso Swiss editorial layout with pure typographic wordmark branding, parallax architectural hero, practice strip, featured 3-project grid, and studio manifesto.

![Atelier Léman — Home](docs/screenshots/01-home.png)

### 2. Projects Archive — Filterable Architectural Gallery
Interactive category filtering (`All · Residential · Hospitality · Cultural`) across an asymmetric 6-project gallery with location, typology, completion year, and surface area metadata.

![Atelier Léman — Projects Archive](docs/screenshots/02-projects.png)

### 3. Single Project Case Study — Villa Cologny
Full-width architectural case study pairing editorial narrative with a structured technical specification table (Location, Typology, Surface Area, Materials, Minergie-P Eco, Bricks Custom Fields), interior photography diptych, and next-residence banner.

![Atelier Léman — Villa Cologny Case Study](docs/screenshots/03-project-detail.png)

### 4. Studio & Contact — Practice, Offices, Press & Project Inquiry
Studio philosophy, Geneva & Annecy office details, selected architectural press & recognition strip, and a clean editorial project inquiry form.

![Atelier Léman — Studio & Contact](docs/screenshots/04-studio-contact.png)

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
│   ├── index.html                              # Atelier Léman — Home
│   ├── projects.html                           # Atelier Léman — Filterable Projects Archive
│   ├── project-detail.html                     # Atelier Léman — Villa Cologny Case Study
│   ├── studio.html                             # Atelier Léman — Studio, Press & Project Inquiry
│   └── assets/                                 # Editorial CSS, JS controller & local architectural photography
├── docs/screenshots/                           # 4 verified 1440×900 HD screenshots (one per page)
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
