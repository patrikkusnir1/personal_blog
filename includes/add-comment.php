<?php
declare(strict_types=1);



require_once 'init.php';
ini_set('display_errors', '0');

header("Content-Type: application/json; charset=utf-8");

if ( ! csrf_token_is_valid() )
{
	json_response(405, ['status' => "error", 'message' => 'Invalid CSRF token']);
} 


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	json_response(405, ['status' => "error", 'message' => 'Method not allowed']);
}

require __DIR__ . "/db.php";


// ---- validate id -----
$article_id = validate_id(INPUT_POST, 'article_id');

if ($article_id === false || $article_id === null) {
	json_response(422, ['status' => "error", 'message' => 'Invalid article']);
}


// ---- validate text fields ----
$author_name  = trim((string)($_POST['author_name'] ?? ""));
$comment_text = trim((string)($_POST['comment_text'] ?? ""));

if ( $author_name === "" || $comment_text === "" ) {
	json_response(422, ['status' => "error", 'message' => 'All fields are required']);
}

if (mb_strlen($author_name) > MAX_AUTHOR_NAME_LENGTH) {
	json_response(422, ['status' => "error", 'message' => 'Name is too long (max '.MAX_AUTHOR_NAME_LENGTH.').']);
}

if (mb_strlen($comment_text) > MAX_COMMENT_LENGTH) {
	json_response(422, ['status' => "error", 'message' => 'Comment is too long (max '.MAX_COMMENT_LENGTH.').']);
}

try {
	$check = $pdo->prepare("SELECT 1 FROM articles WHERE id = :id");
	$check->execute([':id' => $article_id]);

	if (!$check->fetchColumn()) {
		json_response(404, ['status' => "error", 'message' => 'Article not found']);
	}

	$stmt = $pdo->prepare("
		INSERT INTO comments (article_id, author_name, comment_text, created_at) 
		VALUES (:article_id, :author_name, :comment_text, NOW())
	");

	$stmt->execute([
		':article_id'   => $article_id, 
		':author_name'  => $author_name, 
		':comment_text' => $comment_text,
	]);

	$new_id = (int)$pdo->lastInsertId();

	// store comment ID so visitor can edit it later.
	if ( !isset($_SESSION['editable_comments'] ) || 
		 !is_array($_SESSION['editable_comments'])) {
		 $_SESSION['editable_comments'] = [];
	}

	$_SESSION['editable_comments'][] = $new_id;

	echo json_encode([
		'status' => 'success',
		'comment' => [
			'id'  		   => $new_id,
			'author_name'  => htmlspecialchars($author_name, ENT_QUOTES, 'UTF-8'),
			'comment_text' => nl2br(htmlspecialchars($comment_text, ENT_QUOTES, 'UTF-8')),
			'created_at'   => date(DATE_FORMAT_DATETIME) 
		],
	]);
	exit;
} catch (Throwable $e) {
	error_log('add-comment failed: ' . $e->getMessage());
	json_response(500, ['status' => "error", 'message' => 'Could not save comment']);
} 
