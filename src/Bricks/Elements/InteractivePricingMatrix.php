<?php

declare(strict_types=1);

namespace BricksMotionStudio\Bricks\Elements;

/**
 * Bricks Builder Element: Interactive Pricing Matrix
 *
 * Multi-tier pricing table with a spring-sliding monthly/annual toggle
 * and animated numeric price transitions.
 */
final class InteractivePricingMatrix extends AbstractMotionElement
{
    public string $name = 'bms-interactive-pricing-matrix';
    public string $icon = 'ti-credit-card';

    public function get_label(): string
    {
        return 'Interactive Pricing Matrix';
    }

    public function set_controls(): void
    {
        $this->controls['currencySymbol'] = [
            'tab'     => 'content',
            'label'   => 'Currency Symbol',
            'type'    => 'text',
            'default' => '€',
        ];

        $this->controls['annualDiscountPct'] = [
            'tab'     => 'content',
            'label'   => 'Annual Discount (%)',
            'type'    => 'number',
            'min'     => 0,
            'max'     => 50,
            'default' => 20,
        ];

        $this->controls['defaultBilling'] = [
            'tab'     => 'content',
            'label'   => 'Default Billing Cycle',
            'type'    => 'select',
            'options' => [
                'monthly' => 'Monthly',
                'annual'  => 'Annual',
            ],
            'default' => 'annual',
        ];

        $this->registerMotionControls('editorial-spring');
    }

    public function render(): void
    {
        $this->applyMotionAttributes('editorial-spring');
        $this->set_attribute('_root', 'class', 'bms-pricing-matrix');

        $currency = $this->escape((string) ($this->settings['currencySymbol'] ?? '€'));
        $billing  = $this->escape((string) ($this->settings['defaultBilling'] ?? 'annual'));

        echo "<section {$this->render_attributes('_root')} data-bms-billing=\"{$billing}\">";
        echo '<div class="bms-billing-toggle" role="tablist" aria-label="Billing Cycle">';
        echo '<span class="bms-billing-pill" data-bms-spring-pill></span>';
        echo '<button type="button" data-bms-cycle="monthly">Monthly</button>';
        echo '<button type="button" data-bms-cycle="annual">Annual</button>';
        echo '</div>';
        echo "<div class=\"bms-pricing-grid\" data-currency=\"{$currency}\"></div>";
        echo '</section>';
    }
}
