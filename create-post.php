<?php 
	declare(strict_types=1);

	session_start();

	use function Tamtamchik\SimpleFlash\flash;
	ini_set( 'display_errors','1' );
	error_reporting(E_ALL);

	require_once __DIR__ . '/vendor/autoload.php';
	require_once __DIR__ . '/includes/functions.php';
	require_once __DIR__ . '/includes/db.php';

	// 1. Check admin rights first
	if ( ! can_edit() ) 
	{
		header('Location: index.php');
		exit;
	}

	// 2. generate csrf token 32 characters
	if ( empty($_SESSION['csrf_token']) ) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}

	// 3. fetch valid tags first - validation and rendering checkboxes
	$stmt = $pdo->query('
			SELECT id, name 
			FROM tags
			ORDER BY name ASC
		');
	$tags = $stmt->fetchAll();

	// filter valid tags 
	$valid_tags_ids = array_map('intval', array_column($tags, 'id'));
	
	// default values
	$errors = [];
	$title = '';
	$badge = '';
	$author = 'Patrik';
	$image = '/assets/images/recent-post-1.jpg';
	$full_text = '';
	$selected_tags = [];

	// 4. process POST submission

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {

		if ( 
			!isset( $_POST['csrf_token'], $_SESSION['csrf_token'] ) ||
	   		!hash_equals( $_SESSION['csrf_token'], $_POST['csrf_token'] )    
	    ) {
			http_response_code(403);
			exit('Invalid CSRF token');	
		}

		// sanitize and handle NULL values
		$title     = trim($_POST['title'] ?? '');
		$badge     = trim($_POST['badge'] ?? '');
		$author    = trim($_POST['author'] ?? '');
		$image     = trim($_POST['image'] ?? '');
		$full_text = trim($_POST['full_text'] ?? '');

		// keep only tag IDs that actually exist in tag table
		$raw_tags = is_array($_POST['tags'] ?? null) ? $_POST['tags'] : [];

		$selected_tags = array_values(array_intersect(
			array_map('intval', $raw_tags), 
			$valid_tags_ids
		));

		if ($title === '') {
			$errors[] = 'Article title is required';
		}

		if ($full_text === '') {
			$errors[] = 'Full text is required';
		}

		if (empty($errors)) {
			$word_count = str_word_count($full_text);

			try {

				$pdo->beginTransaction();

				// INSERT INTO articles + lastInsertId()
				$insert_article = $pdo->prepare('
					INSERT INTO articles (full_text, title, image, badge, author, word_count, published_at)
					VALUES(:full_text, :title, :image, :badge, :author, :word_count, NOW() ) 
					');

				$insert_article->execute([       
					 ':full_text'  => $full_text,
				     ':title'      => $title, 
				     ':image'      => $image !== '' ? $image : null,
				     ':badge'      => $badge !== '' ? $badge : null,
				     ':author'     => $author !== '' ? $author : null,
					 ':word_count' => $word_count
				]);

				$new_article_id = (int) $pdo->lastInsertId();

				// insert selected tags into pivot table
				if ( ! empty( $selected_tags )) {
					$insert_tag = $pdo->prepare('
						INSERT INTO article_tag (article_id, tag_id)
						VALUES (:article_id, :tag_id)
					');
				// loop through tags[] into article_tag
					foreach ( $selected_tags as $tag_id  ) {
						$insert_tag->execute([
							':article_id' => $new_article_id,
							':tag_id'     => $tag_id
						]);
					}
				}
				// wrap both queries in transaction (beginTranscation() / commit())
				$pdo->commit();

				// Redirect to the newly published article (Post -> Redirect -> Get)
				flash()->success('Article published successfully');
				header('Location: article.php?id=' . $new_article_id);
				exit;
			}

			catch (Throwable $e){
				if ($pdo->inTransaction()) {
					$pdo->rollBack();
				}
				error_log('Create post error: ' . $e->getMessage());
				$errors[] = 'Could not save article. Please try again.';
			}
		}
	}

include_once  'includes/header.php'; 
?>

<main>
	<div class="container">
		<section class="section article-single">
			<h1 class="headline headline-2 section-title">
				<span class="span">Create new post</span>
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

			<form action="create-post.php" method="POST" class="post-form card">
					<input type="hidden" name="csrf_token" 
		       			   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
					>

					<div class="form-group">
						<label for="title" class="form-label">Article title</label>
						<input type="text" id="title" name="title" class="input-field"       placeholder="Enter title..." required>		
					</div>

					<div class="form-row">
						<div class="form-group">
							<label for="badge" class="form-label">Badge</label>
							<input type="text" id="badge" name="badge" class="input-field" placeholder="e.g Working Tips">
						</div>

						<div class="form-group">
							<label for="author" class="form-label">Author</label>
							<input type="text" id="author" name="author" class="input-field" value="Patrik">
						</div>
					</div>

					<div class="form-group">
						<label for="image" class="form-label">Cover Image path</label>
						<input type="text" id="image" name="image" class="input-field" value="./assets/images/recent-post-1.jpg">
					</div>

					<div class="form-group">
						<span class="form-label">Topics / Tags</span>
						<div class="tag-selector">
							<?php foreach ($tags as $tag): ?>
							<label class="tag-checkbox" >
								<input type="checkbox" 
								       value="<?= (int)$tag['id'] ?>"
								       name="tags[]">
								<span> <?= htmlspecialchars($tag['name']) ?> </span>
							</label>
							<?php endforeach; ?>	
						</div>
					</div>

					<!-- full article body -->
					<div class="form-group">
						<label for="full_text" class="form-label">Content</label>
				    	<textarea id="full_text" name="full_text" class="input-field" rows="12" placeholder="Write your article..."  required></textarea>
					</div>

					<div class="form-footer">
						<time class="card-date" datetime="<?= htmlspecialchars(date('Y-m-d\TH:i')) ?>">
							Publishing on <?= htmlspecialchars(date('d F Y, H:i')) ?>
						</time>

						<button type="submit" class="btn btn-primary">
							<span class="span">Publish Article</span>
							<ion-icon name="paper-plane-outline" aria-hidden="true"></ion-icon>
						</button>
					</div>
			</form>
		</section>
	</div>
</main>

<?php include_once __DIR__ . '/includes/footer.php' ?>



