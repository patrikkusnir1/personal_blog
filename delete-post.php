<?php 
	declare(strict_types=1);
	session_start();

	ini_set( 'display_errors', '1');
	error_reporting(E_ALL);

	require_once __DIR__ . '/vendor/autoload.php';
	require_once __DIR__ . '/includes/functions.php';
	require_once __DIR__ . '/includes/db.php';
	// require_once __DIR__ . 'classes/Article.php';

	use function Tamtamchik\SimpleFlash\flash;

	// 1. Only allow POST requests from an admin
	if ( ! can_edit() || ($_SERVER['REQUEST_METHOD'] !== "POST") )
	{
		header('Location: index.php');
		exit();
	}

	// 2. Verify CSRF token
	if ( !isset( $_POST['csrf_token'], $_SESSION['csrf_token'] ) || 
		 !hash_equals( $_SESSION['csrf_token'], $_POST['csrf_token'] ) )
	{
		http_response_code(403);
		exit('Invalid CSRF token');
	}

	// 3. Validate article_id from POST
	$options = [ 
		'options' => ['min_range' => 1 ],
	];

	$article_id = filter_input( INPUT_POST, "article_id", FILTER_VALIDATE_INT, $options );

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