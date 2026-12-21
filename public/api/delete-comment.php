<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/init.php';
ini_set('display_errors', '0');


// verify the request uses post method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, ['status' => 'error', 'message' => 'Method not allowed']);
}

if (! csrf_token_is_valid()) {
    json_response(403, ['status' => 'error', 'message' => 'Invalid CSRF token']);
}

// validate comment_id and article_id
$comment_id = validate_id(INPUT_POST, 'comment_id');
$article_id = validate_id(INPUT_POST, 'article_id');

if ($comment_id === null || $article_id === null) {
    json_response(422, ['status' => 'error', 'message' => 'Invalid comment or article']);
}

// check whether the comment belongs to the current session
if (! can_edit_comment($comment_id)) {
    json_response(403, [
        'status' => 'error',
        'message' => 'You are not allowed to delete this comment',
    ]);
}

try {
    // delete the comment if it belongs to this article
    $stmt = $pdo->prepare('
                                DELETE FROM comments
                                WHERE comment_id = :comment_id
                                   AND article_id = :article_id
    ');
    $stmt->execute([
        ':comment_id' => $comment_id,
        ':article_id' => $article_id,
    ]);

    if ($stmt->rowCount() === 0) {
        json_response(404, [
            'status'  => 'error',
            'message' => 'Comment not found',
        ]);
    }

    if (is_array($_SESSION['editable_comments'] ?? null)) {
        $_SESSION['editable_comments'] = array_values(
            array_filter(
                $_SESSION['editable_comments'],
                fn($id): bool => (int) $id !== $comment_id,
            ),
        );
    }

    json_response(200, [
        'status' => 'success',
        'comment_id' => $comment_id,
    ]);

} catch (Throwable $e) {
    error_log(sprintf(
        'delete-comment failed: %s in %s:%d',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
    ));

    json_response(500, [
        'status'  => 'error',
        'message' => 'Could not delete comment',
    ]);
}
