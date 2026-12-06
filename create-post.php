<?php 
	declare(strict_types=1);
	require_once __DIR__ . '/includes/init.php';


	use function Tamtamchik\SimpleFlash\flash;

	// 1. Check admin rights first
	if ( ! can_edit() ) 
	{
		header('Location: index.php');
		exit;
	}

	// 2. generate csrf token 32 characters - in init.php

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
	$author = DEFAULT_AUTHOR;
	$image = DEFAULT_POST_IMAGE;
	$full_text = '';
	$selected_tags = [];

	// 4. process POST submission

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {

		
		verify_csrf_token();

		['data' => $data, 'errors' => $errors] = 
			validate_article_input($_POST, $valid_tags_ids);

		$title         = $data['title'];
        $badge         = $data['badge'];
        $author        = $data['author'];
        $image         = $data['image'];
        $full_text     = $data['full_text'];
        $selected_tags = $data['tags'];

		if (empty($errors))
		{
			try {
				$new_article_id = Article::create($pdo, $data, $selected_tags);

				// Redirect to the newly published article (Post -> Redirect -> Get)
				flash()->success('Article published successfully');
				header('Location: article.php?id=' . $new_article_id);
				exit;
			}

			catch (Throwable $e){
				error_log('Create post error: ' . $e->getMessage());
				$errors[] = 'Could not save article. Please try again.';
			}
		}	
	}

include_once __DIR__ . '/includes/header.php'; 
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
						<input type="text" id="title" name="title" class="input-field"       placeholder="Enter title..." required 
						       value="<?= htmlspecialchars($title) ?>">		
					</div>

					<div class="form-row">
						<div class="form-group">
							<label for="badge" class="form-label">Badge</label>
							<input type="text" id="badge" name="badge" class="input-field" placeholder="e.g Working Tips"
							value="<?= htmlspecialchars($badge) ?>">
						</div>

						<div class="form-group">
							<label for="author" class="form-label">Author</label>
							<input type="text" id="author" name="author" class="input-field"
							value="<?= htmlspecialchars($author) ?>" 
							>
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
									       <?= 
										       in_array(
										       	(int)$tag['id'], $selected_tags, true) 
										       	? 'checked' 
										       	: '' 
									       	?>
									       >
									       
									<span> <?= htmlspecialchars($tag['name']) ?> </span>
								</label>
							<?php endforeach; ?>	
						</div>
					</div>

					<!-- full article body -->
					<div class="form-group">
						<label for="full_text" class="form-label">Content</label>
				    	<textarea id="full_text" name="full_text" class="input-field" rows="12" placeholder="Write your article..."  required><?=htmlspecialchars($full_text)?></textarea>
					</div>

					<div class="form-footer">
						<time class="card-date" 
							  datetime="<?= htmlspecialchars(date('Y-m-d\TH:i')) ?>">
							Publishing on 
							<?= htmlspecialchars(date(DATE_FORMAT_DATETIME)) ?>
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

<?php 
// fetch categories for footer
	$tags_array = array_column($tags, 'name');
	include_once __DIR__ . '/includes/footer.php' ?>



