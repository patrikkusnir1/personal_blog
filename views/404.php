<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title><?= e($message) ?></title>
        <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    </head>
    <body class="not-found-page">
        <div class="card not-found-card">
            <h1 class="headline headline-2 not-found-title">
                <?= e($message) ?>
            </h1>
            <p class="not-found-text">
                Redirecting you in <?= $delay ?> seconds...
            </p>
            <p><a href="<?= e($redirect)?>">Go there now</a></p>
        </div>
    </body>
</html>
