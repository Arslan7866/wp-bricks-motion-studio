<?php

declare(strict_types=1);

namespace BricksMotionStudio\Rest;

use BricksMotionStudio\Motion\CssCompiler;
use BricksMotionStudio\Motion\PresetRegistry;
use InvalidArgumentException;

/**
 * WordPress REST API controller for live motion preset inspection and CSS compilation.
 *
 * Routes:
 * - GET  /wp-json/bms/v1/presets
 * - POST /wp-json/bms/v1/compile
 */
final class MotionPreviewController
{
    public const REST_NAMESPACE = 'bms/v1';

    public function __construct(
        private readonly PresetRegistry $registry,
        private readonly CssCompiler $compiler
    ) {
    }

    public function registerRoutes(): void
    {
        if (!function_exists('register_rest_route')) {
            return;
        }

        register_rest_route(self::REST_NAMESPACE, '/presets', [
            'methods'             => 'GET',
            'callback'            => [$this, 'handleGetPresets'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::REST_NAMESPACE, '/compile', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handleCompilePreset'],
            'permission_callback' => [$this, 'canCompilePreview'],
        ]);
    }

    /**
     * Capability + REST nonce check for live preview compilation.
     *
     * @param mixed $request WP_REST_Request or array payload
     */
    public function canCompilePreview(mixed $request): bool
    {
        $hasCap = function_exists('current_user_can')
            ? current_user_can('edit_posts')
            : (bool) ($this->extractHeader($request, 'x-bms-test-cap') === 'edit_posts');

        if (!$hasCap) {
            return false;
        }

        $nonce = $this->extractHeader($request, 'x-wp-nonce');
        if ($nonce === '') {
            return false;
        }

        if (function_exists('wp_verify_nonce')) {
            return (bool) wp_verify_nonce($nonce, 'wp_rest');
        }

        return strlen($nonce) >= 8 && (bool) preg_match('/^[a-zA-Z0-9_-]+$/', $nonce);
    }

    /**
     * GET /wp-json/bms/v1/presets
     *
     * @return array<string, mixed>
     */
    public function handleGetPresets(): array
    {
        return [
            'status'  => 'ok',
            'count'   => $this->registry->count(),
            'presets' => array_values($this->registry->all()),
        ];
    }

    /**
     * POST /wp-json/bms/v1/compile
     *
     * Sanitizes and validates incoming spring parameters before compiling
     * deterministic GPU-composited CSS.
     *
     * @param mixed $request WP_REST_Request or associative array
     * @return array<string, mixed>
     */
    public function handleCompilePreset(mixed $request): array
    {
        $payload = $this->extractPayload($request);
        $sanitized = $this->sanitizeCompileInput($payload);

        try {
            $slug = $sanitized['preset'];
            unset($sanitized['preset']);

            $css = $this->compiler->compilePreset($slug, $sanitized);
            $preset = $this->registry->get($slug);

            return [
                'status'         => 'ok',
                'preset'         => $slug,
                'gpu_composited' => $this->compiler->isGpuCompositedOnly($css),
                'duration_ms'    => $this->compiler->estimateSettlingDurationMs(
                    (float) ($sanitized['stiffness'] ?? $preset['stiffness']),
                    (float) ($sanitized['damping'] ?? $preset['damping']),
                    (float) ($sanitized['mass'] ?? $preset['mass'])
                ),
                'css'            => $css,
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status'  => 'error',
                'code'    => 'bms_invalid_motion_params',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Strictly sanitize untrusted compile parameters.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function sanitizeCompileInput(array $input): array
    {
        $rawPreset = isset($input['preset']) ? (string) $input['preset'] : 'editorial-spring';
        $cleanPreset = strtolower((string) preg_replace('/[^a-zA-Z0-9-]/', '', $rawPreset));
        if ($cleanPreset === '') {
            $cleanPreset = 'editorial-spring';
        }

        $out = ['preset' => $cleanPreset];

        $floatFields = ['stiffness', 'damping', 'mass', 'scroll_threshold', 'parallax_depth', 'translate_y_px', 'scale_from'];
        foreach ($floatFields as $field) {
            if (isset($input[$field]) && is_numeric($input[$field])) {
                $out[$field] = (float) $input[$field];
            }
        }

        if (isset($input['stagger_ms']) && is_numeric($input['stagger_ms'])) {
            $out['stagger_ms'] = (int) $input['stagger_ms'];
        }

        if (isset($input['reduced_motion'])) {
            $out['reduced_motion'] = strtolower((string) preg_replace('/[^a-zA-Z-]/', '', (string) $input['reduced_motion']));
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayload(mixed $request): array
    {
        if (is_array($request)) {
            return isset($request['body']) && is_array($request['body']) ? $request['body'] : $request;
        }

        if (is_object($request) && method_exists($request, 'get_json_params')) {
            $params = $request->get_json_params();
            return is_array($params) ? $params : [];
        }

        return [];
    }

    private function extractHeader(mixed $request, string $headerName): string
    {
        $lower = strtolower($headerName);

        if (is_array($request)) {
            $headers = $request['headers'] ?? [];
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strtolower((string) $k) === $lower) {
                        return trim((string) $v);
                    }
                }
            }
            return '';
        }

        if (is_object($request) && method_exists($request, 'get_header')) {
            return trim((string) $request->get_header($headerName));
        }

        return '';
    }
}
