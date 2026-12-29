<?php
/**
 * Plugin Name: Bricks Motion Studio
 * Plugin URI:  https://github.com/Arslan7866/wp-bricks-motion-studio
 * Description: GPU-composited spring-physics motion engine, custom Bricks Builder elements, dynamic tags, and REST preview compiler for WordPress.
 * Version:     1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Author:      Arsalan Akram
 * Author URI:  https://github.com/Arslan7866
 * License:     MIT
 * Text Domain: bricks-motion-studio
 */

declare(strict_types=1);

if (!defined('ABSPATH') && PHP_SAPI !== 'cli') {
    exit;
}

define('BMS_VERSION', '1.0.0');
define('BMS_PLUGIN_FILE', __FILE__);
define('BMS_PLUGIN_DIR', __DIR__);
define('BMS_PLUGIN_URL', function_exists('plugin_dir_url') ? plugin_dir_url(__FILE__) : '');

spl_autoload_register(static function (string $class): void {
    $prefix = 'BricksMotionStudio\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = BMS_PLUGIN_DIR . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($path)) {
        require_once $path;
    }
});

if (function_exists('add_action')) {
    add_action('plugins_loaded', static function (): void {
        \BricksMotionStudio\Core\Plugin::instance()->boot();
    });
}
