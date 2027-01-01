<!-- 
    #POPULAR TAGS
-->

<?php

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
?>



<section class="tags" aria-labelledby="tag-label">
    <div class="container">
        <h2 class="headline headline-2 section-title"  id="tag-label">
            <span class="span">Popular Tags</span>
        </h2>

        <p class="section-text">
            Most searched keywords
        </p>

        <ul class="grid-list">
            <?php foreach ($topics as $index => $tag):
                // Get the image based on index - cycling through all available images
                $image_path = asset(pick_image($placeholder_images, $index));
                $safe_tag = e($tag);

                $category_url = Article::buildCategoryUrl($tag, $articles_to_show);
            ?>
                <li>
                    <a class="card tag-btn" href="<?= e('?' . $category_url . '#recent') ?>">
                        <img
                            src="<?= e($image_path) ?>"
                            width="32"
                            height="32"
                            loading="lazy"
                            alt="<?= $safe_tag ?>"
                        >
                        <p class="btn-text"><?= $safe_tag ?></p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
