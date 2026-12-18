
<section class="hero-section text-center mb-5">
    <div class="mb-3">
        <span class="badge bg-primary">Fleet Management System</span>
    </div>

    <h1 class="display-4 fw-bold">
        Welcome to <?= App\Core\View::e($appName) ?>
    </h1>

    <p class="lead text-secondary mt-3">
        GPS Vehicle Tracking and Fleet Management Backend
    </p>

    <p class="text-secondary">
        Your application foundation is now running.
    </p>
</section>

<div class="row g-4">

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Fleet Tracking</h5>
                <p class="card-text text-secondary">
                    Monitor vehicle locations and movement.
                </p>
                <span class="badge bg-secondary">Phase 4</span>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">GPS Device API</h5>
                <p class="card-text text-secondary">
                    Receive and process GPS pings securely.
                </p>
                <span class="badge bg-secondary">Phase 3</span>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Fleet Management</h5>
                <p class="card-text text-secondary">
                    Manage vehicles, drivers and tracking devices.
                </p>
                <span class="badge bg-secondary">Phase 2</span>
            </div>
        </div>
    </div>

</div>

<div class="alert alert-success mt-5">
    <strong>Foundation status:</strong>
    PHP MVC application is running successfully.
</div>
