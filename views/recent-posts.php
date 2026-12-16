<!-- 
    #RECENT POST
-->
<section class="section recent-post" id="recent" aria-labelledby="recent-label">
    <div class="container">
        <div class="post-main">
            <h2 class="headline headline-2 section-title">
                <span class="span">
                    Recent posts
                </span>
            </h2>
            <p class="section-text">
                Don't miss the latest trends. We have currently <?= count($collection->getArticles()) ?> recent posts on our website across <?= count($collection->get_tags()) ?> topics.
            </p>
            <ul class="grid-list">
                <?php
                $current_category = $_GET["category"] ?? "";

                // get category and filter posts by category
                $filtered_posts = array_filter($collection->getArticles(),function($article) use ($current_category) {
                    return $article->postHasCategory( $current_category );
                });

                // count filtered posts
                $articles_total_count = count($filtered_posts);

                // calculate pagination count
                $pagination_count = ceil( 
                    $articles_total_count / ARTICLES_PER_PAGE );

                // validate page
                $options = [
                    'options' => [
                    "min_range" => 1, 
                    "max_range" => $pagination_count
                    ]
                ];
                $current_page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT, $options) ?: 1;

                // slice posts
                
                $paginated_posts = array_slice( $filtered_posts, ( ($current_page - 1) * ARTICLES_PER_PAGE), ARTICLES_PER_PAGE  );
                
                // show posts
                foreach ($paginated_posts as $article):             
                ?>
                
                <li>
                    <article class="recent-post-card">
                        <figure class="card-banner img-holder" style="--width: 271; --height: 258 ;">
                        
                            <img src="<?= e($article->image ?? 
                                asset('images/recent-post-1.jpg'))  ?>" 
                                alt="<?= e($article->title) ?>" 
                                width="271" 
                                height="258" 
                                class="img-cover" 
                                loading="lazy">
                        </figure>
                        <div class="card-content">
                            <span class="card-badge">
                                <?= e($article->badge ?? '') ?>
                            </span>

                            <h3 class="headline headline-3 card-title">
                                <a href="<?= url('article.php?id='.$article->id) ?>" 

                                    class="link hover-2">
                                    <?= e($article->title) ?></a>
                            </h3>
                            <p class="card-text">
                                <?= e($article->getExcerpt()) ?>
                            </p>

                            <div class="card-wrapper">
                                <div class="card-tag">
                                    <?= $article->renderTagLinks() ?>
                                </div>

                                <div class="wrapper">
                                    <ion-icon name="time-outline" aria-hidden="true"></ion-icon>
                                    <span class="span">
                                        <?= e($article->getReadTime()) ?>
                                    </span>
                                </div>

                                <a  href="<?= url(
                                    'article.php?id='.$article->id).'#comments' ?>" 
                                    class="wrapper hover-2">
                                    <ion-icon name="chatbubble-outline" aria-hidden="true"></ion-icon>
                                    <span class="span"><?= $article->comment_count ?></span>
                                </a>
                            </div>
                        </div>
                    </article>
                </li>
                <?php endforeach ?>
            </ul>
            <nav aria-label="pagination" class="pagination">
                <?php
                
                //  create pagination backward arrow

                    if ( $current_page > 1)
                    {
                        render_arrow_link(
                            $current_category, 
                            $current_page - 1, 
                            "previous page", 
                            "arrow-back"
                        ); 
                    };
                
                // create pagination buttons based on articles count
                $pagination = 1;

                while ( $pagination < $pagination_count + 1 ) {


                    if ( $pagination == $current_page ) 
                        {
                        render_number_link($current_category, $pagination, true);
                        }
                    else 
                    {
                        render_number_link($current_category, $pagination);
                    }
                    $pagination++;
                } 
                    
                //  create pagination forward arrow -->

                    if ( $current_page <= $pagination_count - 1) 
                    {
                        render_arrow_link(
                            $current_category, 
                            $current_page + 1, 
                            "next page", 
                            "arrow-forward"
                        ); 
                    }

                    if ( $pagination_count > 5) 
                    {
                        echo '<a href="#" class="pagination-btn" aria-label="more page">
                            ...
                            </a>';
                    }
                ?>
            </nav>
        </div>
        <?php require_once __DIR__ . '/sidebar.php' ?>
    </div>
</section>