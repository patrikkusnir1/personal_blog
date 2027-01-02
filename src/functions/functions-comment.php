<?php
declare(strict_types=1);

/**
 * Check whether a comment is editable by the current user.
 *
 * Check whether the comment ID exists in the session's
 * editable_comments array.
 *
 * @param int $comment_id ID of the comment to check.
 * @return bool True if the comment ID is in the editable_comments session array, otherwise false.
 */
function can_edit_comment(int $comment_id): bool
{
    $editable = $_SESSION['editable_comments'] ?? [];

    if (! is_array($editable)) {
        return false;
    }

    return in_array($comment_id, array_map('intval', $editable), true);
}

/**
 * Validate comment input data
 *
 * Checks whether input values are strings and trims them
 * Validates the author name (when required) and comment text
 * for empty values and maximum length.
 *
 * @param array $input Raw comment input data to validate.
 * @param bool $require_author_name Whether to validate the author name.
 *                             Set to false when editing a comment.
 * @return array {
 *         data: array,
 *         errors: array<int, string>
 * } Validated data and any validation errors.
 */

function validate_comment_input(
    array $input,
    bool $require_author_name = true,
): array {

    $author_name  = $input['author_name'] ?? '';
    $comment_text = $input['comment_text'] ?? '';
    // Normalize input
    $data = [
        'author_name'  => is_string($author_name)
                          ? trim($author_name)
                          : '',

        'comment_text' => is_string($comment_text)
                          ? trim($comment_text)
                          : '',
    ];

    $errors = [];

    // Validate author name, only when adding comment
    if ($require_author_name) {
        if ($data['author_name'] === '') {
            $errors[] = 'Author name is required';
        } elseif (mb_strlen($data['author_name']) > MAX_AUTHOR_NAME_LENGTH) {
            $errors[] = 'Author name is too long (max ' . MAX_AUTHOR_NAME_LENGTH . ' characters).';
        }
    }

    // validate comment text
    if ($data['comment_text'] === '') {
        $errors[] = 'Comment text is required';
    } elseif (mb_strlen($data['comment_text']) > MAX_COMMENT_LENGTH) {
        $errors[] = 'Your comment is too long (max ' . MAX_COMMENT_LENGTH . ' characters).';
    }

    return [
        'data'   => $data,
        'errors' => $errors,
    ];
}


/**
 * Render a comment with its content and action buttons.
 *
 * Generates the HTML for a comment, including its author, publication date,
 * and edit/delete controls when the comment is editable.
 *
 * @param array $comment    Comment data containing its text, author and creation
 * date.
 * @param int   $article_id  ID of the article the comment belongs to.
 * @param bool  $is_editable Whether the current user can edit or delete the comment.
 * @return string HTML markup representing the comment.
 */
function render_comment(array $comment, int $article_id, bool $is_editable): string
{
    ob_start();
    require VIEWS_PATH . '/partials/comment.php';
    return (string) ob_get_clean();
}


/**
 * Validate the CSRF token submitted with POST request.
 *
 * Checks whether the submitted token matches with the token stored
 * in the current session using timing-safe comparison.
 *
 * @return bool True if the tokens match, otherwise false.
 */

function csrf_token_is_valid(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && is_string($_POST['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

/**
 * Verify the CSRF token and reject invalid requests.
 *
 * Checks the submitted CSRF token using csrf_token_is_valid().
 * Sends an HTTP 403 Forbidden response and terminates execution
 * if the token is invalid.
 *
 * @return void
 */

function verify_csrf_token(): void
{
    if (!csrf_token_is_valid()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
}
