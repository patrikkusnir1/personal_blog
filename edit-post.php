<?php
	declare(strict_types=1);
	session_start();

	use function Tamtamchik\SimpleFlash\flash;

	ini_set( 'display_errors', '1' );
	error_reporting(E_ALL);

	require_once __DIR__ . '/vendor/autoload.php';
	require_once __DIR__ . '/includes/functions.php';
	require_once __DIR__ . '/includes/db.php';
	require_once __DIR__ . '/classes/Article.php';

	// 1. Check admin rights
	if ( ! can_edit() )
	{
		header('Location: index.php');
		exit;
	}
	// 2. generate CSRF token
	if ( empty($_SESSION['csrf_token'] ) )
	{
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}

	// 3. validate article ID and load existing post
	$options = [
		'options' => [
			'min_range' => 1,
		],
	];

	$article_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, $options);

	if ( ! $article_id )
	{
		header('Location: index.php');
		exit;
	}

	$article = Article::findById($pdo, $article_id);

	if ( ! $article )
	{
		header( "Refresh: 3; url=index.php" );
	?>
	<!DOCTYPE html>
	<html lang="en">
		<head>
			<meta charset="UTF-8">
			<meta http-equiv="refresh" content="3;url=index.php">
			<title>Article not found</title>
			<link rel="stylesheet" href="assets/css/style.css">
		</head>
		<body style="display: flex; justify-content: center; align-items: center; min-height: 100vh; text-align: center;">
			<div class="card" style="padding: 40px; border-radius: var(--radius-16);">
				<h2 class="headline headline-2" style="margin-bottom: 10px;">
					Article not found
				</h2>
				<p style="color: var(--text-wild-blue-yonder);">
					Redirecting you to the homepage in 3 seconds...
				</p>
			</div>
		</body>
	</html>
	<?php
		exit; 
	}

	// 4. Fetch all tags and map existing article tag names to tag IDs
	$stmt = $pdo->query('
		SELECT id, name 
		FROM tags
		ORDER BY name ASC
		');

	$tags = $stmt->fetchAll();
	$valid_tags_id = array_map('intval', array_column($tags, 'id'));
	
	$selected_tags = [];
	foreach ($tags as $tag) 
	{
		if (in_array( $tag['name'], $article->tags, true ))
		{
			$selected_tags[] = (int) $tag['id'];
		}
	}

	// 5. Initialize form variables from the existing article
	$errors    = []; 
	$title     = $article->title;
	$badge     = $article->badge ?? '';
	$author    = $article->author ?? '';
	$image     = $article->image ?? '';
	$full_text = $article->longer_text;

	// update the article and sync article_tag on POST

	if (empty($errors) && $_SERVER['REQUEST_METHOD'] === 'POST')
	{
		// verify csrf token
		if ( ! isset( $_POST['csrf_token'], $_SESSION['csrf_token'] ) ||  
			 ! hash_equals( $_SESSION['csrf_token'], $_POST['csrf_token'] ))
			{
				http_response_code(403);
				exit("Invalid CSRF token");
			}

		// read post 
		   $title      = trim($_POST['title'] ?? '');
		   $full_text  = trim($_POST['full_text'] ?? '');
		   $image      = trim($_POST['image'] ?? '');
		   $badge      = trim($_POST['badge'] ?? '');
		   $author     = trim($_POST['author'] ?? '');

		if ( $title === '' )
		{
			$errors[] = 'Article title is required';
		}

		if ( $full_text === '' )
		{
			$errors[] = 'Content is required';
		}

		$raw_tags = is_array($_POST['tags'] ?? null) ? $_POST['tags'] : [];

		$selected_tags = array_values(array_intersect(
			array_map('intval', $raw_tags), 
			$valid_tags_id));

		if ( empty($errors) )
		{
			$word_count = str_word_count($full_text);

			try {
				$pdo->beginTransaction();

				// update the main article row
				$update_article = $pdo->prepare('
						UPDATE articles 
						SET title      = :title,
							full_text  = :full_text,
							image      = :image, 
							badge      = :badge, 
							word_count = :word_count,
							author     = :author 
						WHERE id = :id
					');
				$update_article->execute([
						':title'      => $title, 
						':full_text'  => $full_text,
						'image'       => $image !== '' ? $image : null, 
						':badge'      => $badge !== '' ? $badge : null, 
						':word_count' => $word_count,
						':author'     => $author !== '' ? $author : null,
						':id'         => $article_id,
				]);
				// Clear old tag links in pivot table
				$deleted_tags = $pdo->prepare('
								DELETE FROM article_tag
								WHERE article_id = :article_id
								');
				$deleted_tags->execute([
								':article_id' => $article_id
					]);

				// Reinsert currently checked tags
				if ( ! empty($selected_tags) )
				{
					$insert_tag = $pdo->prepare('
						INSERT INTO article_tag (article_id, tag_id)
						VALUES (:article_id, :tag_id)
						');

					foreach( $selected_tags as $tag_id )
					{
						$insert_tag->execute([
							':article_id' => $article_id,
							':tag_id'     => $tag_id
						]);
					}
				}

				$pdo->commit();
				flash()->success('Succesfully edited article');
				header('Location: article.php?id=' . $article_id);
				exit;
			}
			catch( Throwable $e ) {
				if ( $pdo->inTransaction() )
				{
					$pdo->rollBack();
				}
				error_log('Post has not been edited: ' . $e->getMessage());
				$errors[] = 'Could not update article. Please try again';
			}
		}
	}
		

	// HTML markup
	
	include_once __DIR__ . '/includes/header.php';?>


<main>
	<div class="container">
		<section class="section article-single">
			<h1 class="headline headline-2 section-title">
				<span class="span">Edit post</span>
			</h1>

			<?php if ( ! empty($errors)):  ?>
				<div class="form-errors card" role="alert">
					<ul class="form-errors-list">
						<?php foreach ($errors as $error): ?>
							<li><?= htmlspecialchars($error) ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<form action="edit-post.php?id=<?= (int) $article->id ?>" 
				  method="POST" 
				  class="post-form card">
				<input type="hidden" name="csrf_token" 
	       			   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
				>

				<div class="form-group">
					<label for="title" class="form-label">Article title</label>
					<input type="text" id="title" name="title" class="input-field"       value="<?= htmlspecialchars($title) ?>"placeholder="Enter title..." required>		
				</div>

				<div class="form-row">
					<div class="form-group">
						<label for="badge" class="form-label">Badge</label>
						<input type="text" id="badge" name="badge" 
							   class="input-field"
							   value="<?= htmlspecialchars($badge) ?>"
							   placeholder="e.g Working Tips">
					</div>

					<div class="form-group">
						<label for="author" class="form-label">Author</label>
						<input type="text" id="author" name="author" 
							   class="input-field" 
							   value="<?= htmlspecialchars($author) ?>">
					</div>
				</div>

				<div class="form-group">
					<label for="image" class="form-label">Cover Image path</label>
					<input type="text" id="image" name="image" class="input-field" value="<?= htmlspecialchars($image) ?>">
				</div>

				<div class="form-group">
					<span class="form-label">Topics / Tags</span>
					<div class="tag-selector">
						<?php foreach ($tags as $tag): ?>
							<label class="tag-checkbox" >
								<input type="checkbox" 
								       value="<?= (int)$tag['id'] ?>"
								       name="tags[]"
								       <?= in_array((int)$tag['id'], $selected_tags, true) ? 'checked' : '' ?>>
								<span> <?= htmlspecialchars($tag['name']) ?> </span>
							</label>
						<?php endforeach; ?>	
					</div>
				</div>

				<!-- full article body -->
				<div class="form-group">
					<label for="full_text" class="form-label">Content</label>
			    	<textarea id="full_text" name="full_text" class="input-field" rows="12" placeholder="Write your article..."  required><?= htmlspecialchars($full_text)?></textarea>
				</div>

				<div class="form-footer">
						<a href="article.php?id=<?= (int)$article->id ?>"
						   class="cancel-comment">
						   Cancel
						</a>

						<button type="submit" class="btn btn-primary">
							<span class="span">Save Changes</span>
							<ion-icon name="checkmark-outline" aria-hidden="true"></ion-icon>
						</button>
				</div>
			</form>
		</section>
	</div>
</main>

<?php 
	// fetch categories for footer
	$tags_array = array_column($tags, 'name');

include_once __DIR__ . '/includes/footer.php' ?>





