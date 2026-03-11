// ============================================
// assets/js/script.js
// Fully connected to PHP API endpoints
// ============================================

// ---- DOM READY ----
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('settings-user').textContent = CURRENT_USER;
    showSection('dashboard');
    startMonitoring();
});

// ---- SECTIONS ----
function showSection(id) {
    const sections = ['dashboard', 'live', 'pollution', 'alerts', 'settings'];

    sections.forEach(s => {
        document.getElementById(s).style.display = 'none';
        const nav = document.getElementById('nav-' + s);
        if (nav) nav.classList.remove('active');
    });

    document.getElementById(id).style.display = 'block';
    const nav = document.getElementById('nav-' + id);
    if (nav) nav.classList.add('active');

    // Load section-specific data
    if (id === 'alerts')    loadAlerts();
    if (id === 'pollution') loadStats();
    if (id === 'dashboard') { loadStats(); loadHistory(); }
}

// ---- LOGOUT ----
async function doLogout() {
    const fd = new FormData();
    fd.append('action', 'logout');
    await fetch('api/auth.php', { method: 'POST', body: fd });
    window.location.href = 'index.php';
}

// ============================================
// SMOG DATA
// ============================================
let smogLevel   = 0;
let historyData = [];

// Simulate sensor + save to DB every 5 seconds
function startMonitoring() {
    updateSmog();
    setInterval(updateSmog, 5000);
}

async function updateSmog() {
    smogLevel = Math.floor(Math.random() * 200);

    // Save to database
    const fd = new FormData();
    fd.append('action', 'save');
    fd.append('value',  smogLevel);
    await fetch('api/smog.php', { method: 'POST', body: fd });

    // Update live UI
    updateLiveBar(smogLevel);

    // Reload data from DB
    await loadHistory();
    await loadStats();
}

function updateLiveBar(value) {
    document.getElementById('smog-level').textContent = value;
    document.getElementById('current-pollution').textContent = value;

    const bar     = document.getElementById('smog-bar');
    const percent = Math.min((value / 200) * 100, 100);
    bar.style.width = percent + '%';

    const statusEl = document.getElementById('smog-status');

    if (value < 50) {
        bar.style.background   = '#2ecc71';
        statusEl.textContent   = '✅ Air Quality: Good';
        statusEl.style.color   = '#2ecc71';
    } else if (value < 100) {
        bar.style.background   = '#f1c40f';
        statusEl.textContent   = '⚠️ Air Quality: Moderate';
        statusEl.style.color   = '#f1c40f';
    } else if (value < 150) {
        bar.style.background   = '#e67e22';
        statusEl.textContent   = '🟠 Air Quality: Unhealthy';
        statusEl.style.color   = '#e67e22';
    } else {
        bar.style.background   = '#e74c3c';
        statusEl.textContent   = '🚨 Air Quality: Hazardous!';
        statusEl.style.color   = '#e74c3c';
    }
}

// ---- LOAD HISTORY FROM DB ----
async function loadHistory() {
    const res  = await fetch('api/smog.php?action=history');
    const data = await res.json();
    if (!data.success) return;

    historyData = data.data;   // [{value, time}, ...]

    // History list
    const list = document.getElementById('history-list');
    list.innerHTML = '';
    historyData.forEach(h => {
        const li       = document.createElement('li');
        li.textContent = `${h.time} → ${h.value} μg/m³`;
        list.appendChild(li);
    });

    // Chart
    updateChart();
}

// ---- LOAD STATS FROM DB ----
async function loadStats() {
    const res  = await fetch('api/smog.php?action=stats');
    const data = await res.json();
    if (!data.success) return;

    document.getElementById('avg-smog').textContent      = (data.avg_smog  ?? 0) + ' μg/m³';
    document.getElementById('max-smog').textContent      = (data.max_smog  ?? 0) + ' μg/m³';
    document.getElementById('alert-count').textContent   = data.alert_count ?? 0;
    document.getElementById('avg-pollution').textContent = (data.avg_smog  ?? 0) + ' μg/m³';
    document.getElementById('max-pollution').textContent = (data.max_smog  ?? 0) + ' μg/m³';
}

// ---- LOAD ALERTS FROM DB ----
async function loadAlerts() {
    const res  = await fetch('api/smog.php?action=alerts');
    const data = await res.json();

    const alertDiv = document.getElementById('alerts-content');
    alertDiv.innerHTML = '';

    if (!data.success || data.data.length === 0) {
        alertDiv.innerHTML = '<p style="color:#aaa;">No high-smog alerts recorded.</p>';
        return;
    }

    data.data.forEach(a => {
        const p       = document.createElement('p');
        p.textContent = `🚨 ${a.time} → ${a.value} μg/m³ — ${a.message}`;
        alertDiv.appendChild(p);
    });
}

// ============================================
// CHART
// ============================================
const ctx = document.getElementById('smogChart').getContext('2d');
const smogChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [],
        datasets: [{
            label: 'Smog Level (μg/m³)',
            data: [],
            borderColor: '#4e9af1',
            backgroundColor: 'rgba(78,154,241,0.1)',
            fill: true,
            tension: 0.4,
            pointRadius: 3
        }]
    },
    options: {
        responsive: true,
        animation: false,
        plugins: {
            legend: { labels: { color: '#fff' } }
        },
        scales: {
            x: { ticks: { color: '#aaa' }, grid: { color: '#2b2d36' } },
            y: { beginAtZero: true, ticks: { color: '#aaa' }, grid: { color: '#2b2d36' } }
        }
    }
});

function updateChart() {
    const reversed = [...historyData].reverse();
    smogChart.data.labels              = reversed.map(h => h.time);
    smogChart.data.datasets[0].data   = reversed.map(h => parseFloat(h.value));
    smogChart.update();
}
