<?php
// ============================================
// dashboard.php - Main Dashboard (protected)
// ============================================
require_once 'includes/auth.php';
requireLogin();

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Vehicle Smog Detection – Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div id="dashboard-page" class="dashboard-page">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <h2>Smart Vehicle Smog Detection</h2>
        <ul>
            <li onclick="showSection('dashboard')"  class="active" id="nav-dashboard">📊 Dashboard</li>
            <li onclick="showSection('live')"        id="nav-live">🔴 Live Monitoring</li>
            <li onclick="showSection('pollution')"   id="nav-pollution">🌫️ Pollution Levels</li>
            <li onclick="showSection('alerts')"      id="nav-alerts">🚨 Alerts</li>
            <li onclick="showSection('settings')"    id="nav-settings">⚙️ Settings</li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- ===== DASHBOARD ===== -->
        <div id="dashboard" class="section">
            <h2>Smart Vehicle Smog Dashboard</h2>
            <div class="dashboard-summary">
                <div class="metric-card blue">
                    <div class="metric-icon">💨</div>
                    <div class="metric-info">
                        <div class="metric-label">Average Smog</div>
                        <div class="metric-value" id="avg-smog">— μg/m³</div>
                    </div>
                </div>
                <div class="metric-card green">
                    <div class="metric-icon">⚡</div>
                    <div class="metric-info">
                        <div class="metric-label">Max Smog</div>
                        <div class="metric-value" id="max-smog">— μg/m³</div>
                    </div>
                </div>
                <div class="metric-card yellow">
                    <div class="metric-icon">🚨</div>
                    <div class="metric-info">
                        <div class="metric-label">Alerts</div>
                        <div class="metric-value" id="alert-count">0</div>
                    </div>
                </div>
                <div class="metric-card cyan">
                    <div class="metric-icon">🖧</div>
                    <div class="metric-info">
                        <div class="metric-label">Sensors Online</div>
                        <div class="metric-value" id="sensor-count">1</div>
                    </div>
                </div>
            </div>

            <div class="dashboard-content">
                <div class="chart-panel">
                    <h3>Smog Levels Over Time</h3>
                    <canvas id="smogChart"></canvas>
                </div>
                <div class="history-panel">
                    <h3>Event / History</h3>
                    <ul id="history-list"></ul>
                </div>
            </div>
        </div>

        <!-- ===== LIVE MONITORING ===== -->
        <div id="live" class="section" style="display:none;">
            <button class="back-btn" onclick="showSection('dashboard')">← Back</button>
            <h2>Live Smog Monitoring</h2>
            <p>Current Smog Level: <span id="smog-level">—</span> μg/m³</p>
            <div id="smog-intensity"><div id="smog-bar"></div></div>
            <p id="smog-status" style="margin-top:1rem; font-weight:bold; font-size:1rem;"></p>
        </div>

        <!-- ===== POLLUTION LEVELS ===== -->
        <div id="pollution" class="section" style="display:none;">
            <button class="back-btn" onclick="showSection('dashboard')">← Back</button>
            <h2>Pollution Levels</h2>
            <p>Current Smog: <span id="current-pollution">—</span> μg/m³</p>
            <p>Average Smog: <span id="avg-pollution">—</span> μg/m³</p>
            <p>Max Smog:     <span id="max-pollution">—</span> μg/m³</p>
        </div>

        <!-- ===== ALERTS ===== -->
        <div id="alerts" class="section" style="display:none;">
            <button class="back-btn" onclick="showSection('dashboard')">← Back</button>
            <h2>Alerts</h2>
            <div id="alerts-content"><p style="color:#aaa;">No alerts yet.</p></div>
        </div>

        <!-- ===== SETTINGS ===== -->
        <div id="settings" class="section" style="display:none;">
            <button class="back-btn" onclick="showSection('dashboard')">← Back</button>
            <h2>Settings</h2>
            <p>Logged in as: <strong id="settings-user"><?= htmlspecialchars($user['username']) ?></strong></p>
            <br>
            <button onclick="doLogout()">Logout</button>
        </div>

    </main>
</div>

<!-- Pass PHP session data to JS -->
<script>
    const CURRENT_USER = <?= json_encode($user['username']) ?>;
</script>
<script src="assets/js/script.js"></script>
</body>
</html>
