<?php
require_once '../../global/auth.php';
if (empty($_SESSION['username']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    http_response_code(empty($_SESSION['username']) ? 401 : 403);
    header('Location: ../../login_page/html/login.php');
    exit('You do not have permission to access this page.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aquatica | Device Monitoring</title>
    <link rel="stylesheet" href="../../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/homepage.css">
    <link rel="stylesheet" href="../css/device.css">
    <script src="../../bootstrap_template/js/bootstrap.bundle.min.js" defer></script>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <a class="brand" href="homepage.php">
                <span class="brand-logo">A</span>
                <span>Aquatica</span>
            </a>

            <p class="menu-title">MAIN MENU</p>
            <nav class="nav flex-column" aria-label="Main navigation">
                <a class="nav-link" href="homepage.php">Dashboard</a>
                <a class="nav-link" href="inventory.php">Inventory</a>
                <a class="nav-link active" href="device.php" aria-current="page">Device Monitoring</a>
                <a class="nav-link" href="#accountsModal" data-bs-toggle="modal" data-bs-target="#accountsModal">Manage accounts</a>
                <a class="nav-link create-account-nav-link" href="../../login_page/html/signup.php">Create account</a>
            </nav>
            <a class="sidebar-logout" href="../../login_page/logout.php">Logout</a>
            <div class="sidebar-workspace">
                <span class="sidebar-status-dot" aria-hidden="true"></span>
                <span><strong>Nasugbu Aquatica</strong><small>Admin workspace</small></span>
            </div>
        </aside>

        <main class="main-content device-content">
            <div class="device-breadcrumb d-flex align-items-center justify-content-between">
                <nav aria-label="Breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="homepage.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Device monitoring</li>
                    </ol>
                </nav>
                <span class="device-location"><span aria-hidden="true"></span>Nasugbu Aquatica</span>
            </div>

            <header class="device-header">
                <div>
                    <p class="welcome-label">DEVICE MONITORING</p>
                    <h1>Water monitoring</h1>
                    <p class="page-subtitle">Current water and room measurements.</p>
                </div>
                <div class="device-status status-offline" id="device-status"><span aria-hidden="true"></span><strong>Device offline</strong><small id="device-updated">Updated --:--:--</small></div>
            </header>

            <section class="row g-3 g-xl-4 monitoring-cards" aria-label="Water and room measurements">
                <div class="col-12 col-md-4">
                    <article class="monitor-card ph-card card border-0 h-100">
                        <div class="monitor-top">
                            <div class="monitor-icon" aria-hidden="true">pH</div>
                            <span class="reading-status status-offline" id="ph-status"><span></span> No data</span>
                        </div>
                        <p class="monitor-label">Water pH</p>
                        <div class="reading-value"><span id="ph-value">No data</span> <span>pH</span></div>
                        <p class="reading-description">Water acidity level</p>
                        <div class="ph-scale" aria-label="pH scale from 0 to 14">
                            <div class="ph-scale-track"><span id="ph-marker"></span></div>
                            <div class="ph-scale-labels"><span>0</span><span>7</span><span>14</span></div>
                        </div>
                        <div class="measurement-note"><span class="measurement-note-icon"
                                aria-hidden="true">&#8596;</span><span><small>Reference range</small><strong>6.5 &ndash; 8.0 pH</strong></span>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-md-4">
                    <article class="monitor-card humidity-card card border-0 h-100">
                        <div class="monitor-top">
                            <div class="monitor-icon" aria-hidden="true">%</div>
                            <span class="reading-status status-good" id="humidity-status"><span></span> Normal</span>
                        </div>
                        <p class="monitor-label">Humidity</p>
                        <div class="reading-value"><span id="humidity-reading">--</span> <span>%</span></div>
                        <p class="reading-description">Air humidity near the aquarium</p>
                        <div class="measurement-note"><span class="measurement-note-icon" aria-hidden="true">&#9678;</span><span><small>Reading
                                    type</small><strong>Ambient air</strong></span></div>
                    </article>
                </div>

                <div class="col-12 col-md-4">
                    <article class="monitor-card temperature-card card border-0 h-100">
                        <div class="monitor-top">
                            <div class="monitor-icon" aria-hidden="true">&#176;C</div>
                            <span class="reading-status status-good" id="temperature-status"><span></span> Normal</span>
                        </div>
                        <p class="monitor-label">Water temperature</p>
                        <div class="reading-value"><span id="temperature-reading">--</span> <span>&#176;C</span></div>
                        <p class="reading-description">Current aquarium temperature</p>
                        <div class="measurement-note"><span class="measurement-note-icon" aria-hidden="true">&#8596;</span><span><small>Example
                                    range</small><strong>24 &ndash; 28 &#176;C</strong></span></div>
                    </article>
                </div>
            </section>

            <section class="feeder-section" aria-labelledby="feeder-title">
                <div class="feeder-heading">
                    <div>
                        <p class="welcome-label">AUTOMATIC FEEDING</p>
                        <h2 id="feeder-title">Fish feeder</h2>
                    </div>
                    <span id="feeder-message" class="feeder-message" role="status" aria-live="polite"></span>
                </div>

                <div class="row g-3 g-xl-4">
                    <div class="col-12 col-lg-6">
                        <article class="monitor-card feeder-card h-100">
                            <div class="monitor-top">
                                <div class="monitor-icon feeder-icon" aria-hidden="true">&#128031;</div>
                                <span id="feeder-status-pill" class="feeder-status status-ready"><span></span>Ready</span>
                            </div>
                            <p class="monitor-label">Feeder controller</p>
                            <div class="feeder-summary">
                                <div><small>Last fed</small><strong id="last-fed">No feeding yet</strong></div>
                                <div><small>Next alarm</small><strong id="next-feed">No alarm</strong></div>
                            </div>
                            <div class="feeder-control">
                                <button id="feed-now-button" type="button" class="btn feeder-button">Feed now</button>
                            </div>
                        </article>
                    </div>

                    <div class="col-12 col-lg-6">
                        <article class="monitor-card feeder-card h-100">
                            <div class="monitor-top">
                                <div>
                                    <p class="monitor-label mb-1">Daily alarms</p>
                                    <h3 class="feeder-card-title">Feeding schedule</h3>
                                </div>
                                <div class="monitor-icon feeder-icon" aria-hidden="true">&#9200;</div>
                            </div>
                            <form id="alarm-form" class="alarm-form">
                                <div>
                                    <label for="alarm-time">Time</label>
                                    <input id="alarm-time" name="feed_time" type="time" class="form-control" required>
                                </div>
                                <button type="submit" class="btn feeder-button">Add alarm</button>
                            </form>
                            <div id="alarm-list" class="alarm-list" aria-live="polite"></div>
                        </article>
                    </div>

                    <div class="col-12">
                        <article class="monitor-card history-card">
                            <div class="monitor-top">
                                <div>
                                    <p class="monitor-label mb-1">Activity</p>
                                    <h3 class="feeder-card-title">Feeding history</h3>
                                </div>
                            </div>
                            <div id="feeder-history" class="history-list" aria-live="polite"></div>
                        </article>
                    </div>
                </div>
            </section>
        </main>
    </div>
<?php require 'manage-accounts.php'; ?>
<script src="../js/feeder.js?v=20261130"></script>
</body>
</html>
