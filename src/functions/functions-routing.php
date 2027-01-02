<?php
declare(strict_types=1);

/**
 * Extract URL segments from the current request.
 *
 * Parses the requested URL path, removes the application base path
 * and leading/trailing slashes, then splits the path into segments.
 * Returns an empty array for the homepage.
 *
 * @return array Array of URL path segments.
 */

function get_segments(): array
{
    // Get requested URL path
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    $base_path = parse_url(BASE_URL, PHP_URL_PATH);

    // remove the application base path if applicable
    if (
        $base_path &&
        $base_path !== '/' &&
        (
            $path === $base_path ||
            str_starts_with($path, $base_path . '/')
        )
    ) {
        $path = substr($path, strlen($base_path));
    }

    // remove leading and trailing slashes
    $path = trim($path, '/');

    // return an empty array for the homepage
    if ($path === '') {
        return [];
    }

    return explode('/', $path);
}

/**
 * Retrieve a URL segment by its position
 *
 * Uses 1-based indexing, where 1 represents the first URL segment.
 *
 * @param int $index Position of the URL segment to retrieve.
 * @return string|false The requested URL segment, or false if it does it not exist.
 */
function segment(int $index): string|false
{
    if ($index < 1) {
        return false;
    }

    $segments = get_segments();

    return $segments[$index - 1] ?? false;
}

/**
 * Validate an ID from an input source
 *
 * Retrieves the specified input value and passes it to
 * validate_id_value() for validation.
 *
 *
 * @param int $input_type PHP input type (e.g INPUT_GET or INPUT_POST).
 * @param string $key Name of the input variable to validate
 * @return int|null Validated ID, or null if the ID is invalid or
 * unavailable.
 */

function validate_id(int $input_type, string $key): ?int
{
    return validate_id_value(filter_input($input_type, $key));
}

/**
 * Validate an ID value
 *
 * Checks whether the supplied value is a valid integer
 * greater than or equal to MIN_ENTITY_ID
 *
 * @param mixed $value Value to validate
 * @return int|null Validated ID, or null if the value is not valid.
 *
 */

function validate_id_value(mixed $value): ?int
{
    $options = [
        'options' => [
            'min_range' => MIN_ENTITY_ID,
        ],
    ];

    $id = filter_var($value, FILTER_VALIDATE_INT, $options);

    return is_int($id) ? $id : null;
}

/**
 * Render the 404 "Not Found" page and schedule a redirect.
 *
 * @param string $message  Message displayed on the 404 page.
 * @param string $redirect URL to redirect the user to.
 * @param int    $delay    Delay in seconds before redirecting.
 * @return never
 */
function render_not_found(
    string $message = 'Page not found',
    string $redirect = BASE_URL . '/',
    int $delay = NOT_FOUND_REDIRECT_SEC,
): never {

    http_response_code(404);

    // Redirect after the specified delay
    header("Refresh: {$delay}; url={$redirect}");

    require VIEWS_PATH . '/404.php';


    exit;
}
