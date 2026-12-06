<?php 
	declare(strict_types=1);
	require_once __DIR__ . '/includes/init.php';

	use function Tamtamchik\SimpleFlash\flash;

	// 1. Only allow POST requests from an admin
	if ( ! can_edit() || ($_SERVER['REQUEST_METHOD'] !== "POST") )
	{
		header('Location: index.php');
		exit();
	}

	// 2. Verify CSRF token
	verify_csrf_token();

	// 3. Validate article_id from POST
	$article_id = validate_id(INPUT_POST, 'article_id');

	if ( ! $article_id )
	{
		header('Location: index.php');
		exit;
	}

	// 4. Delete pivot tags, comments, and the article atomically
	try {
		$pdo->beginTransaction();

		$delete_tags = $pdo->prepare('DELETE FROM article_tag WHERE article_id = :id');
		$delete_tags->execute([ ':id' => $article_id ]);

		$delete_comments = $pdo->prepare('DELETE FROM comments WHERE article_id = :id');
		$delete_comments->execute([ ':id' => $article_id ]);

		$delete_article = $pdo->prepare('DELETE FROM articles WHERE id = :id');
		$delete_article->execute([ ':id' => $article_id ]);

		$pdo->commit();

		flash()->info('Article deleted');
		header('Location: index.php');

		exit();
	}
	catch( Throwable $e ) {
		if ( $pdo->inTransaction() )
		{
			$pdo->rollBack();
		}

		error_log('Delete post error: ' . $e->getMessage());
		header('Location: article.php?id=' . $article_id);
		exit();
	}
?>