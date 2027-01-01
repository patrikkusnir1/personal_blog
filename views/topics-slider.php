<!-- 
	#TOPICS SLIDER
-->
<?php

    $placeholder_images = [
        "images/topic-1.png",
        "images/topic-2.png",
        "images/topic-3.png",
        "images/topic-4.png",
        "images/topic-5.png",
    ];

?>
<section class="topics" id="topics" aria-labelledby="topic-label">
    <div class="container">
        <div class="card topic-card">
            <div class="card-content">
                <h2 class="headline headline-2 section-title card-title" id="topic-label">Hot topics</h2>
            </div>
            <p class="card-text">
                Don't miss out on the latest news about psychology and lifestyle. 
                We have <?= $articles_total_count ?> articles published here on website.
            </p>
            <div class="btn-group">
                <button class="btn-icon" aria-label="previous" data-slider-prev>
                    <ion-icon name="arrow-back" aria-hidden="true"></ion-icon>
                </button>
                <button class="btn-icon" aria-label="next" data-slider-next>
                    <ion-icon name="arrow-forward" aria-hidden="true"></ion-icon>
                </button>
            </div>
            <div class="slider" data-slider>
                <ul class="slider-list" data-slider-container>
                    <?php foreach ($topics as $index => $tag): ?>
                    <?php
                        $tag_count = $collection->countArticlesWithTag($tag);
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
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</section>
