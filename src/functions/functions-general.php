<?php
declare(strict_types=1);

/**
 * Escape a string for safe HTML output.
 *
 * Converts special HTML characters into HTML entities.
 *
 * @param string $value The string to escape.
 * @return string The escaped string.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate an absolute URL from a relative path
 *
 * Prepends the base URL to the supplied path and sanitizes the result
 *
 * @param string $path Relative URL path.
 * @param string $base Base URL (defaults to BASE_URL).
 * @return string The generated URL.
 */
function url(string $path = '', string $base = BASE_URL): string
{
    $url = rtrim($base, '/') . '/' . ltrim($path, '/');
    return filter_var($url, FILTER_SANITIZE_URL);
}

/**
 * Generate an absolute URL to an asset
 *
 * Prepends the assets directory URL to the supplied path
 * and sanitizes the resulting URL
 *
 * @param string $path Relative path to the asset.
 * @param string $base Base URL of the assets directory.
 * @return string The generated asset URL.
 */
function asset(string $path, string $base = BASE_URL . '/assets/'): string
{
    $url = rtrim($base, '/') . '/' . ltrim($path, '/');
    return filter_var($url, FILTER_SANITIZE_URL);
}

/**
 * Select an image from an array using a given index.
 *
 * Uses the modulo operator to cycle through the available images
 * when the index exceeds the array length.
 *
 * @param array<int, string> $images Array of image paths.
 * @param int $index Index used to select an image.
 * @return string Path to the selected image.
 *
 * @throws InvalidArgumentException If the array is empty or the index is negative.
 */
function pick_image(array $images, int $index): string
{
    if (empty($images)) {
        throw new InvalidArgumentException('The images array cannot be empty');
    }

    if ($index < 0) {
        throw new InvalidArgumentException('Index cannot be negative');
    }

    $image_index = $index % count($images);

    return $images[$image_index];
}

/**
 * Send a JSON response and terminate script execution.
 *
 * Sets the HTTP response status and content type,
 * encodes the payload as JSON, and sends it to the client.
 *
 * @param int $status HTTP response status code.
 * @param array $payload Data to encode as JSON.
 * @return never
 */
function json_response(int $status, array $payload): never
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");

    try {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        http_response_code(500);

        $json = '{"status": "error", "message": "JSON encoding failed"}';

        error_log($e->getMessage());
    }

    echo $json;
    exit;
}
