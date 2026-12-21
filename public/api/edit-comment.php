<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/init.php';
ini_set('display_errors', '0');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, ['status' => 'error', 'message' => 'Method not allowed']);
}

if (! csrf_token_is_valid()) {
    json_response(403, ['status' => 'error', 'message' => 'Invalid CSRF token']);
}

// validate ids
$comment_id = validate_id(INPUT_POST, 'comment_id');
$article_id = validate_id(INPUT_POST, 'article_id');

if ($comment_id === null || $article_id === null) {
    json_response(422, ['status' => 'error', 'message' => 'Invalid comment or article']);
}

// check whether this visitor owns the comment
if (! can_edit_comment($comment_id)) {
    json_response(403, [
        'status' => 'error',
        'message' => 'You are not allowed to edit this comment',
    ]);
}

// validate input
['data' => $data, 'errors' => $errors] = validate_comment_input($_POST, false);

if (! empty($errors)) {
    json_response(422, [
        'status'  => 'error',
        'message' => implode("\n", $errors),
    ]);
}

$comment_text  = $data['comment_text'];

try {
    // check whether the comment exists and belongs to this article
    $check = $pdo->prepare('
		SELECT 1
		FROM comments
		WHERE comment_id = :comment_id
		  AND article_id = :article_id
	');
    $check->execute([
        ':comment_id' => $comment_id,
        ':article_id' => $article_id,
    ]);

    if (! $check->fetchColumn()) {
        json_response(404, ['status' => 'error',
            'message' => 'Comment not found']);
    }

    // Update comment
    $stmt = $pdo->prepare('
		UPDATE comments
		SET comment_text = :comment_text
		WHERE comment_id = :comment_id
		  AND article_id = :article_id
	');
    $stmt->execute([
        ':comment_id'   => $comment_id,
        ':article_id'   => $article_id,
        ':comment_text' => $comment_text,
    ]);

    json_response(
        200,
        ['status' => 'success',
            'comment_text' => $comment_text,
        ],
    );
} catch (Throwable $e) {
    error_log(sprintf(
        'edit-comment failed: %s in %s:%d',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
    ));
    json_response(500, ['status' => 'error',
        'message' => 'Could not update a comment']);
}
