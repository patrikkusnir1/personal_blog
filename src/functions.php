<?php 
declare(strict_types=1);


function pick_image(array $images, int $index): string
{
	$image_index = $index % count($images);
	$image_path = $images[$image_index];

	return $image_path;
}

function render_arrow_link($category, $page, $ariaLabel, $iconName) 
{

    $array = http_build_query(  
        [
        	"category" => $category,
         	"page" => $page,
        ]
    ); 

    $href = e('?' . $array . '#recent');
    
    echo '<a href="' . $href . '" class="pagination-btn" aria-label="' . e($ariaLabel) . '">';
    echo '<ion-icon name="' . e($iconName) . '" aria-hidden="true"></ion-icon></a>';
}

function render_number_link($category, $page, $isActive = false)
{

        $array = http_build_query(  
            [
                "category" => $category,
                "page" => $page,
            ]
        );

        $href = e('?' . $array . '#recent');
        $activeClass = $isActive ? 'active' : '';

        echo '<a href="' . $href . '" class="pagination-btn' . $activeClass . '">' 
        . e((string) $page) . '</a>';
}

function show_topics($collection, $topics) {
    
    // define placeholder images - repeating list
    $placeholder_images = [
        "images/topic-1.png",
        "images/topic-2.png",
        "images/topic-3.png",
        "images/topic-4.png",
        "images/topic-5.png",
    ];


    foreach ($topics as $index => $tag):
        $tag_count = $collection->post_has_tags($tag);
        $image_path = asset(pick_image($placeholder_images, $index));
        $safe_tag = e($tag);
        $category_url = Article::buildCategoryUrl($tag);
?>
        <li class="slider-item">
            <a href="<?= e(url('?' . $category_url . '#recent')) ?>" 
               class='slider-card'
            >
                <figure class="slider-banner img-holder" style="--width: 507; --height: 608;">
                    <img src="<?= e($image_path) ?>" 
                         width="507" 
                         height="608"
                         loading="lazy" 
                         alt="<?= $safe_tag ?>" 
                         class="img-cover"
                    >
                </figure>
                <div class="slider-content">
                    <span class="slider-title"><?= $safe_tag ?></span>
                    <p class="slider-subtitle">
                        <?= $tag_count ?> <?= $tag_count === 1 ? 'article' : 'articles' ?>
                    </p>
                </div>
            </a>
        </li>
       <?php 
            endforeach;
    }

function show_categories( $topics ) {
    $articles_to_show = 2;

    // define placeholder images - repeating list
    $placeholder_images = [
        "images/tag1.png",
        "images/tag2.png",
        "images/tag3.png",
        "images/tag4.png",
        "images/tag5.png",
        // "images/tag6.png",
        "images/tag7.png",
        "images/tag8.png",
        "images/tag9.png",
        "images/tag10.png",
        "images/tag11.png",
        "images/tag12.png",
    ];
    foreach ($topics as $index => $tag) {
        // get the image based on index - repeating every 5
        $image_path = asset(pick_image($placeholder_images, $index));
        $safe_tag = e($tag);

        $a_url = http_build_query([ 
           "category" => $tag, // raw tag for URL encoding
           "show"     => $articles_to_show,
        ]);
        $href = e('?' . $a_url . '#recent');
        
        echo '<li>';
        echo '<a class="card tag-btn" href="' . $href . '"> ';
        echo '<img src="' . e($image_path) . '" width="32" height="32" loading="lazy" alt=" ' . $safe_tag . '">';
        echo '<p class="btn-text">' . $safe_tag . '</p>';
        echo '</a>';
        echo '</li>';
    }
}
/**
 * Can edit
 * 
 * simple login for now - based on sessions and query string, without loggging in
 * returns true if in query will be ?admin=cerealKiller or ?admin=logout
 * 
 * @return bool
 */ 
function can_edit(): bool
{
    if (session_status() === PHP_SESSION_NONE){
        session_start();
    }

    if ( ($_GET['admin'] ?? '') === 'cerealKiller') 
    {
        $_SESSION['is_admin'] = true;
    } elseif ( ($_GET['admin'] ?? '') === 'logout' ) 
    {
        unset($_SESSION['is_admin']);
    }

    return !empty($_SESSION['is_admin']);
}

function can_edit_comment( int $comment_id ): bool 
{
    $editable = $_SESSION['editable_comments'] ?? [];

    if ( ! is_array($editable))
    {
        return false;
    }

    return in_array( $comment_id, array_map('intval', $editable), true );
}

function render_not_found( 
    string $message = 'Article not found', 
    string $redirect = 'index.php',
    int $delay = NOT_FOUND_REDIRECT_SEC 
): never
{
    http_response_code(404);
    // wait 3 seconds, then navigate to index.php
    header( "Refresh: {$delay}; url={$redirect}" );
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title><?= e($message) ?></title>
        <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    </head>
    <body class="not-found-page" >
        <div class="card not-found-card">
            <h1 class="headline headline-2 not-found-title">
                <?= e($message) ?>
            </h1>
            <p class="not-found-text">
                Redirecting you in <?= $delay ?> seconds...
            </p>
            <p><a href="<?= e( $redirect )?>">Go there now</a></p>
        </div>
    </body>
</html>
<?php
    exit; 
}

function validate_id(int $input_type, string $key): ?int
{
    $options = ["options" => 
                    [ "min_range" => MIN_ENTITY_ID ] 
               ];

    $id = filter_input($input_type, $key, FILTER_VALIDATE_INT, $options);
    return is_int($id) ? $id : null;
}

function validate_article_input(array $input, array $valid_tag_ids): array
{
    $data = [
       'title'     => is_string($input['title'] ?? '') ? trim($input['title']) : '',
       'badge'     => is_string($input['badge'] ?? '') ? trim($input['badge']) : '',
       'author'    => is_string($input['author'] ?? '')? trim($input['author']): '',
       'image'     => is_string($input['image'] ?? '') ? trim($input['image']) : '',
       'full_text' => is_string($input['full_text'] ?? '') ? trim($input['full_text']) : '',
    ];

    $raw_tags = is_array($input['tags'] ?? null) ? $input['tags'] : [];

    $data['tags'] = array_values(array_intersect(
            array_map('intval', $raw_tags), 
            $valid_tag_ids
    ));

    $errors = [];

    if ( $data['title'] === '' )
    {
        $errors[] = 'Article title is required';
    }

    if ( $data['full_text'] === '' )
    {
        $errors[] = 'Content is required';
    } else if ( strlen($data['full_text']) > MAX_CONTENT_BYTES )
    {
        $errors[] = 'Content is too long.';
    }

    $fields = [
        'Title'      => $data['title'],
        'Badge'      => $data['badge'],
        'Author'     => $data['author'],
        'Image path' => $data['image'],
    ];


    foreach ($fields as $label => $value )
        {
            if ( mb_strlen($value) > MAX_FIELD_LENGTH )
            {
                $errors[] = "$label must be " . MAX_FIELD_LENGTH. " characters or fewer";
            }
        }

    return [
        'data'   => $data,
        'errors' => $errors 
    ];
}

function validate_comment_input(
    array $input,
    bool $require_author_name = true
): array 
{
    // Normalize input
    $data = [
        'author_name'  => is_string($input['author_name'] ?? '') 
                          ? trim( $input['author_name'] )
                          : '',

        'comment_text' => is_string( $input['comment_text'] ?? '' )
                          ? trim( $input['comment_text'] )
                          : ''
    ];

    $errors = [];

    // Validate author name, only when adding comment
    if ($require_author_name)
    {
        if ($data['author_name'] === '')
        {
            $errors[] = 'Author name is required';
        } else if ( mb_strlen($data['author_name'] ) > MAX_AUTHOR_NAME_LENGTH )
        {
            $errors[] = 'Author name is too long (max ' . MAX_AUTHOR_NAME_LENGTH . ' characters).';
        }
    }

    // validate comment text
    if ($data['comment_text'] === '')
    {
        $errors[] = 'Comment text is required';
    } else if ( mb_strlen($data['comment_text']) > MAX_COMMENT_LENGTH )
    {
        $errors[] = 'Your comment is too long (max ' . MAX_COMMENT_LENGTH . ' characters).';
    }

    return [
        'data'   => $data,
        'errors' => $errors 
    ];
}

function csrf_token_is_valid(): bool 
{
    return isset( $_POST['csrf_token'], $_SESSION['csrf_token'] ) 
        && is_string( $_POST['csrf_token'] )
        && is_string( $_SESSION['csrf_token'] )
        && hash_equals( $_SESSION['csrf_token'], $_POST['csrf_token']);
}

function verify_csrf_token(): void 
{
    if ( !csrf_token_is_valid() )  
    {
        http_response_code(403);
        exit('Invalid CSRF token'); 
    }
}

function json_response( int $status, array $payload ): never
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($payload);
    exit;
}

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
                                   value="<?= e($_SESSION['csrf_token']) ?>">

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
                             <?= date(DATE_FORMAT_DATETIME, 
                                 strtotime($comment['created_at']) )
                             ?>
                        </time>
                    </div>
                </div>
            </div>
        </li>
        <?php return (string) ob_get_clean();
}

function e(string $value): string 
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function url( string $path = '', string $base = BASE_URL ): string
{
    $url = rtrim($base, '/') . '/' . ltrim($path, '/');
    return filter_var($url, FILTER_SANITIZE_URL );
}

function asset( string $path, string $base = BASE_URL . '/assets/' ): string
{
    $url = rtrim($base, '/') . '/' . ltrim($path, '/');
    return filter_var( $url, FILTER_SANITIZE_URL );
}


