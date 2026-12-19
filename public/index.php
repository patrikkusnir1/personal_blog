<?php 
declare(strict_types=1);

require_once __DIR__ . '/../src/init.php';

// create articles
$collection = ArticleCollection::fromDatabase($pdo);

// get topics from collection and show them
$topics = $collection->get_tags();

// count articles
$articles_total_count = count($collection->getArticles());


// TODO: add in the future guest count
$visit_count = 5;


require_once VIEWS_PATH . '/header.php';

?> 

<!-- MAIN -->

    <main>
            <?php 
                include_once VIEWS_PATH . '/hero.php'; 
                include_once VIEWS_PATH . '/topics-slider.php';
                include_once VIEWS_PATH . '/feature-posts.php';
                include_once VIEWS_PATH . '/popular-tags.php';
                include_once VIEWS_PATH . '/recent-posts.php';
            ?>
    </main>

    <?php require_once VIEWS_PATH . '/footer.php'; ?>