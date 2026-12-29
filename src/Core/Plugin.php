<?php

declare(strict_types=1);

namespace BricksMotionStudio\Core;

use BricksMotionStudio\Bricks\DynamicTags\MotionMetricTags;
use BricksMotionStudio\Bricks\Elements\InteractivePricingMatrix;
use BricksMotionStudio\Bricks\Elements\KineticHero;
use BricksMotionStudio\Bricks\Elements\ParallaxShowcaseGrid;
use BricksMotionStudio\Bricks\Elements\ScrollRevealTimeline;
use BricksMotionStudio\Motion\CssCompiler;
use BricksMotionStudio\Motion\PresetRegistry;
use BricksMotionStudio\Rest\MotionPreviewController;

/**
 * Main plugin bootstrapper.
 *
 * Manages singleton lifecycle, conditional asset enqueuing with strict defer,
 * Bricks element and dynamic tag registration, and REST API initialization.
 */
final class Plugin
{
    private static ?self $instance = null;
    private bool $booted = false;

    private PresetRegistry $presets;
    private CssCompiler $compiler;
    private MotionPreviewController $restController;
    private MotionMetricTags $dynamicTags;

    private function __construct()
    {
        $this->presets = new PresetRegistry();
        $this->compiler = new CssCompiler($this->presets);
        $this->restController = new MotionPreviewController($this->presets, $this->compiler);
        $this->dynamicTags = new MotionMetricTags($this->presets, $this->compiler);
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        if (!function_exists('add_action')) {
            return;
        }

        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('rest_api_init', [$this->restController, 'registerRoutes']);
        add_action('init', [$this, 'registerBricksElements'], 11);
        add_filter('bricks/dynamic_tags_list', [$this->dynamicTags, 'registerTags']);
        add_filter('bricks/dynamic_data/render_tag', [$this->dynamicTags, 'renderTag'], 10, 3);
        add_filter('bricks/dynamic_data/render_content', [$this->dynamicTags, 'renderContent'], 10, 3);
    }

    /**
     * Enqueue frontend CSS and zero-jQuery ES6 runtime only on pages that use
     * motion elements or when the Bricks builder canvas is active.
     */
    public function enqueueAssets(): void
    {
        if (!$this->shouldLoadAssets()) {
            return;
        }

        $version = defined('BMS_VERSION') ? BMS_VERSION : '1.0.0';
        $baseUrl = defined('BMS_PLUGIN_URL') ? BMS_PLUGIN_URL : '';

        wp_enqueue_style(
            'bms-motion-studio',
            $baseUrl . 'assets/css/motion-studio.css',
            [],
            $version
        );

        $compiledCss = $this->compiler->compileAll();
        if ($compiledCss !== '') {
            wp_add_inline_style('bms-motion-studio', $compiledCss);
        }

        wp_enqueue_script(
            'bms-motion-engine',
            $baseUrl . 'assets/js/motion-engine.js',
            [],
            $version,
            [
                'strategy'  => 'defer',
                'in_footer' => true,
            ]
        );

        wp_localize_script('bms-motion-engine', 'BricksMotionStudioConfig', [
            'restUrl' => function_exists('rest_url') ? rest_url('bms/v1/') : '/wp-json/bms/v1/',
            'nonce'   => function_exists('wp_create_nonce') ? wp_create_nonce('wp_rest') : '',
            'presets' => $this->presets->all(),
        ]);
    }

    /**
     * Register custom Bricks Builder elements when Bricks is active.
     */
    public function registerBricksElements(): void
    {
        if (!class_exists('\\Bricks\\Elements')) {
            return;
        }

        $elementFiles = [
            BMS_PLUGIN_DIR . '/src/Bricks/Elements/KineticHero.php',
            BMS_PLUGIN_DIR . '/src/Bricks/Elements/ParallaxShowcaseGrid.php',
            BMS_PLUGIN_DIR . '/src/Bricks/Elements/ScrollRevealTimeline.php',
            BMS_PLUGIN_DIR . '/src/Bricks/Elements/InteractivePricingMatrix.php',
        ];

        foreach ($elementFiles as $file) {
            if (is_file($file)) {
                \Bricks\Elements::register_element($file);
            }
        }
    }

    /**
     * Determine whether motion assets are needed on the current request.
     */
    public function shouldLoadAssets(): bool
    {
        if (function_exists('bricks_is_builder') && bricks_is_builder()) {
            return true;
        }

        if (function_exists('apply_filters')) {
            return (bool) apply_filters('bms/should_load_assets', true);
        }

        return true;
    }

    /**
     * @return array<int, class-string>
     */
    public function getElementClasses(): array
    {
        return [
            KineticHero::class,
            ParallaxShowcaseGrid::class,
            ScrollRevealTimeline::class,
            InteractivePricingMatrix::class,
        ];
    }

    public function presets(): PresetRegistry
    {
        return $this->presets;
    }

    public function compiler(): CssCompiler
    {
        return $this->compiler;
    }

    public function restController(): MotionPreviewController
    {
        return $this->restController;
    }

    public function dynamicTags(): MotionMetricTags
    {
        return $this->dynamicTags;
    }
}
