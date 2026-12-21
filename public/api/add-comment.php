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

// ---- validate id -----
$article_id = validate_id(INPUT_POST, 'article_id');

if ($article_id === null) {
    json_response(422, ['status' => 'error', 'message' => 'Invalid article']);
}

[ 'data' => $data, 'errors' => $errors] = validate_comment_input($_POST);

if (! empty($errors)) {
    json_response(422, [
        'status'  => 'error',
        'message' => implode("\n", $errors),
    ]);
}

$author_name  = $data['author_name'];
$comment_text = $data['comment_text'];

try {
    $check = $pdo->prepare('SELECT 1 FROM articles WHERE id = :id');
    $check->execute([':id' => $article_id]);

    if (!$check->fetchColumn()) {
        json_response(404, ['status' => 'error', 'message' => 'Article not found']);
    }

    $created_at = date(DATE_FORMAT_SQL);

    $stmt = $pdo->prepare('
        INSERT INTO comments (article_id, author_name, comment_text, created_at)
        VALUES (:article_id, :author_name, :comment_text, :created_at)
    ');

    $stmt->execute([
        ':article_id'   => $article_id,
        ':author_name'  => $author_name,
        ':comment_text' => $comment_text,
        ':created_at'   => $created_at,
    ]);

    $new_id      = (int) $pdo->lastInsertId();
    $new_comment = [
        'comment_id'   => $new_id,
        'author_name'  => $author_name,
        'comment_text' => $comment_text,
        'created_at'   => $created_at,
    ];

    // store comment ID so visitor can edit it later.
    if (!isset($_SESSION['editable_comments'])
        || !is_array($_SESSION['editable_comments'])
    ) {
        $_SESSION['editable_comments'] = [];
    }

    $_SESSION['editable_comments'][] = $new_id;

    json_response(201, [
        'status' => 'success',
        'html'   => render_comment($new_comment, $article_id, true),
    ]);
} catch (Throwable $e) {
    error_log(sprintf(
        'add-comment failed: %s in %s:%d',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
    ));

    json_response(500, [
        'status' => 'error',
        'message' => 'Could not save comment',
    ]);
}
