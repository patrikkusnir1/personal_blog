<?php 
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

// create articles
$collection = ArticleCollection::fromDatabase($pdo);

// get topics from collection and show them
$topics = $collection->get_tags();

// count articles
$articles_total_count = count($collection->getArticles());


// TODO: add in the future guest count
$visit_count = 5;


include_once __DIR__ . '/includes/header.php';

?> 

<!-- MAIN -->

    <main>
            <?php 
                include_once __DIR__ . '/includes/hero.php'; 
                include_once __DIR__ . '/includes/topics-slider.php';
                include_once __DIR__ . '/includes/feature-posts.php';
                include_once __DIR__ . '/includes/popular-tags.php';
                include_once __DIR__ . '/includes/recent-posts.php';
            ?>
    </main>

    <?php include_once __DIR__ . '/includes/footer.php'; ?>