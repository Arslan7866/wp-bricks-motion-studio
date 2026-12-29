<?php

declare(strict_types=1);

namespace BricksMotionStudio\Bricks\DynamicTags;

use BricksMotionStudio\Motion\CssCompiler;
use BricksMotionStudio\Motion\PresetRegistry;

/**
 * Custom Bricks Builder Dynamic Data Tags for live motion telemetry.
 *
 * Exposes:
 * - {motion_preset_count}
 * - {motion_gpu_budget}
 * - {motion_reduced_state}
 */
final class MotionMetricTags
{
    public const TAG_PRESET_COUNT  = 'motion_preset_count';
    public const TAG_GPU_BUDGET    = 'motion_gpu_budget';
    public const TAG_REDUCED_STATE = 'motion_reduced_state';

    public function __construct(
        private readonly PresetRegistry $registry,
        private readonly CssCompiler $compiler
    ) {
    }

    /**
     * Register tags in Bricks Builder dynamic data picker.
     *
     * @param array<int, array<string, string>> $tags
     * @return array<int, array<string, string>>
     */
    public function registerTags(array $tags): array
    {
        $tags[] = [
            'name'  => '{' . self::TAG_PRESET_COUNT . '}',
            'label' => 'Motion Preset Count',
            'group' => 'Motion Studio',
        ];
        $tags[] = [
            'name'  => '{' . self::TAG_GPU_BUDGET . '}',
            'label' => 'Motion GPU Composite Budget',
            'group' => 'Motion Studio',
        ];
        $tags[] = [
            'name'  => '{' . self::TAG_REDUCED_STATE . '}',
            'label' => 'Reduced Motion Fallback State',
            'group' => 'Motion Studio',
        ];

        return $tags;
    }

    /**
     * Resolve an individual Bricks dynamic tag.
     */
    public function renderTag(string $tag, mixed $post = null, string $context = 'text'): string
    {
        $clean = trim($tag, "{} \t\n\r");

        return match ($clean) {
            self::TAG_PRESET_COUNT  => (string) $this->registry->count(),
            self::TAG_GPU_BUDGET    => $this->compiler->isGpuCompositedOnly($this->compiler->compileAll(true))
                ? '100% GPU (transform/opacity)'
                : 'Mixed Composite',
            self::TAG_REDUCED_STATE => 'prefers-reduced-motion: guarded',
            default                 => $tag,
        };
    }

    /**
     * Replace all Motion Studio dynamic tags inside arbitrary Bricks content.
     */
    public function renderContent(string $content, mixed $post = null, string $context = 'text'): string
    {
        $supported = [
            '{' . self::TAG_PRESET_COUNT . '}',
            '{' . self::TAG_GPU_BUDGET . '}',
            '{' . self::TAG_REDUCED_STATE . '}',
        ];

        foreach ($supported as $token) {
            if (str_contains($content, $token)) {
                $content = str_replace($token, $this->renderTag($token, $post, $context), $content);
            }
        }

        return $content;
    }
}
