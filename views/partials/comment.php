<?php

function render_comment(array $comment, int $article_id, bool $is_editable): string
{
    ob_start();
    ?>
        <li>
            <div class="card comment-card"
                 data-comment-id="<?= (int) $comment["comment_id"] ?>">
                <p class="card-text">
                    <?= e($comment['comment_text']) ?>
                </p>
                <?php if ($is_editable): ?>
                    <div class="comment-actions">
                        <button type="button" class="edit-comment">
                            Edit
                        </button>

                        <form action="<?= e(url('api/delete-comment.php')) ?>" method="POST"
                              class="delete-comment-form"
                              >
                            <input type="hidden" name="comment_id"
                                   value="<?= (int) $comment['comment_id'] ?>">

                            <input type="hidden" name="article_id"
                                   value="<?= (int) $article_id ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token'] ?? '') ?>">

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
                            <?= e($comment['author_name']) ?>
                        </p>

                        <time class="card-date"
                              datetime="<?= e($comment['created_at']) ?>">
                        <!-- create date object from my database value and format it-->
                             <?= (new DateTimeImmutable($comment['created_at'])->format(DATE_FORMAT_DATETIME))
                             ?>
                        </time>
                    </div>
                </div>
            </div>
        </li>
        <?php return (string) ob_get_clean();
}
