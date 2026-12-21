<?php

declare(strict_types=1);

use function Tamtamchik\SimpleFlash\flash;

require_once __DIR__ . '/../src/init.php';



// 1. Only allow POST requests from an admin
if (! can_edit() || ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
    header('Location: ' . url('index.php'));
    exit;
}

// 2. Verify CSRF token
verify_csrf_token();

// 3. Validate article_id from POST
$article_id = validate_id(INPUT_POST, 'article_id');

if (! $article_id) {
    header('Location: ' . url('index.php'));
    exit;
}

// 4. Delete article and related records via model
try {
    $deleted = Article::delete($pdo, $article_id);

    if ($deleted) {
        flash()->info('Article deleted');
    } else {
        flash()->warning('Article was not found');
    }
    header('Location: ' . url('index.php'));
    exit;
} catch (Throwable $e) {
    error_log(sprintf(
        'Delete post error: %s in %s:%d',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
    ));

    flash()->error('Could not delete article. Please try again.');
    header('Location: ' . url('article.php?id=' . $article_id));
    exit;
}
