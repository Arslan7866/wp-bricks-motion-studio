<?php

declare(strict_types=1);

namespace BricksMotionStudio\Bricks\Elements;

/**
 * Bricks Builder Element: Parallax Showcase Grid
 *
 * Multi-column showcase grid with GPU parallax depth offsets and
 * pointer-tracked specular highlight cards.
 */
final class ParallaxShowcaseGrid extends AbstractMotionElement
{
    public string $name = 'bms-parallax-showcase-grid';
    public string $icon = 'ti-layout-grid3';

    public function get_label(): string
    {
        return 'Parallax Showcase Grid';
    }

    public function set_controls(): void
    {
        $this->controls['columns'] = [
            'tab'     => 'content',
            'label'   => 'Desktop Columns',
            'type'    => 'number',
            'min'     => 2,
            'max'     => 4,
            'default' => 3,
        ];

        $this->controls['enableSpecularGlow'] = [
            'tab'     => 'content',
            'group'   => 'motion',
            'label'   => 'Pointer-Tracked Specular Glow',
            'type'    => 'checkbox',
            'default' => true,
        ];

        $this->controls['items'] = [
            'tab'     => 'content',
            'label'   => 'Showcase Cards',
            'type'    => 'repeater',
            'fields'  => [
                'title' => ['label' => 'Title', 'type' => 'text'],
                'tag'   => ['label' => 'Category Tag', 'type' => 'text'],
                'depth' => ['label' => 'Layer Depth', 'type' => 'number', 'min' => 0, 'max' => 1, 'step' => 0.05],
            ],
            'default' => [
                ['title' => 'Maison Verre', 'tag' => 'E-Commerce', 'depth' => 0.22],
                ['title' => 'Atelier Nord', 'tag' => 'Architecture', 'depth' => 0.36],
                ['title' => 'Solstice Audio', 'tag' => 'Product Launch', 'depth' => 0.28],
            ],
        ];

        $this->registerMotionControls('magnetic-parallax');
    }

    public function render(): void
    {
        $this->applyMotionAttributes('magnetic-parallax');
        $this->set_attribute('_root', 'class', 'bms-showcase-grid');

        $columns = max(2, min(4, (int) ($this->settings['columns'] ?? 3)));
        $specular = !empty($this->settings['enableSpecularGlow'] ?? true) ? 'true' : 'false';
        $items = is_array($this->settings['items'] ?? null)
            ? $this->settings['items']
            : [
                ['title' => 'Maison Verre', 'tag' => 'E-Commerce', 'depth' => 0.22],
                ['title' => 'Atelier Nord', 'tag' => 'Architecture', 'depth' => 0.36],
            ];

        echo "<div {$this->render_attributes('_root')} style=\"--bms-cols: {$columns};\">";
        foreach ($items as $index => $item) {
            $title = $this->escape((string) ($item['title'] ?? 'Project'));
            $tag   = $this->escape((string) ($item['tag'] ?? 'Case Study'));
            $depth = $this->escape((string) ($item['depth'] ?? '0.25'));
            echo "<article class=\"bms-specular-card\" data-bms-reveal data-bms-stagger-index=\"{$index}\" data-bms-parallax-layer=\"{$depth}\" data-bms-specular=\"{$specular}\">";
            echo "<span class=\"bms-card-tag\">{$tag}</span>";
            echo "<h3 class=\"bms-card-title\">{$title}</h3>";
            echo '</article>';
        }
        echo '</div>';
    }
}
