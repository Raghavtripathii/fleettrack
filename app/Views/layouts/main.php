
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= App\Core\View::e($appName ?? 'FleetTrack') ?></title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link href="/assets/css/app.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark px-4">
    <a class="navbar-brand fw-bold" href="/">
        FleetTrack
    </a>

    <span class="text-light">
        GPS Fleet Management
    </span>
</nav>

<main class="container py-5">
    <?= $content ?>
</main>

<footer class="text-center text-secondary py-4">
    FleetTrack &copy; <?= date('Y') ?>
    <br>
    PHP and MySQL Fleet Management System
</footer>

</body>
</html>
