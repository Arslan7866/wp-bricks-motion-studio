<?php

declare(strict_types=1);

namespace BricksMotionStudio\Bricks\Elements;

use BricksMotionStudio\Motion\PresetRegistry;

if (class_exists('\\Bricks\\Element')) {
    abstract class BricksBaseElement extends \Bricks\Element
    {
    }
} else {
    /**
     * Standalone fallback base class when Bricks Builder is not loaded
     * (e.g. CLI test runs or static schema inspection).
     */
    abstract class BricksBaseElement
    {
        public string $category = 'motion-studio';
        public string $name = '';
        public string $icon = 'ti-bolt';
        /** @var array<string, array<string, mixed>> */
        public array $control_groups = [];
        /** @var array<string, array<string, mixed>> */
        public array $controls = [];
        /** @var array<string, mixed> */
        public array $settings = [];
        /** @var array<string, array<string, mixed>> */
        protected array $attributes = [];

        /**
         * @param array<string, mixed> $settings
         */
        public function __construct(array $settings = [])
        {
            $this->settings = $settings;
            $this->set_control_groups();
            $this->set_controls();
        }

        public function get_label(): string
        {
            return $this->name;
        }

        public function set_control_groups(): void
        {
        }

        public function set_controls(): void
        {
        }

        public function set_attribute(string $key, string $name, string $value): void
        {
            $this->attributes[$key][$name] = $value;
        }

        public function render_attributes(string $key): string
        {
            $pairs = $this->attributes[$key] ?? [];
            $out = [];
            foreach ($pairs as $attr => $val) {
                $escaped = htmlspecialchars((string) $val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $out[] = "{$attr}=\"{$escaped}\"";
            }
            return implode(' ', $out);
        }

        abstract public function render(): void;
    }
}

/**
 * Shared motion-control foundation for all Bricks Motion Studio elements.
 */
abstract class AbstractMotionElement extends BricksBaseElement
{
    public string $category = 'Motion Studio';

    public function set_control_groups(): void
    {
        $this->control_groups['motion'] = [
            'title' => 'Motion & Spring Physics',
            'tab'   => 'content',
        ];
    }

    /**
     * Register shared Bricks controls for preset, spring physics, parallax depth,
     * stagger cadence, and reduced-motion override.
     */
    protected function registerMotionControls(string $defaultPreset = 'editorial-spring'): void
    {
        $registry = new PresetRegistry();

        $this->controls['motionPreset'] = [
            'tab'         => 'content',
            'group'       => 'motion',
            'label'       => 'Motion Preset',
            'type'        => 'select',
            'options'     => $registry->toSelectOptions(),
            'default'     => $defaultPreset,
            'placeholder' => 'Select preset',
        ];

        $this->controls['springStiffness'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Spring Stiffness (k)',
            'type'    => 'number',
            'min'     => 20,
            'max'     => 800,
            'step'    => 5,
            'default' => 190,
        ];

        $this->controls['springDamping'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Spring Damping (c)',
            'type'    => 'number',
            'min'     => 2,
            'max'     => 120,
            'step'    => 1,
            'default' => 24,
        ];

        $this->controls['parallaxDepth'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Parallax Depth (0 - 1)',
            'type'    => 'number',
            'min'     => 0,
            'max'     => 1,
            'step'    => 0.02,
            'default' => 0.28,
        ];

        $this->controls['staggerMs'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Stagger Cadence (ms)',
            'type'    => 'number',
            'min'     => 0,
            'max'     => 500,
            'step'    => 5,
            'default' => 75,
        ];

        $this->controls['reducedMotionOverride'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Reduced Motion Override',
            'type'    => 'select',
            'options' => [
                'respect'      => 'Respect OS prefers-reduced-motion',
                'fade'         => 'Force Gentle Fade',
                'opacity-only' => 'Opacity Only',
                'instant'      => 'Instant (Zero Motion)',
            ],
            'default' => 'respect',
        ];
    }

    /**
     * Attach validated data-bms-* attributes to the element root.
     */
    protected function applyMotionAttributes(string $defaultPreset = 'editorial-spring'): void
    {
        $preset    = (string) ($this->settings['motionPreset'] ?? $defaultPreset);
        $stiffness = (string) ($this->settings['springStiffness'] ?? 190);
        $damping   = (string) ($this->settings['springDamping'] ?? 24);
        $depth     = (string) ($this->settings['parallaxDepth'] ?? 0.28);
        $stagger   = (string) ($this->settings['staggerMs'] ?? 75);
        $reduced   = (string) ($this->settings['reducedMotionOverride'] ?? 'respect');

        $this->set_attribute('_root', 'data-bms-preset', $preset);
        $this->set_attribute('_root', 'data-bms-stiffness', $stiffness);
        $this->set_attribute('_root', 'data-bms-damping', $damping);
        $this->set_attribute('_root', 'data-bms-parallax', $depth);
        $this->set_attribute('_root', 'data-bms-stagger', $stagger);
        $this->set_attribute('_root', 'data-bms-reduced-motion', $reduced);
    }

    protected function escape(string $value): string
    {
        if (function_exists('esc_html')) {
            return esc_html($value);
        }
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
