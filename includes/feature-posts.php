<!-- 
    #FEATURED POSTS
-->
<section class="section feature" aria-label="feature" id="featured">
    <div class="container">
        <h2 class="headline headline-2 section-title">
            <span class="span">Editor's picked</span>
        </h2>
        <p class="section-text">
            Featured and highly rated articles
        </p>
        <ul class="feature-list">
            <?php

            $articles_current_count = max(2, (int)($_GET['show'] ?? 2));
            
            $feature_posts = array_slice( $collection->getArticles(), 0, $articles_current_count );

            foreach ($feature_posts as $article): 
                $date = new DateTime($article->date);
            ?>
            
            <li>
                <article class="card feature-card">
                    <figure class="card-banner img-holder" style="--width: 1602; --height: 903;">
                        <img src="
                        <?= e($article->image ?? asset('images/featured-1.png') ) ?>"
                            alt="<?= e($article->title) ?>" 
                            class="img-cover"
                            width="1602" loading="lazy" height="903">
                    </figure>

                    <div class="card-content">
                        <div class="card-wrapper">
                            <div class="card-tag">
                                <?= $article->renderTagLinks() ?>
                            </div>
                            <div class="wrapper">
                                <ion-icon name="time-outline" aria-hidden="true"></ion-icon>
                                <span class="span"><?= $article->getReadTime() ?></span>
                            </div>
                        </div>
                        <h3 class="headline headline-3">
                            <a href="<?= url('article.php?id='.$article->id) ?>"  
                               class="card-title hover-2">
                                <?= e($article->title) ?>
                            </a>
                        </h3>
                        <div class="card-wrapper">
                            <div class="profile-card">
                                <img src="<?= e(asset('images/author-1.png')) ?>"
                                     width="48" 
                                     height="48"
                                     loading="lazy" 
                                     alt="<?= e($article->author ?? 'Author') ?>" 
                                     class="profile-banner">
                                <div>
                                    <p class="card-title">
                                        <?= e($article->author ?? 'Unknown') ?> 
                                    </p>
                                    <p class="card-subtitle">
                                        <?= e($date->format(DATE_FORMAT_POST)) ?>
                                    </p>
                                </div>
                            </div>
                            <a href="<?= url('article.php?id='.$article->id) ?>" 
                               class="card-btn"
                            >
                                Read more
                            </a>
                        </div>
                    </div>
                </article>
            </li>
            <?php endforeach ?>
        </ul>
        
        <?php

        // show max articles, don't exceed $articles_total_count
        $articles_to_show = min($articles_current_count + 2, $articles_total_count);
        
        if ($articles_current_count < $articles_total_count): ?>

            <a href="<?= url('./?show='.$articles_to_show.'#featured') ?>" 
               class="btn btn-secondary">
                <span class="span">Show more posts</span>
                <ion-icon name="arrow-forward" aria-hidden="true"></ion-icon>
            </a>
            <?php endif; ?>
    </div>
    <img src="<?= asset('images/shadow-3.svg') ?>" 
         width="500" 
         height="1600" 
         loading="lazy"
         class="feature-bg"
    >
</section>