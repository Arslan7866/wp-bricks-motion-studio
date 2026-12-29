<?php

declare(strict_types=1);

require_once __DIR__ . '/../wp-bricks-motion-studio.php';

use BricksMotionStudio\Bricks\DynamicTags\MotionMetricTags;
use BricksMotionStudio\Bricks\Elements\InteractivePricingMatrix;
use BricksMotionStudio\Bricks\Elements\KineticHero;
use BricksMotionStudio\Bricks\Elements\ParallaxShowcaseGrid;
use BricksMotionStudio\Bricks\Elements\ScrollRevealTimeline;
use BricksMotionStudio\Core\Plugin;
use BricksMotionStudio\Motion\CssCompiler;
use BricksMotionStudio\Motion\PresetRegistry;
use BricksMotionStudio\Rest\MotionPreviewController;

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

function assertThrows(callable $fn, string $label): void
{
    try {
        $fn();
        assertTrue(false, "{$label} (expected exception)");
    } catch (Throwable) {
        assertTrue(true, $label);
    }
}

echo "Running Bricks Motion Studio PHP 8.2+ Test Suite...\n";

// 1. PresetRegistry tests
$registry = new PresetRegistry();
assertTrue($registry->count() === 4, 'PresetRegistry ships with 4 default presets');
assertTrue($registry->has('editorial-spring'), 'PresetRegistry contains editorial-spring');
assertTrue($registry->has('magnetic-parallax'), 'PresetRegistry contains magnetic-parallax');
assertTrue($registry->has('swiss-stagger'), 'PresetRegistry contains swiss-stagger');
assertTrue($registry->has('reduced-motion'), 'PresetRegistry contains reduced-motion');

$customJson = json_encode([
    'label'            => 'Atelier Glide',
    'stiffness'        => 240,
    'damping'          => 26,
    'mass'             => 1.1,
    'stagger_ms'       => 65,
    'scroll_threshold' => 0.22,
    'parallax_depth'   => 0.32,
    'translate_y_px'   => 30,
    'scale_from'       => 0.97,
    'reduced_motion'   => 'fade',
], JSON_THROW_ON_ERROR);
$validated = $registry->validateJson('atelier-glide', $customJson);
assertTrue($validated['slug'] === 'atelier-glide' && $validated['damping_ratio'] > 0, 'PresetRegistry validates custom JSON preset');

assertThrows(
    static fn () => $registry->validateDefinition('bad-spring', [
        'label' => 'Invalid',
        'stiffness' => 9999,
        'damping' => 20,
        'mass' => 1.0,
        'stagger_ms' => 50,
        'scroll_threshold' => 0.2,
        'parallax_depth' => 0.2,
        'translate_y_px' => 20,
        'scale_from' => 0.95,
    ]),
    'PresetRegistry rejects out-of-range stiffness'
);

assertThrows(
    static fn () => $registry->register('INVALID SLUG!!', ['label' => 'Bad']),
    'PresetRegistry rejects invalid slug characters'
);

// 2. CssCompiler tests
$compiler = new CssCompiler($registry);
$singleCss = $compiler->compilePreset('editorial-spring');
assertTrue(str_contains($singleCss, '--bms-stiffness: 190;'), 'CssCompiler emits custom stiffness property');
assertTrue(str_contains($singleCss, '@keyframes bms-reveal-editorial-spring'), 'CssCompiler emits preset keyframe');
assertTrue($compiler->isGpuCompositedOnly($singleCss), 'CssCompiler output is strictly GPU-composited (transform/opacity only)');

$allCss = $compiler->compileAll(true);
assertTrue(str_contains($allCss, '@media (prefers-reduced-motion: reduce)'), 'CssCompiler includes prefers-reduced-motion guard');
assertTrue($compiler->isGpuCompositedOnly($allCss), 'CssCompiler compileAll output has zero layout-thrashing properties');
assertTrue($compiler->compilePreset('editorial-spring') === $singleCss, 'CssCompiler output is deterministic');

// 3. REST MotionPreviewController tests
$controller = new MotionPreviewController($registry, $compiler);
$presetsResp = $controller->handleGetPresets();
assertTrue($presetsResp['status'] === 'ok' && $presetsResp['count'] === 4, 'REST GET /presets returns 4 presets');

$sanitized = $controller->sanitizeCompileInput([
    'preset' => 'editorial-spring<script>alert(1)</script>',
    'stiffness' => '250',
    'damping' => '28',
    'reduced_motion' => 'fade!!',
]);
assertTrue($sanitized['preset'] === 'editorial-springscriptalert1script', 'REST sanitizer strips HTML/script characters from preset');
assertTrue($sanitized['stiffness'] === 250.0 && $sanitized['damping'] === 28.0, 'REST sanitizer casts numeric spring parameters');

$compileOk = $controller->handleCompilePreset([
    'preset' => 'magnetic-parallax',
    'stiffness' => 280,
    'damping' => 25,
]);
assertTrue($compileOk['status'] === 'ok' && $compileOk['gpu_composited'] === true, 'REST POST /compile succeeds for valid parameters');

$compileErr = $controller->handleCompilePreset([
    'preset' => 'editorial-spring',
    'stiffness' => 5000,
]);
assertTrue($compileErr['status'] === 'error' && $compileErr['code'] === 'bms_invalid_motion_params', 'REST POST /compile rejects invalid stiffness');

assertTrue(
    $controller->canCompilePreview([
        'headers' => ['X-WP-Nonce' => 'a1b2c3d4e5f6', 'X-BMS-Test-Cap' => 'edit_posts'],
    ]) === true,
    'REST permission guard accepts valid nonce + edit_posts capability'
);
assertTrue(
    $controller->canCompilePreview(['headers' => ['X-WP-Nonce' => '']]) === false,
    'REST permission guard rejects missing nonce or capability'
);

// 4. Bricks Builder Elements tests
$elements = [
    new KineticHero(['headline' => 'Crafted Motion']),
    new ParallaxShowcaseGrid(['columns' => 3]),
    new ScrollRevealTimeline(['sectionTitle' => 'Delivery Steps']),
    new InteractivePricingMatrix(['currencySymbol' => '€']),
];

foreach ($elements as $el) {
    $class = (new ReflectionClass($el))->getShortName();
    assertTrue(isset($el->controls['motionPreset'], $el->controls['springStiffness'], $el->controls['springDamping'], $el->controls['parallaxDepth'], $el->controls['staggerMs'], $el->controls['reducedMotionOverride']), "{$class} registers full Bricks motion control suite");
    ob_start();
    $el->render();
    $html = (string) ob_get_clean();
    assertTrue(str_contains($html, 'data-bms-preset='), "{$class} renders data-bms-preset attribute");
}

// 5. Bricks Dynamic Tags tests
$tags = new MotionMetricTags($registry, $compiler);
$tagList = $tags->registerTags([]);
assertTrue(count($tagList) === 3, 'MotionMetricTags registers 3 Bricks dynamic tags');
assertTrue($tags->renderTag('{motion_preset_count}') === '4', '{motion_preset_count} resolves to 4');
assertTrue(str_contains($tags->renderTag('{motion_gpu_budget}'), '100% GPU'), '{motion_gpu_budget} resolves to 100% GPU');
assertTrue(str_contains($tags->renderContent('State: {motion_reduced_state}'), 'prefers-reduced-motion'), 'renderContent replaces dynamic tags inline');

// 6. Singleton Plugin bootstrap check
$plugin = Plugin::instance();
assertTrue(count($plugin->getElementClasses()) === 4, 'Plugin exposes all 4 Bricks element classes');

echo "\nPHP Tests Summary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
