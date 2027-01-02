<?php
declare(strict_types=1);

use function Tamtamchik\SimpleFlash\flash;

require_once __DIR__ . '/../src/init.php';

// 1. Check admin rights
if (! can_edit()) {
    header('Location: ' . url('index.php'));
    exit;
}
// 2. generate CSRF token - in init.php

// 3. validate article ID and load existing post
$article_id = validate_id(INPUT_GET, 'id');

if (! $article_id) {
    header('Location: ' . url('index.php'));
    exit;
}

$article = Article::findById($pdo, $article_id);

if (! $article) {
    render_not_found();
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
foreach ($tags as $tag) {
    if (in_array($tag['name'], $article->tags, true)) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // verify csrf token
    verify_csrf_token();

    ['data' => $data, 'errors' => $errors]
        = validate_article_input($_POST, $valid_tags_id);

    $title         = $data['title'];
    $badge         = $data['badge'];
    $author        = $data['author'];
    $image         = $data['image'];
    $full_text     = $data['full_text'];
    $selected_tags = $data['tags'];

    if (empty($errors)) {
        try {
            Article::update($pdo, $article_id, $data, $selected_tags);

            flash()->success('Successfully edited article');
            header('Location: ' . url('article/' . $article_id));
            exit;
        } catch (Throwable $e) {
            error_log(sprintf(
                'Edit post error: %s in %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
            ));
            $errors[] = 'Could not update article. Please try again.';
        }
    }
}


// HTML markup

require_once VIEWS_PATH . '/partials/header.php';
?>


<main>
	<div class="container">
		<section class="section article-single">
			<h1 class="headline headline-2 section-title">
				<span class="span">Edit post</span>
			</h1>

			<?php if (! empty($errors)):  ?>
				<div class="form-errors card" role="alert">
					<ul class="form-errors-list">
						<?php foreach ($errors as $error): ?>
							<li><?= e($error) ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<form action="<?= e(url('edit-post.php?id=' . (int) $article->id)) ?>" 
				  method="POST" 
				  class="post-form card">
				<input type="hidden" name="csrf_token" 
	       			   value="<?= e($_SESSION['csrf_token']) ?>"
				>

				<div class="form-group">
					<label for="title" class="form-label">Article title</label>
					<input type="text" id="title" name="title" class="input-field"       		value="<?= e($title) ?>" placeholder="Enter title..." 
					       required
						   maxlength="<?= MAX_FIELD_LENGTH ?>"
					>
				</div>

				<div class="form-row">
					<div class="form-group">
						<label for="badge" class="form-label">Badge</label>
						<input type="text" id="badge" name="badge" 
							   class="input-field"
							   value="<?= e($badge) ?>"
							   placeholder="e.g Working Tips"
							   maxlength="<?= MAX_FIELD_LENGTH ?>"
						>
					</div>

					<div class="form-group">
						<label for="author" class="form-label">Author</label>
						<input type="text" id="author" name="author" 
							   class="input-field" 
							   value="<?= e($author) ?>"
							   maxlength="<?= MAX_FIELD_LENGTH ?>"
						>
					</div>
				</div>

				<div class="form-group">
					<label for="image" class="form-label">Cover Image path</label>
					<input type="text" id="image" name="image" class="input-field" 
						   value="<?= e($image) ?>">
				</div>

				<div class="form-group">
					<span class="form-label">Topics / Tags</span>
					<div class="tag-selector">
						<?php foreach ($tags as $tag): ?>
							<label class="tag-checkbox" >
								<input type="checkbox" 
								       value="<?= (int) $tag['id'] ?>"
								       name="tags[]"
								       <?= in_array((int) $tag['id'], $selected_tags, true) ? 'checked' : '' ?>>
								<span> <?= e($tag['name']) ?> </span>
							</label>
						<?php endforeach; ?>	
					</div>
				</div>

				<!-- full article body -->
				<div class="form-group">
					<label for="full_text" class="form-label">Content</label>
			    	<textarea id="full_text" name="full_text" class="input-field" rows="12" placeholder="Write your article..."  required><?= e($full_text)?></textarea>
				</div>

				<div class="form-footer">

						<a href="<?= e(url('article/' . (int) $article->id)) ?>"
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

require_once VIEWS_PATH . '/partials/footer.php';
?>
