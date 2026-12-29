<?php

declare(strict_types=1);

namespace BricksMotionStudio\Bricks\Elements;

/**
 * Bricks Builder Element: Kinetic Hero
 *
 * Editorial split-line headline reveal with spring-physics magnetic CTA
 * and floating glassmorphic telemetry badges.
 */
final class KineticHero extends AbstractMotionElement
{
    public string $name = 'bms-kinetic-hero';
    public string $icon = 'ti-layout-cta-center';

    public function get_label(): string
    {
        return 'Kinetic Hero (Motion Studio)';
    }

    public function set_controls(): void
    {
        $this->controls['eyebrow'] = [
            'tab'     => 'content',
            'label'   => 'Eyebrow Label',
            'type'    => 'text',
            'default' => 'GPU-Composited Motion Engine',
        ];

        $this->controls['headline'] = [
            'tab'     => 'content',
            'label'   => 'Kinetic Headline',
            'type'    => 'text',
            'default' => 'Precision Motion for Modern WordPress.',
        ];

        $this->controls['ctaLabel'] = [
            'tab'     => 'content',
            'label'   => 'Magnetic CTA Label',
            'type'    => 'text',
            'default' => 'Launch Motion Lab',
        ];

        $this->controls['magneticStrength'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Magnetic Pull Strength',
            'type'    => 'number',
            'min'     => 0,
            'max'     => 1,
            'step'    => 0.05,
            'default' => 0.35,
        ];

        $this->registerMotionControls('editorial-spring');
    }

    public function render(): void
    {
        $this->applyMotionAttributes('editorial-spring');
        $this->set_attribute('_root', 'class', 'bms-kinetic-hero');

        $eyebrow  = $this->escape((string) ($this->settings['eyebrow'] ?? 'GPU-Composited Motion Engine'));
        $headline = $this->escape((string) ($this->settings['headline'] ?? 'Precision Motion for Modern WordPress.'));
        $ctaLabel = $this->escape((string) ($this->settings['ctaLabel'] ?? 'Launch Motion Lab'));
        $strength = $this->escape((string) ($this->settings['magneticStrength'] ?? '0.35'));

        echo "<section {$this->render_attributes('_root')}>";
        echo "<span class=\"bms-eyebrow\" data-bms-reveal>{$eyebrow}</span>";
        echo "<h1 class=\"bms-hero-title\" data-bms-reveal>{$headline}</h1>";
        echo "<button type=\"button\" class=\"bms-btn-magnetic\" data-bms-magnetic=\"{$strength}\">{$ctaLabel}</button>";
        echo '</section>';
    }
}
