<?php

declare(strict_types=1);

namespace BricksMotionStudio\Motion;

use InvalidArgumentException;

/**
 * Deterministic GPU-composited CSS custom property and keyframe compiler.
 *
 * Strictly emits only compositor-friendly properties (transform, opacity) so
 * animations never trigger layout recalculation or paint thrashing.
 */
final class CssCompiler
{
    public const TRANSIENT_KEY = 'bms_compiled_motion_css_v1';
    public const CACHE_TTL_SECONDS = 3600;

    /** @var array<string, string> */
    private array $memoryCache = [];

    public function __construct(private readonly PresetRegistry $registry)
    {
    }

    /**
     * Compile a single preset into deterministic CSS custom properties and
     * GPU-only keyframes.
     *
     * @param array<string, mixed> $overrides Optional runtime parameter overrides
     */
    public function compilePreset(string $slug, array $overrides = []): string
    {
        $base = $this->registry->get($slug);
        if ($base === null) {
            throw new InvalidArgumentException("Unknown motion preset: {$slug}");
        }

        $merged = array_merge($base, $overrides);
        $preset = $this->registry->validateDefinition($base['slug'], $merged);

        $cacheKey = hash('sha256', (string) json_encode($preset));
        if (isset($this->memoryCache[$cacheKey])) {
            return $this->memoryCache[$cacheKey];
        }

        $durationMs = $this->estimateSettlingDurationMs(
            (float) $preset['stiffness'],
            (float) $preset['damping'],
            (float) $preset['mass']
        );

        $cubicBezier = $this->approximateSpringBezier((float) $preset['damping_ratio']);
        $safeSlug = $preset['slug'];
        $ty = number_format((float) $preset['translate_y_px'], 2, '.', '');
        $scale = number_format((float) $preset['scale_from'], 3, '.', '');
        $stagger = (int) $preset['stagger_ms'];
        $depth = number_format((float) $preset['parallax_depth'], 3, '.', '');

        $css = implode("\n", [
            "[data-bms-preset=\"{$safeSlug}\"] {",
            "  --bms-stiffness: {$preset['stiffness']};",
            "  --bms-damping: {$preset['damping']};",
            "  --bms-mass: {$preset['mass']};",
            "  --bms-duration: {$durationMs}ms;",
            "  --bms-stagger: {$stagger}ms;",
            "  --bms-parallax-depth: {$depth};",
            "  --bms-ease: {$cubicBezier};",
            "  --bms-translate-y: {$ty}px;",
            "  --bms-scale-from: {$scale};",
            "}",
            "@keyframes bms-reveal-{$safeSlug} {",
            "  0% {",
            "    opacity: 0;",
            "    transform: translate3d(0, {$ty}px, 0) scale({$scale});",
            "  }",
            "  100% {",
            "    opacity: 1;",
            "    transform: translate3d(0, 0, 0) scale(1);",
            "  }",
            "}",
        ]);

        $this->memoryCache[$cacheKey] = $css;

        return $css;
    }

    /**
     * Compile all registered presets and wrap with prefers-reduced-motion guard.
     */
    public function compileAll(bool $bypassCache = false): string
    {
        if (!$bypassCache && function_exists('get_transient')) {
            $cached = get_transient(self::TRANSIENT_KEY);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $blocks = [];
        foreach (array_keys($this->registry->all()) as $slug) {
            $blocks[] = $this->compilePreset($slug);
        }

        $blocks[] = implode("\n", [
            '@media (prefers-reduced-motion: reduce) {',
            '  [data-bms-preset] {',
            '    --bms-duration: 180ms;',
            '    --bms-stagger: 0ms;',
            '    --bms-parallax-depth: 0;',
            '    --bms-translate-y: 0px;',
            '    --bms-scale-from: 1;',
            '  }',
            '}',
        ]);

        $compiled = implode("\n\n", $blocks);

        if (function_exists('set_transient')) {
            set_transient(self::TRANSIENT_KEY, $compiled, self::CACHE_TTL_SECONDS);
        }

        return $compiled;
    }

    /**
     * Estimate 2% settling time in milliseconds for a damped harmonic oscillator.
     */
    public function estimateSettlingDurationMs(float $stiffness, float $damping, float $mass): int
    {
        $omegaN = sqrt($stiffness / $mass);
        $zeta = $damping / (2.0 * sqrt($stiffness * $mass));
        $effectiveDecay = max(0.35, min($zeta, 1.0)) * $omegaN;
        $seconds = 4.0 / max(0.5, $effectiveDecay);

        return (int) max(180, min(1400, round($seconds * 1000.0)));
    }

    /**
     * Verify that compiled CSS touches only compositor-safe properties.
     */
    public function isGpuCompositedOnly(string $css): bool
    {
        $forbidden = ['top:', 'left:', 'right:', 'bottom:', 'width:', 'height:', 'margin:', 'padding:', 'box-shadow:'];
        $lower = strtolower($css);
        foreach ($forbidden as $prop) {
            if (str_contains($lower, $prop)) {
                return false;
            }
        }
        return true;
    }

    private function approximateSpringBezier(float $dampingRatio): string
    {
        if ($dampingRatio < 0.72) {
            return 'cubic-bezier(0.22, 1.24, 0.36, 1)';
        }
        if ($dampingRatio < 0.95) {
            return 'cubic-bezier(0.22, 1.06, 0.36, 1)';
        }
        return 'cubic-bezier(0.16, 1, 0.3, 1)';
    }
}
