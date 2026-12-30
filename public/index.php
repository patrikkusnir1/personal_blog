<?php
declare(strict_types=1);

// load init.php
require_once __DIR__ . '/../src/init.php';
// identify route and article id
$route = segment(1);

if ($route === false) {

    // Homepage

    // create articles
    $collection = ArticleCollection::fromDatabase($pdo);

    // get topics from collection and show them
    $topics = $collection->get_tags();

    // count articles
    $articles_total_count = count($collection->getArticles());

    // TODO: add in the future guest count
    $visit_count = 5;

    require_once VIEWS_PATH . '/partials/header.php';
    ?>

    <main>
        <?php
        include_once VIEWS_PATH . '/hero.php';
        include_once VIEWS_PATH . '/topics-slider.php';
        include_once VIEWS_PATH . '/feature-posts.php';
        include_once VIEWS_PATH . '/popular-tags.php';
        include_once VIEWS_PATH . '/recent-posts.php';
        ?>
    </main>

    <?php
    require_once VIEWS_PATH . '/partials/footer.php';

} else if ($route === 'article') {

    // ARTICLE

    // validate id and retrieve the article
    $article_id = validate_id_value(segment(2));

    if ($article_id === null) {
        render_not_found();
        exit;
    }

    $article = Article::findById($pdo, $article_id);

    // handle 404 errors if necessary
    if (!$article) {
        render_not_found();
        exit;
    }

    // include the header
    require_once VIEWS_PATH . '/partials/header.php';

    // include views/article.php
    require VIEWS_PATH . '/article.php';

    // include the footer
    require_once VIEWS_PATH . '/partials/footer.php';

} else if ($route === 'category') {

    // Category page

}
    else {

    // 404 page

}
?>













// homepage



?>


