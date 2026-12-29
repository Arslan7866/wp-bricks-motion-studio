<?php

declare(strict_types=1);

namespace BricksMotionStudio\Motion;

use InvalidArgumentException;

/**
 * Typed registry of spring-physics motion presets with strict schema validation.
 *
 * Each preset defines Hooke's law spring parameters (stiffness, damping, mass),
 * stagger cadence, scroll intersection threshold, parallax depth multiplier,
 * and reduced-motion fallback mode.
 */
final class PresetRegistry
{
    public const REDUCED_MOTION_MODES = ['fade', 'instant', 'opacity-only'];

    /** @var array<string, array<string, mixed>> */
    private array $presets = [];

    public function __construct()
    {
        foreach ($this->defaultPresets() as $slug => $definition) {
            $this->register($slug, $definition);
        }
    }

    /**
     * Validate and register a motion preset.
     *
     * @param array<string, mixed> $definition
     * @return array<string, mixed> Normalized preset array
     */
    public function register(string $slug, array $definition): array
    {
        $normalizedSlug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,47}$/', $normalizedSlug)) {
            throw new InvalidArgumentException("Invalid preset slug: {$slug}");
        }

        $validated = $this->validateDefinition($normalizedSlug, $definition);
        $this->presets[$normalizedSlug] = $validated;

        return $validated;
    }

    /**
     * Validate a raw preset definition against the motion schema.
     *
     * @param array<string, mixed> $definition
     * @return array<string, mixed>
     */
    public function validateDefinition(string $slug, array $definition): array
    {
        $label = isset($definition['label']) ? trim((string) $definition['label']) : '';
        if ($label === '' || strlen($label) > 80) {
            throw new InvalidArgumentException('Preset label must be between 1 and 80 characters.');
        }

        $stiffness = $this->requireFloatInRange($definition, 'stiffness', 20.0, 800.0);
        $damping   = $this->requireFloatInRange($definition, 'damping', 2.0, 120.0);
        $mass      = $this->requireFloatInRange($definition, 'mass', 0.1, 10.0);
        $staggerMs = $this->requireIntInRange($definition, 'stagger_ms', 0, 500);
        $threshold = $this->requireFloatInRange($definition, 'scroll_threshold', 0.0, 1.0);
        $parallax  = $this->requireFloatInRange($definition, 'parallax_depth', 0.0, 1.0);
        $distanceY = $this->requireFloatInRange($definition, 'translate_y_px', 0.0, 160.0);
        $scaleFrom = $this->requireFloatInRange($definition, 'scale_from', 0.75, 1.15);

        $reducedMotion = isset($definition['reduced_motion'])
            ? strtolower(trim((string) $definition['reduced_motion']))
            : 'fade';

        if (!in_array($reducedMotion, self::REDUCED_MOTION_MODES, true)) {
            throw new InvalidArgumentException(
                'reduced_motion must be one of: ' . implode(', ', self::REDUCED_MOTION_MODES)
            );
        }

        $dampingRatio = round($damping / (2.0 * sqrt($stiffness * $mass)), 3);

        return [
            'slug'             => $slug,
            'label'            => $label,
            'description'      => isset($definition['description']) ? trim((string) $definition['description']) : '',
            'stiffness'        => $stiffness,
            'damping'          => $damping,
            'mass'             => $mass,
            'damping_ratio'    => $dampingRatio,
            'stagger_ms'       => $staggerMs,
            'scroll_threshold' => $threshold,
            'parallax_depth'   => $parallax,
            'translate_y_px'   => $distanceY,
            'scale_from'       => $scaleFrom,
            'reduced_motion'   => $reducedMotion,
            'gpu_properties'   => ['transform', 'opacity'],
        ];
    }

    /**
     * Validate a JSON string representing a custom motion preset.
     *
     * @return array<string, mixed>
     */
    public function validateJson(string $slug, string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException('Preset payload must be a valid JSON object.');
        }

        return $this->validateDefinition($slug, $decoded);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->presets;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $slug): ?array
    {
        $key = strtolower(trim($slug));
        return $this->presets[$key] ?? null;
    }

    public function has(string $slug): bool
    {
        return isset($this->presets[strtolower(trim($slug))]);
    }

    public function count(): int
    {
        return count($this->presets);
    }

    /**
     * Return Bricks select control options as slug => label.
     *
     * @return array<string, string>
     */
    public function toSelectOptions(): array
    {
        $options = [];
        foreach ($this->presets as $slug => $preset) {
            $options[$slug] = (string) $preset['label'];
        }
        return $options;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function defaultPresets(): array
    {
        return [
            'editorial-spring' => [
                'label'            => 'Editorial Spring',
                'description'      => 'Balanced architectural settle with subtle overshoot for luxury editorial typography and cards.',
                'stiffness'        => 190.0,
                'damping'          => 24.0,
                'mass'             => 1.0,
                'stagger_ms'       => 75,
                'scroll_threshold' => 0.18,
                'parallax_depth'   => 0.28,
                'translate_y_px'   => 36.0,
                'scale_from'       => 0.96,
                'reduced_motion'   => 'fade',
            ],
            'magnetic-parallax' => [
                'label'            => 'Magnetic Parallax',
                'description'      => 'Responsive tactile spring tuned for pointer-tracked surfaces and layered depth showcases.',
                'stiffness'        => 260.0,
                'damping'          => 22.0,
                'mass'             => 0.9,
                'stagger_ms'       => 60,
                'scroll_threshold' => 0.15,
                'parallax_depth'   => 0.48,
                'translate_y_px'   => 48.0,
                'scale_from'       => 0.94,
                'reduced_motion'   => 'fade',
            ],
            'swiss-stagger' => [
                'label'            => 'Swiss Stagger',
                'description'      => 'Critically damped precision reveal with zero bounce and disciplined grid cadence.',
                'stiffness'        => 310.0,
                'damping'          => 35.0,
                'mass'             => 1.0,
                'stagger_ms'       => 50,
                'scroll_threshold' => 0.20,
                'parallax_depth'   => 0.16,
                'translate_y_px'   => 26.0,
                'scale_from'       => 0.98,
                'reduced_motion'   => 'opacity-only',
            ],
            'reduced-motion' => [
                'label'            => 'Reduced Motion',
                'description'      => 'Accessibility-first gentle opacity crossfade with zero spatial translation.',
                'stiffness'        => 220.0,
                'damping'          => 36.0,
                'mass'             => 1.0,
                'stagger_ms'       => 0,
                'scroll_threshold' => 0.10,
                'parallax_depth'   => 0.0,
                'translate_y_px'   => 0.0,
                'scale_from'       => 1.0,
                'reduced_motion'   => 'instant',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $source
     */
    private function requireFloatInRange(array $source, string $key, float $min, float $max): float
    {
        if (!array_key_exists($key, $source) || !is_numeric($source[$key])) {
            throw new InvalidArgumentException("Missing or non-numeric field: {$key}");
        }

        $value = (float) $source[$key];
        if (!is_finite($value) || $value < $min || $value > $max) {
            throw new InvalidArgumentException("{$key} must be between {$min} and {$max}.");
        }

        return round($value, 4);
    }

    /**
     * @param array<string, mixed> $source
     */
    private function requireIntInRange(array $source, string $key, int $min, int $max): int
    {
        if (!array_key_exists($key, $source) || !is_numeric($source[$key])) {
            throw new InvalidArgumentException("Missing or non-numeric field: {$key}");
        }

        $value = (int) $source[$key];
        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException("{$key} must be between {$min} and {$max}.");
        }

        return $value;
    }
}
