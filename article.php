<?php 
session_start();

// generate random csfr token
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require "includes/db.php";
require "classes/Article.php";

// validate id
$options = [
			"options" => [
				"min_range" => 1
			]
		];

$article_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, $options);



$article = null;


if ($article_id) {
	$article = Article::findById($pdo, $article_id);
}

// missing or invalid current_id - redirect it
// id is not valid number or wasn't found in the database
if ( ! $article) {
	// wait 3 seconds, then navigate to index.php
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
}?>

<?php include "includes/header.php" ?>

<main data-article-id="<?= (int)$article->id ?>">
	<div class="container">
		<section class="section article-single">

			<?php if ( can_edit() ): ?>
				<div class="article-admin-actions">
					<a href="edit-post.php?id=<?= (int)$article->id ?>" 
					   class="btn btn-primary">
						<ion-icon name="create-outline" aria-hidden="true"></ion-icon>
						<span class="span">Edit article</span>
					</a>

					<form action="delete-post.php" method="POST" class="delete-article-form">
						<input type="hidden" name="article_id"
						value="<?= (int)$article->id ?>" 
						>
						<input type="hidden" name="csrf_token"
						value="<?= $_SESSION['csrf_token'] ?>" 
						>

						<button type="submit" class="btn btn-danger">
							<ion-icon name="trash-outline" aria-hidden="true">
							</ion-icon>
							<span class="span">Delete article</span>
						</button>
					</form>
				</div>
			<?php endif; ?>

			<?php if ($article->image): ?>
				<figure class="card-banner img-holder article-hero" style="--width: 1602; --height: 903;">
					<img src="<?= htmlspecialchars($article->image) ?>" width="1602" height="903" alt="<?= htmlspecialchars($article->title) ?>" class="img-cover">
				</figure>
			<?php endif; ?>

	        <div class="card-wrapper">
	        	<?php if ($article->badge): ?>
			        <div class="card-tag">
			            <span class="card-badge"><?= htmlspecialchars($article->badge) ?></span>
			        </div>
			    <?php endif; ?>

		        <div class="wrapper">
		            <ion-icon name="time-outline" aria-hidden="true"></ion-icon>
		            <span class="span">
		            	<?= htmlspecialchars($article->getReadTime()) ?> read
		            </span>
		        </div>
	    	</div>

			<h1 class="headline headline-2 card-title">
	            <?= htmlspecialchars($article->title) ?>
	        </h1>

	        <!-- Author and published meta info -->
	        <div class="card-wrapper"  style="margin-block: 20px 30px;">
	        	<div class="profile-card">
	        		<img src="./assets/images/author-1.png" width="40" height="40" alt="Elena" class="profile-banner">
	        		<div>
	        			<p class="card-title">
	        				<?= htmlspecialchars($article->author ?? 'Unknown author') ?>
	        			</p>
	        			<time class="card-date" datetime="<?= htmlspecialchars($article->date) ?>">
	        				<?= date("d F Y", strtotime($article->date)) ?>
	        			</time>
	        		</div>
	        	</div>
	        </div>
	        <!-- Full article body -->
	        <div class="article-text">
	        	<?= nl2br(htmlspecialchars($article->longer_text)) ?>
	        </div>
		</section>
		<div class="comments-section" id="comments">
			<h2 class="headline headline-2 section-title">Comments</h2>

			<ul class="comment-list" id="comment-list">
				<?php 
					$comment_stmt = $pdo->prepare("
						SELECT * 
						FROM comments 
						WHERE article_id = :article_id 
						ORDER BY created_at DESC
					");

					$comment_stmt->execute([':article_id' => $article_id]);
					
					$comments = $comment_stmt->fetchAll();

					if (empty($comments)): 					
				?>
					<li class="no-comments card">
						<p class="card-text">No comments yet. Be the first to share your thoughts!</p>
					</li>
				<?php else: ?>
					  <?php $editable_comments = $_SESSION['editable_comments'] ?? []; 	if (!is_array($editable_comments)) {
					  			$editable_comments = [];
					  		}

						foreach($comments as $comment): ?>
						<li>
							<div class="card comment-card" 
							data-comment-id="<?= (int)$comment["comment_id"] ?>">
								<p class="card-text">
									<?= nl2br(htmlspecialchars($comment['comment_text'])) ?>
								</p>

								<?php 
									$editable_comments = array_map('intval', $editable_comments);
									if (in_array((int)$comment["comment_id"], $editable_comments, true)):
								?>
									<div class="comment-actions">
										<button type="button" class="edit-comment">
											Edit
										</button>

										<form action="includes/delete-comment.php" method="POST"
											  class="delete-comment-form"
											  >
											
											<input type="hidden" name="comment_id"
												   value="<?= (int) $comment['comment_id'] ?>">

											<input type="hidden" name="article_id"
												   value="<?= (int) $article->id ?>">

											<input type="hidden" name="csrf_token"
												   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

											<button type="submit" class="delete-comment"
													aria-label="Delete comment"
													title="Delete comment">
												<ion-icon name="close-outline" aria-hidden="true"></ion-icon>
											</button>

										</form>

									</div>
								<?php endif; ?>

								<div class="profile-card">
									<div>
										<p class="card-title">
											<?= htmlspecialchars($comment['author_name']) ?>
										</p>

										<time class="card-date" 
											  datetime="<?= $comment['created_at'] ?>">
											 <?= date('d F Y, H:i', strtotime($comment['created_at']) )?>
										</time>
									</div>
								</div>
							</div>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>

			<form action="includes/add-comment.php" 
				  method="post" 
				  id="comment-form" 
				  class="comment-form card" 	
				  data-article-id="<?= (int)$article->id ?>"
				  data-csrf="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
				  >
				<input type="hidden" name="article_id" 
					   value="<?= (int)$article->id ?>">

				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
				<h3 class="headline headline-3 form-title">Leave a reply</h3>

				<div class="input-wrapper">
					<input type="text" name="author_name" placeholder="Your name" 
						required maxlength="<?= MAX_AUTHOR_NAME_LENGTH ?>" class="input-field" id="name-input">
					<ion-icon name="person-outline" aria-hidden="true"></ion-icon>
				</div>

				<div class="input-wrapper" style="margin-block: 15px">
					<textarea name="comment_text" placeholder="Write your comment..." 
							  required class="input-field" rows="4" id="text-input"></textarea>
					<span style="font-size: var(--fontSize-8); color: var(--text-slate-gray);">Press <kbd>Ctrl</kbd>+<kbd>Enter</kbd> to submit.
					</span>
				</div>

				<button type="submit" class="btn btn-primary">
					<span class="span">Post comment</span>
					<ion-icon name="paper-plane-outline" aria-hidden="true"></ion-icon>
				</button>
			</form>
		</div>
	</div> <!-- end of container -->
</main>

<?php 
	// fetch categories for footer
	$tags_stmt = $pdo->query("SELECT name FROM tags ORDER BY name ASC");
	$tags_array = $tags_stmt->fetchAll(PDO::FETCH_COLUMN);


include "includes/footer.php"; ?>


