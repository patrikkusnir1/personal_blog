<?php 
if ( session_status() === PHP_SESSION_NONE ) {
    session_start();
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

use function Tamtamchik\SimpleFlash\flash;

// variables

$name = "Patrik";
$full_name = "Patrik Kusnir";
$user_logged_in = true;
$new_messages_count = 3;
?>


<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 
        -primary meta tags 
    -->

    <title><?= e($name) ?> - Personal Blog Website</title>
    <meta name="title" content="<?= e($name) ?> - Personal Blog Website">
    <meta name="description" content="This is a blog about chess made by me">

    <!-- 
        -favicon 
    -->
    <link rel="shortcut icon" 
          href="<?= e(url( 'favicon.svg' )) ?>"
          type="image/svg+xml">

    <!-- 
        -google font link 
    -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- 
        -custom css link 
    -->
    <link rel="stylesheet" 
          href="<?=e(asset('css/style.css'))?> ">

    <!-- preload images -->
    <link rel="preload" as="image" href="<?= e( asset('images/author.png') ) ?>">
    <link rel="preload" as="image" href="<?= e( asset('images/pattern-2.svg') ) ?>">
    <link rel="preload" as="image" href="<?= e( asset('images/pattern-3.svg') ) ?>">
</head>

<body id="top">


    <!-- 
        -HEADER 
    -->

    <header class="header" data-header>
        <div class="container">
            <a href=" <?= e( url() ) ?>" class="logo">
                <img 
                    src="<?=e( asset('images/patrik-high-resolution-logo-transparent.png') )?>" 
                    width="119" 
                    height="37"
                    alt="Patrik logo">
            </a>

            <nav class="navbar" data-navbar>
                <div class="navbar-top">
                    <a href="<?= e( url() ) ?>" class="logo">
                        <img src="<?= e( asset('images/patrik-high-resolution-logo-transparent.png') ) ?>" 
                            width="119" height="37"
                            alt="name logo"
                        >
                    </a>
                    <button class="nav-close-btn" 
                            aria-label="close menu" 
                            data-nav-toggler
                    >
                        <ion-icon name="close-outline" aria-hidden="true"></ion-icon>
                    </button>
                </div>
                <ul class="navbar-list">

                    <li>
                        <a href="<?= e( url('#home') ) ?>" 
                           class="navbar-link hover-1" 
                           data-nav-toggler
                        >
                           Home
                        </a>
                    </li>
                    <li>
                        <a href="<?= e( url('#topics') ) ?>"
                           class="navbar-link hover-1" 
                           data-nav-toggler>
                            Topics
                       </a>
                    </li>
                    <li>
                        <a href="<?= e( url('#featured') ) ?>"
                           class="navbar-link hover-1" 
                           data-nav-toggler>
                           Featured Post
                       </a>
                    </li>
                    <li>
                        <a href="<?= e( url('#recent') ) ?>"
                           class="navbar-link hover-1" 
                           data-nav-toggler>
                           Recent Post
                       </a>
                    </li>
                    <li>
                        <a href="<?= e( url('#contact') ) ?>"
                           class="navbar-link hover-1" 
                           data-nav-toggler>
                           Contact
                       </a>
                    </li>
                </ul>
                
                <?php if (can_edit()): ?>
                    <div class="navbar-bottom">
                        <div class="profile-card">
                            <img src="<?= e(asset('images/author.jpg')) ?>" 
                                 alt="Patrik" 
                                 class="profile-banner" 
                                 width="48"
                                 height="48"
                            >
                            <div>
                                <p class="card-title">Hello <?= e($name) ?>!</p>
                                <p class="card-subtitle">You have <?= 
                                    e($new_messages_count) ?> new messages</p>
                            </div>
                        </div>

                        <div class="link-list">
                            <ul>
                                <li>
                                    <a class="navbar-bottom-link hover-1">Profile</a>
                                </li>
                                <li>
                                    <a class="navbar-bottom-link hover-1">Articles Saved</a>
                                </li>
                                <li>
                                    <a href="<?= e(url('create-post.php')) ?>" 
                                       class="navbar-bottom-link hover-1"
                                    >
                                       Add New Post
                                    </a>
                                </li>
                                <li>
                                    <a class="navbar-bottom-link hover-1">My likes</a>
                                </li>
                                <li>
                                    <a class="navbar-bottom-link hover-1">Account setting</a>
                                </li>
                                <li>
                                    <a href="<?= e(url('signout.php')) ?>" 
                                       class="navbar-bottom-link hover-1">
                                       Signout
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
                <p class="copyright-text">
                    Copyright <?= date("Y") ?> © <?= e($name) ?> - Personal Blog.
                </p>
            </nav>
            <a href="<?= e(url('#newsletter')) ?>" class="btn btn-primary">Subscribe</a>
            <button class="nav-open-btn" aria-label="open menu" data-nav-toggler>
                <ion-icon name="menu-outline" aria-hidden="true"></ion-icon>
            </button>
        </div>
    </header>

    <?php 
    $flash_output = function_exists('Tamtamchik\SimpleFlash\flash')
            ? flash()->display() 
            : '';
    ?>
    <?php if ( $flash_output !== '' ): ?>
        <div class="container flash-container">
            <?= $flash_output ?>
        </div>
    <?php endif; ?>