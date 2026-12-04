<!doctype html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex">

    <title>We could not load this page</title>

    <style>
        <?= preg_replace('#[\r\n\t ]+#', ' ', file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . 'debug.css')) ?>
    </style>
</head>
<body>

    <div class="container text-center">

        <h1 class="headline">We could not load this page.</h1>

        <p class="lead">Something went wrong. Please refresh the page and try again. If the problem continues, contact the system administrator.</p>

    </div>

</body>

</html>
