    <!-- 
      -  #FOOTER
     -->
    <footer>
        <div class="card footer">
            <div class="section footer-top">
                <div class="footer-brand">
                    <a href=" <?= e(url()) ?> " class="logo">
                        <img src=" <?= e(asset('images/patrik-high-resolution-logo-transparent.png'))?>"
                         width="119" 
                         height="37"
                         loading="lazy" 
                         alt="Patrik logo">
                    </a>
                    <p class="footer-text">
                        It was fun to create this website :)
                    </p>
                    <p class="footer-list-title footer-text address">
                        Eastern Slovakia, in the middle <br>
                        of nowhere
                    </p>
                </div>
                <div class="footer-list">
                    <p class="footer-list-title">
                        Categories
                    </p>
                    <ul>
                        <?php
                            $categories = isset($collection) 
                                ? $collection->get_tags() 
                                : ($tags_array ?? []);
                            
                            foreach ($categories as $tag): 
                                $category_url = 
                                url('?category='. urlencode((string) $tag).'#recent');
                            ?>
                                <li>
                                    <a href="<?= $category_url ?>" 
                                       class='footer-link hover-2'>
                                        <?= e( (string) $tag) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                    </ul>
                </div>

                <div class="footer-list" id="newsletter">
                    <p class="footer-list-title">
                        Newsletter
                    </p>
                    <p class="footer-text">
                        Sign up to be first to receive the latest articles.
                    </p>
                    <div class="input-wrapper">
                        <input type="text" name="name" placeholder="Your name" required autocomplete="name"
                            class="input-field">
                        <ion-icon name="person-outline" aria-hidden="true"></ion-icon>
                    </div>
                    <div class="input-wrapper">
                        <input type="email" name="email_address" placeholder="Email address" required autocomplete="email"
                            class="input-field">
                        <ion-icon name="mail-outline" aria-hidden="true"></ion-icon>
                    </div>
                    <a href="#" class="btn btn-primary">
                        <span class="span">Subscribe</span>
                        <ion-icon name="arrow-forward" aria-hidden="true"></ion-icon>
                    </a>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="copyright">
                    &copy;<?= date("Y") ?>
                    Blog design inspired by <a href="#" class="copyright-link">codewithsadee.
                    </a><br>
                    Created by me.
                </p>
                <ul class="social-list">
                    <li>
                        <a href="#" class="social-link">
                            <ion-icon name="logo-twitter"></ion-icon>
                            <span class="span">Twitter</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" class="social-link">
                            <ion-icon name="logo-linkedin"></ion-icon>
                            <span class="span">LinkedIn</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" class="social-link">
                            <ion-icon name="logo-instagram"></ion-icon>
                            <span class="span">Instagram</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </footer>



    <!-- 
         #BACK TO TOP 
    -->

    <a href="#top" class="back-top-btn" aria-label="back to top" data-back-top-btn>
        <ion-icon name="arrow-up-outline" aria-hidden="true"></ion-icon>
    </a>


    <!-- custom js link -->
    <script 
        src="<?= e(asset( 'js/jquery.js' )) ?>">
    </script>
    <script 
        src="<?= e(asset( 'js/script.js' )) ?>">
    </script>

    <!-- ionicon link -->
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js">
    </script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js">
    </script>
</body>

</html>