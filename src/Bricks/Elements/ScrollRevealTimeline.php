<?php

declare(strict_types=1);

namespace BricksMotionStudio\Bricks\Elements;

/**
 * Bricks Builder Element: Scroll-Reveal Timeline
 *
 * Ordered architectural milestone list driven by IntersectionObserver
 * stagger queues and spring-interpolated reveal progress.
 */
final class ScrollRevealTimeline extends AbstractMotionElement
{
    public string $name = 'bms-scroll-reveal-timeline';
    public string $icon = 'ti-time';

    public function get_label(): string
    {
        return 'Scroll-Reveal Timeline';
    }

    public function set_controls(): void
    {
        $this->controls['sectionTitle'] = [
            'tab'     => 'content',
            'label'   => 'Timeline Heading',
            'type'    => 'text',
            'default' => 'Choreographed Delivery Architecture',
        ];

        $this->controls['scrollThreshold'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Intersection Threshold',
            'type'    => 'number',
            'min'     => 0,
            'max'     => 1,
            'step'    => 0.05,
            'default' => 0.2,
        ];

        $this->controls['milestones'] = [
            'tab'     => 'content',
            'label'   => 'Milestones',
            'type'    => 'repeater',
            'fields'  => [
                'step'  => ['label' => 'Step Code', 'type' => 'text'],
                'title' => ['label' => 'Title', 'type' => 'text'],
                'copy'  => ['label' => 'Summary', 'type' => 'textarea'],
            ],
            'default' => [
                ['step' => '01', 'title' => 'Physics Token Architecture', 'copy' => 'Define spring curves once in PHP and compile GPU-safe tokens.'],
                ['step' => '02', 'title' => 'Zero-Layout-Thrash Runtime', 'copy' => 'Single rAF loop drives spring interpolation across visible elements.'],
                ['step' => '03', 'title' => 'Accessible By Default', 'copy' => 'Honors prefers-reduced-motion with crisp opacity-only fallbacks.'],
            ],
        ];

        $this->registerMotionControls('swiss-stagger');
    }

    public function render(): void
    {
        $this->applyMotionAttributes('swiss-stagger');
        $this->set_attribute('_root', 'class', 'bms-timeline');

        $title = $this->escape((string) ($this->settings['sectionTitle'] ?? 'Choreographed Delivery Architecture'));
        $milestones = is_array($this->settings['milestones'] ?? null)
            ? $this->settings['milestones']
            : [];

        echo "<section {$this->render_attributes('_root')}>";
        echo "<h2 class=\"bms-timeline-heading\" data-bms-reveal>{$title}</h2>";
        echo '<ol class="bms-timeline-list">';
        foreach ($milestones as $idx => $item) {
            $step = $this->escape((string) ($item['step'] ?? sprintf('%02d', $idx + 1)));
            $mTitle = $this->escape((string) ($item['title'] ?? ''));
            $copy = $this->escape((string) ($item['copy'] ?? ''));
            echo "<li class=\"bms-timeline-item\" data-bms-reveal data-bms-stagger-index=\"{$idx}\">";
            echo "<span class=\"bms-timeline-step\">{$step}</span>";
            echo "<div><h3>{$mTitle}</h3><p>{$copy}</p></div>";
            echo '</li>';
        }
        echo '</ol></section>';
    }
}
