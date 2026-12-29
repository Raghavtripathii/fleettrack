<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FleetTrack</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fa;
            color: #172033;
        }

        header {
            background: #14243a;
            color: white;
            padding: 16px 28px;
        }

        header a {
            color: white;
            text-decoration: none;
        }

        header nav {
            margin-top: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        header nav a:hover {
            text-decoration: underline;
        }

        main {
            max-width: 900px;
            margin: 35px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
        }

        label {
            display: block;
            margin-top: 16px;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
        }

        button {
            margin-top: 20px;
            padding: 11px 18px;
            border: 0;
            border-radius: 5px;
            background: #2563eb;
            color: white;
            cursor: pointer;
        }

        .auth-card {
            max-width: 400px;
            margin: 20px auto;
        }

        .alert {
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            color: #b91c1c;
        }

        @media (max-width: 600px) {
            main {
                margin: 15px;
                padding: 18px;
            }

            header {
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<header>
    <strong><a href="/">FleetTrack</a></strong>

    <?php if (Auth::check()): ?>
        <nav>
            <a href="/">Dashboard</a>
            <a href="/vehicles">Vehicles</a>
            <a href="/drivers">Drivers</a>
            <a href="/devices">Devices</a>
            <a href="/tracking">Live Tracking</a>
            <a href="/trips">Trips</a>
            <a href="/reports">Reports</a>
            <a href="/geofences">Geofences</a>
            <?php
                try {
                    $unreadAlerts = (int) Database::connect()->query(
                        'SELECT COUNT(*) FROM alerts WHERE acknowledged_at IS NULL'
                    )->fetchColumn();
                } catch (\Throwable $e) {
                    $unreadAlerts = 0;
                }
            ?>
            <a href="/alerts">Alerts <span id="nav-alert-badge" style="background:#dc2626;color:#fff;border-radius:999px;padding:2px 7px;font-size:12px;"><?= $unreadAlerts ?></span></a>
        </nav>
    <?php endif; ?>
</header>

<main>
    <?= $content ?>
</main>

</body>
</html>
