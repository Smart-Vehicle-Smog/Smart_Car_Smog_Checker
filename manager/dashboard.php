<?php
require_once '../includes/auth.php';
requireRole('manager');
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard – Smart Smog Detection</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>
<div class="dashboard-page">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="sidebar-icon">📋</span>
            <div>
                <h2>Smart Vehicle<br>Smog Detection</h2>
                <span class="role-badge manager-badge">Manager</span>
            </div>
        </div>
        <ul>
            <li onclick="showSection('overview')"  class="active" id="nav-overview">📊 Overview</li>
            <li onclick="showSection('live')"       id="nav-live">🔴 Live Monitor</li>
            <li onclick="showSection('devicemap')"  id="nav-devicemap">🗺️ Device Map</li>
            <li onclick="showSection('vehicles')"   id="nav-vehicles">🚗 Vehicles</li>
            <li onclick="showSection('users')"      id="nav-users">👥 User Accounts</li>
            <li onclick="showSection('reports')"    id="nav-reports">📄 Reports</li>
            <li onclick="showSection('alerts')"     id="nav-alerts">🚨 Alerts</li>
            <li onclick="showSection('settings')"   id="nav-settings">⚙️ Settings</li>
        </ul>
        <div class="sidebar-user">
            <div class="sidebar-avatar">👤</div>
            <div>
                <div class="sidebar-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                <div class="sidebar-role">Manager</div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">
            <div class="topbar-title" id="page-title">Overview</div>
            <div class="topbar-actions">
                <span class="topbar-time" id="clock"></span>
                <button class="btn-logout" onclick="doLogout()">Logout</button>
            </div>
        </header>

        <!-- ===== OVERVIEW ===== -->
        <div id="overview" class="section">
            <div class="dashboard-summary">
                <div class="metric-card blue">
                    <div class="metric-icon">💨</div>
                    <div class="metric-info">
                        <div class="metric-label">Avg Smog Level</div>
                        <div class="metric-value" id="avg-smog">— μg/m³</div>
                    </div>
                </div>
                <div class="metric-card green">
                    <div class="metric-icon">🚗</div>
                    <div class="metric-info">
                        <div class="metric-label">Vehicles Tracked</div>
                        <div class="metric-value" id="vehicle-count">0</div>
                    </div>
                </div>
                <div class="metric-card yellow">
                    <div class="metric-icon">🚨</div>
                    <div class="metric-info">
                        <div class="metric-label">Active Alerts</div>
                        <div class="metric-value" id="alert-count">0</div>
                    </div>
                </div>
                <div class="metric-card cyan">
                    <div class="metric-icon">👥</div>
                    <div class="metric-info">
                        <div class="metric-label">Total Users</div>
                        <div class="metric-value" id="user-count">0</div>
                    </div>
                </div>
            </div>
            <div class="dashboard-content">
                <div class="chart-panel">
                    <h3>Smog Levels Over Time</h3>
                    <canvas id="smogChart"></canvas>
                </div>
                <div class="history-panel">
                    <h3>Recent Activity</h3>
                    <ul id="history-list"></ul>
                </div>
            </div>
        </div>

        <!-- ===== LIVE MONITOR ===== -->
        <div id="live" class="section" style="display:none;">
            <h2>Live Smog Monitoring</h2>
            <div class="live-grid">
                <div class="live-card">
                    <div class="live-value" id="smog-level">—</div>
                    <div class="live-label">μg/m³ Current</div>
                </div>
                <div class="live-card">
                    <div class="live-value" id="live-avg">—</div>
                    <div class="live-label">μg/m³ Average</div>
                </div>
                <div class="live-card">
                    <div class="live-value" id="live-max">—</div>
                    <div class="live-label">μg/m³ Peak</div>
                </div>
            </div>
            <div class="live-bar-wrap">
                <div id="smog-intensity"><div id="smog-bar"></div></div>
            </div>
            <p id="smog-status" class="smog-status-text"></p>
            <div class="chart-panel" style="margin-top:1.5rem;">
                <h3>Live Trend (Last 20 Readings)</h3>
                <canvas id="liveChart"></canvas>
            </div>
        </div>

        <!-- ===== DEVICE MAP ===== -->
        <div id="devicemap" class="section" style="display:none;">
            <div class="section-header">
                <h2>🗺️ Device Map — Northern Bukidnon State College</h2>
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;">
                    <!-- Tile layer switcher -->
                    <div class="tile-switcher">
                        <button id="tile-btn-auto"      class="tile-btn tile-btn-active" onclick="switchTileLayer('auto')">🌐 Auto</button>
                        <button id="tile-btn-street"    class="tile-btn"                 onclick="switchTileLayer('street')">🗺️ Street</button>
                        <button id="tile-btn-satellite" class="tile-btn"                 onclick="switchTileLayer('satellite')">🛰️ Satellite</button>
                    </div>
                    <button class="btn-primary" onclick="addDevicePin()">+ Add Device</button>
                    <button class="btn-ghost"   onclick="resetMapView()">⌖ Reset View</button>
                </div>
            </div>
            <div class="info-box" style="margin-bottom:1rem;">
                <p>Showing smog detection devices at <strong>Northern Bukidnon State College, Manolo Fortich, Bukidnon</strong> — 1 sensor at the <strong>Main Gate</strong> and 4 sensors across the <strong>Parking Area</strong>. Switch map views using the buttons above. Click any pin to see live readings.</p>
            </div>

            <!-- Map container -->
            <div class="map-wrap">
                <div id="nbsc-map"></div>
                <!-- Legend -->
                <div class="map-legend">
                    <div class="legend-title">Device Status</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#2ecc71;"></span> Online — Good</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#f1c40f;"></span> Online — Moderate</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#e67e22;"></span> Online — Unhealthy</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#e74c3c;"></span> Online — Hazardous</div>
                    <div class="legend-item"><span class="legend-dot" style="background:#555;"></span> Offline</div>
                </div>
            </div>

            <!-- Device list below the map -->
            <h3 style="margin-top:1.5rem;color:#4e9af1;font-size:.95rem;text-transform:uppercase;letter-spacing:.05em;">Registered Devices</h3>
            <div id="device-list" class="device-list-grid"></div>
        </div>

        <!-- ===== VEHICLES ===== -->
        <div id="vehicles" class="section" style="display:none;">
            <div class="section-header">
                <h2>Vehicle Management</h2>
                <button class="btn-primary" onclick="openAddVehicle()">+ Add Vehicle</button>
            </div>
            <!-- Add Vehicle Form -->
            <div id="add-vehicle-form" class="card-form" style="display:none;">
                <h3>Add New Vehicle</h3>
                <div class="form-grid">
                    <input type="text" id="v-plate" placeholder="Plate Number (e.g. ABC 1234)">
                    <input type="text" id="v-owner" placeholder="Owner Name">
                    <input type="text" id="v-type"  placeholder="Vehicle Type (Sedan, SUV...)">
                </div>
                <div class="assign-user-wrap">
                    <label class="assign-label">Assign to User
                        <span style="color:#888;font-weight:400;font-size:.82rem;"> — type a username to link this vehicle directly to a user account</span>
                    </label>
                    <div style="position:relative;">
                        <div class="assign-input-row">
                            <input type="text" id="v-username" placeholder="Search username…" autocomplete="off"
                                oninput="userAutocomplete(this.value,'v-suggestions','v-user-status','v-uid')"
                                onfocus="userAutocomplete(this.value,'v-suggestions','v-user-status','v-uid')"
                                style="flex:1;">
                            <div id="v-user-status" class="user-status-badge"></div>
                        </div>
                        <div id="v-suggestions" class="user-suggestions" style="display:none;"></div>
                    </div>
                    <input type="hidden" id="v-uid" value="">
                </div>
                <div class="form-actions" style="margin-top:.9rem;">
                    <button class="btn-primary" onclick="addVehicle()">Save Vehicle</button>
                    <button class="btn-ghost"   onclick="closeAddVehicle()">Cancel</button>
                </div>
                <div id="v-msg" class="auth-msg"></div>
            </div>
            <!-- Vehicle Table -->
            <div class="table-wrap">
                <table class="data-table" id="vehicle-table">
                    <thead>
                        <tr><th>#</th><th>Plate</th><th>Owner</th><th>Type</th><th>Assigned User</th><th>Added</th><th>Action</th></tr>
                    </thead>
                    <tbody id="vehicle-tbody">
                        <tr><td colspan="7" style="text-align:center;color:#aaa;">Loading…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== USER ACCOUNTS ===== -->
        <div id="users" class="section" style="display:none;">
            <div class="section-header">
                <h2>User Accounts</h2>
                <button class="btn-primary" onclick="openAddUser()">+ Add User</button>
            </div>
            <!-- Add User Form -->
            <div id="add-user-form" class="card-form" style="display:none;">
                <h3>Create New User Account</h3>
                <div class="form-grid">
                    <input type="text"     id="u-fullname" placeholder="Full Name">
                    <input type="text"     id="u-username" placeholder="Username">
                    <input type="password" id="u-password" placeholder="Password (min 6 chars)">
                </div>
                <div class="form-actions">
                    <button class="btn-primary" onclick="addUser()">Create Account</button>
                    <button class="btn-ghost"   onclick="closeAddUser()">Cancel</button>
                </div>
                <div id="u-msg" class="auth-msg"></div>
            </div>
            <!-- Users Table -->
            <div class="table-wrap">
                <table class="data-table" id="user-table">
                    <thead>
                        <tr><th>#</th><th>Full Name</th><th>Username</th><th>Role</th><th>Joined</th></tr>
                    </thead>
                    <tbody id="user-tbody">
                        <tr><td colspan="5" style="text-align:center;color:#aaa;">Loading…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== REPORTS ===== -->
        <div id="reports" class="section" style="display:none;">
            <div class="section-header">
                <h2>Reports</h2>
                <button class="btn-primary" onclick="openAddReport()">+ Generate Report</button>
            </div>
            <!-- Add Report Form -->
            <div id="add-report-form" class="card-form" style="display:none;">
                <h3>Generate New Report</h3>
                <input type="text" id="r-title" placeholder="Report Title" style="width:100%;margin-bottom:.75rem;">
                <textarea id="r-content" placeholder="Report content / notes…" rows="4" style="width:100%;background:#2b2d36;color:#fff;border:1px solid #3a3c46;border-radius:8px;padding:.7rem;font-size:.95rem;resize:vertical;"></textarea>
                <div class="form-actions" style="margin-top:.75rem;">
                    <button class="btn-primary" onclick="addReport()">Save Report</button>
                    <button class="btn-ghost"   onclick="closeAddReport()">Cancel</button>
                </div>
                <div id="r-msg" class="auth-msg"></div>
            </div>
            <!-- Reports List -->
            <div id="reports-list" class="reports-grid"></div>

            <!-- User-submitted complaints visible to manager -->
            <div style="margin-top:2rem;">
                <h3 style="color:#e67e22;font-size:.95rem;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.8rem;">📥 User-Submitted Reports</h3>
                <div id="user-complaints-list"><p style="color:#aaa;">Loading user reports…</p></div>
            </div>
        </div>
        <!-- ===== ALERTS ===== -->
        <div id="alerts" class="section" style="display:none;">
            <h2>Smog Alerts</h2>
            <div id="alerts-content"><p style="color:#aaa;">Loading alerts…</p></div>
        </div>

        <!-- ===== SETTINGS ===== -->
        <div id="settings" class="section" style="display:none;">
            <h2>Account Settings</h2>
            <div class="settings-card">
                <div class="settings-avatar">📋</div>
                <div class="settings-info">
                    <div class="settings-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                    <div class="settings-role">Manager Account</div>
                    <div class="settings-username">@<?= htmlspecialchars($user['username']) ?></div>
                </div>
            </div>
            <div class="settings-section">
                <h3>Change Password</h3>
                <input type="password" id="old-pass" placeholder="Current Password" style="width:100%;max-width:340px;display:block;margin:.4rem 0;">
                <input type="password" id="new-pass" placeholder="New Password"     style="width:100%;max-width:340px;display:block;margin:.4rem 0;">
                <button class="btn-primary" style="margin-top:.5rem;" onclick="changePassword()">Update Password</button>
                <div id="pw-msg" class="auth-msg"></div>
            </div>
            <button class="btn-danger" style="margin-top:2rem;" onclick="doLogout()">Logout</button>
        </div>

    </main>
</div>

<!-- ===== ASSIGN USER MODAL ===== -->
<div id="assign-modal" class="modal-overlay" style="display:none;" onclick="if(event.target===this)closeAssignModal()">
    <div class="modal-card">
        <div class="modal-header">
            <h3>🚗 Assign Vehicle</h3>
            <button class="modal-close" onclick="closeAssignModal()">✕</button>
        </div>
        <p class="modal-subtitle">Plate: <strong id="assign-plate"></strong></p>
        <div id="assign-current-user" style="margin-bottom:.6rem;display:none;">
            <span style="font-size:.82rem;color:#aaa;">Currently assigned to: </span>
            <span id="assign-current-chip" class="assigned-chip"></span>
        </div>
        <div style="margin-top:.8rem;">
            <label class="assign-label">Search Username
                <span style="color:#888;font-weight:400;font-size:.82rem;"> — leave blank to unassign</span>
            </label>
            <div style="position:relative;margin-top:.5rem;">
                <div class="assign-input-row">
                    <input type="text" id="assign-username" placeholder="Search username…" autocomplete="off"
                        oninput="userAutocomplete(this.value,'assign-suggestions','assign-user-status','assign-uid')"
                        onfocus="userAutocomplete(this.value,'assign-suggestions','assign-user-status','assign-uid')"
                        style="flex:1;">
                    <div id="assign-user-status" class="user-status-badge"></div>
                </div>
                <div id="assign-suggestions" class="user-suggestions" style="display:none;"></div>
            </div>
            <input type="hidden" id="assign-uid" value="">
        </div>
        <div class="modal-actions">
            <button class="btn-primary" onclick="saveAssign()">Save Assignment</button>
            <button class="btn-ghost"   onclick="closeAssignModal()">Cancel</button>
        </div>
        <div id="assign-msg" class="auth-msg"></div>
    </div>
</div>

<script>
const CURRENT_USER = <?= json_encode($user['username']) ?>;
let smogLevel=0, historyData=[], liveChartInst=null;

document.addEventListener('DOMContentLoaded',()=>{
    updateClock();
    setInterval(updateClock,1000);
    showSection('overview');
    startMonitoring();
});

function updateClock(){
    document.getElementById('clock').textContent = new Date().toLocaleTimeString();
}

/* ---- NAV ---- */
function showSection(id){
    const all=['overview','live','devicemap','vehicles','users','reports','alerts','settings'];
    all.forEach(s=>{
        document.getElementById(s).style.display='none';
        const n=document.getElementById('nav-'+s); if(n) n.classList.remove('active');
    });
    document.getElementById(id).style.display='block';
    const n=document.getElementById('nav-'+id); if(n) n.classList.add('active');
    const titles={overview:'Overview',live:'Live Monitor',devicemap:'Device Map',vehicles:'Vehicles',users:'User Accounts',reports:'Reports',alerts:'Alerts',settings:'Settings'};
    document.getElementById('page-title').textContent=titles[id]||id;

    if(id==='alerts')    loadAlerts();
    if(id==='vehicles')  loadVehicles();
    if(id==='users')     loadUsers();
    if(id==='reports')   loadReports();
    if(id==='overview'){ loadStats(); loadHistory(); }
    if(id==='devicemap') initMap();
}

/* ---- LOGOUT ---- */
async function doLogout(){
    const fd=new FormData(); fd.append('action','logout');
    await fetch('../api/auth.php',{method:'POST',body:fd});
    window.location.href='../manager/login.php';
}

/* ---- SMOG MONITORING ---- */
function startMonitoring(){ updateSmog(); setInterval(updateSmog,5000); }

async function updateSmog(){
    smogLevel=Math.floor(Math.random()*200);
    const fd=new FormData(); fd.append('action','save'); fd.append('value',smogLevel);
    await fetch('../api/smog.php',{method:'POST',body:fd});
    updateLiveUI(smogLevel);
    await loadHistory();
    await loadStats();
}

function updateLiveUI(v){
    const el=document.getElementById('smog-level');
    if(el) el.textContent=v;
    const bar=document.getElementById('smog-bar');
    if(!bar) return;
    const pct=Math.min((v/200)*100,100);
    bar.style.width=pct+'%';
    const s=document.getElementById('smog-status');
    if(v<50){ bar.style.background='#2ecc71'; if(s){s.textContent='✅ Air Quality: Good';s.style.color='#2ecc71';}}
    else if(v<100){ bar.style.background='#f1c40f'; if(s){s.textContent='⚠️ Air Quality: Moderate';s.style.color='#f1c40f';}}
    else if(v<150){ bar.style.background='#e67e22'; if(s){s.textContent='🟠 Air Quality: Unhealthy';s.style.color='#e67e22';}}
    else { bar.style.background='#e74c3c'; if(s){s.textContent='🚨 Air Quality: Hazardous!';s.style.color='#e74c3c';}}
}

async function loadHistory(){
    const res=await fetch('../api/smog.php?action=history');
    const data=await res.json();
    if(!data.success) return;
    historyData=data.data;
    const list=document.getElementById('history-list');
    if(list){ list.innerHTML=''; historyData.forEach(h=>{ const li=document.createElement('li'); li.textContent=`${h.time} → ${h.value} μg/m³`; list.appendChild(li); }); }
    updateOverviewChart();
    updateLiveChartData();
}

async function loadStats(){
    const res=await fetch('../api/smog.php?action=stats');
    const data=await res.json();
    if(!data.success) return;
    const av=document.getElementById('avg-smog'); if(av) av.textContent=(data.avg_smog??0)+' μg/m³';
    const ac=document.getElementById('alert-count'); if(ac) ac.textContent=data.alert_count??0;
    const la=document.getElementById('live-avg'); if(la) la.textContent=(data.avg_smog??0);
    const lm=document.getElementById('live-max'); if(lm) lm.textContent=(data.max_smog??0);
}

async function loadAlerts(){
    const res=await fetch('../api/smog.php?action=alerts');
    const data=await res.json();
    const div=document.getElementById('alerts-content');
    div.innerHTML='';
    if(!data.success||data.data.length===0){ div.innerHTML='<p style="color:#aaa;">No high-smog alerts recorded.</p>'; return; }
    data.data.forEach(a=>{ const p=document.createElement('p'); p.textContent=`🚨 ${a.time} → ${a.value} μg/m³ — ${a.message}`; div.appendChild(p); });
}

/* ---- VEHICLES ---- */
async function loadVehicles(){
    const res=await fetch('../api/manager.php?action=vehicles');
    const data=await res.json();
    const vc=document.getElementById('vehicle-count'); if(vc) vc.textContent=data.data?.length??0;
    const tbody=document.getElementById('vehicle-tbody');
    if(!tbody) return;
    if(!data.success||!data.data.length){ tbody.innerHTML='<tr><td colspan="7" style="text-align:center;color:#aaa;">No vehicles yet. Click "+ Add Vehicle" to get started.</td></tr>'; return; }
    tbody.innerHTML=data.data.map((v,i)=>`
        <tr>
            <td>${i+1}</td>
            <td><strong>${v.plate_number}</strong></td>
            <td>${v.owner_name}</td>
            <td><span class="badge">${v.vehicle_type||'—'}</span></td>
            <td>${v.assigned_username
                ? `<span class="assigned-chip">👤 ${v.assigned_username}</span>`
                : `<button class="btn-sm btn-ghost" style="font-size:.76rem;padding:3px 9px;" onclick="openAssignModal(${v.id},'${v.plate_number}','')">+ Assign User</button>`
            }</td>
            <td>${v.created_at}</td>
            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                <button class="btn-sm btn-ghost" onclick="openAssignModal(${v.id},'${v.plate_number}','${v.assigned_username||''}')">✏️ Assign</button>
                <button class="btn-sm btn-danger" onclick="deleteVehicle(${v.id})">Delete</button>
            </td>
        </tr>`).join('');
}

function openAddVehicle(){
    document.getElementById('add-vehicle-form').style.display='block';
    clearAutocomplete('v-username','v-suggestions','v-user-status','v-uid');
    document.getElementById('v-plate').value='';
    document.getElementById('v-owner').value='';
    document.getElementById('v-type').value='';
    document.getElementById('v-msg').textContent='';
}
function closeAddVehicle(){
    document.getElementById('add-vehicle-form').style.display='none';
    document.getElementById('v-msg').textContent='';
}

/* ---- AUTOCOMPLETE USER SEARCH ---- */
let acTimers={};

function clearAutocomplete(inputId, sugId, statusId, hiddenId){
    document.getElementById(inputId).value='';
    document.getElementById(sugId).style.display='none';
    document.getElementById(sugId).innerHTML='';
    document.getElementById(statusId).textContent='';
    document.getElementById(statusId).className='user-status-badge';
    document.getElementById(hiddenId).value='';
}

async function userAutocomplete(val, sugId, statusId, hiddenId){
    const sugBox=document.getElementById(sugId);
    const statusEl=document.getElementById(statusId);
    const hiddenEl=document.getElementById(hiddenId);
    clearTimeout(acTimers[sugId]);

    // If cleared, reset
    if(!val.trim()){
        sugBox.style.display='none';
        statusEl.textContent=''; statusEl.className='user-status-badge';
        hiddenEl.value='';
        return;
    }

    statusEl.textContent='searching…'; statusEl.className='user-status-badge checking';

    acTimers[sugId]=setTimeout(async()=>{
        const res=await fetch('../api/manager.php?action=search_users&q='+encodeURIComponent(val));
        const data=await res.json();
        if(!data.success||!data.data.length){
            sugBox.style.display='none';
            statusEl.textContent='❌ No users found'; statusEl.className='user-status-badge notfound';
            hiddenEl.value='';
            return;
        }
        // Render dropdown
        sugBox.innerHTML=data.data.map(u=>`
            <div class="suggestion-item"
                 onmousedown="selectUser('${u.username}','${u.full_name||''}',${u.id},'${sugId}','${statusId}','${hiddenId}')">
                <span class="sug-username">@${u.username}</span>
                ${u.full_name ? `<span class="sug-name">${u.full_name}</span>` : ''}
            </div>`).join('');
        sugBox.style.display='block';

        // Exact match → auto-confirm status
        const exact=data.data.find(u=>u.username===val.trim());
        if(exact){
            statusEl.innerHTML=`✅ ${exact.full_name||('@'+exact.username)}`;
            statusEl.className='user-status-badge found';
            hiddenEl.value=exact.username;
        } else {
            statusEl.textContent=''; statusEl.className='user-status-badge';
            hiddenEl.value='';
        }
    },300);
}

function selectUser(username, fullname, uid, sugId, statusId, hiddenId){
    // Find the input associated with this suggestion box
    const sugBox=document.getElementById(sugId);
    // Walk up to find the input sibling
    const wrap=sugBox.closest('[style*="position:relative"]')||sugBox.parentElement;
    const inp=wrap.querySelector('input[type="text"]');
    if(inp) inp.value=username;
    sugBox.style.display='none';
    const statusEl=document.getElementById(statusId);
    statusEl.innerHTML=`✅ ${fullname||('@'+username)}`;
    statusEl.className='user-status-badge found';
    document.getElementById(hiddenId).value=username;
}

// Hide suggestions on outside click
document.addEventListener('click', e=>{
    ['v-suggestions','assign-suggestions'].forEach(id=>{
        const el=document.getElementById(id);
        if(el&&!el.contains(e.target)){ el.style.display='none'; }
    });
});

async function addVehicle(){
    const plate   =document.getElementById('v-plate').value.trim();
    const owner   =document.getElementById('v-owner').value.trim();
    const type    =document.getElementById('v-type').value.trim();
    const username=document.getElementById('v-uid').value.trim();   // from hidden (validated)
    const rawInput=document.getElementById('v-username').value.trim();
    const status  =document.getElementById('v-user-status');
    const msg     =document.getElementById('v-msg');

    if(!plate||!owner){ msg.textContent='Plate and owner are required.'; msg.className='auth-msg error'; return; }
    // If they typed something but didn't pick from dropdown
    if(rawInput && !username){
        msg.textContent='Please select a valid user from the dropdown.'; msg.className='auth-msg error'; return;
    }

    const fd=new FormData();
    fd.append('action','add_vehicle'); fd.append('plate',plate);
    fd.append('owner',owner); fd.append('type',type);
    if(username) fd.append('username',username);
    const res=await fetch('../api/manager.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
    if(data.success){ setTimeout(()=>{ closeAddVehicle(); loadVehicles(); },1000); }
}

async function deleteVehicle(id){
    if(!confirm('Delete this vehicle?')) return;
    const fd=new FormData(); fd.append('action','delete_vehicle'); fd.append('id',id);
    await fetch('../api/manager.php',{method:'POST',body:fd});
    loadVehicles();
}

/* ---- ASSIGN MODAL ---- */
let assignVehicleId=null;
function openAssignModal(vid, plate, currentUser){
    assignVehicleId=vid;
    document.getElementById('assign-plate').textContent=plate;
    // Show current user chip if assigned
    const curDiv=document.getElementById('assign-current-user');
    const curChip=document.getElementById('assign-current-chip');
    if(currentUser){ curDiv.style.display='block'; curChip.textContent='👤 '+currentUser; }
    else { curDiv.style.display='none'; }
    // Reset autocomplete
    clearAutocomplete('assign-username','assign-suggestions','assign-user-status','assign-uid');
    document.getElementById('assign-msg').textContent='';
    document.getElementById('assign-modal').style.display='flex';
}
function closeAssignModal(){ document.getElementById('assign-modal').style.display='none'; }

async function saveAssign(){
    const username=document.getElementById('assign-uid').value.trim();
    const rawInput=document.getElementById('assign-username').value.trim();
    const msg     =document.getElementById('assign-msg');
    if(rawInput && !username){
        msg.textContent='Please select a valid user from the dropdown.'; msg.className='auth-msg error'; return;
    }
    const fd=new FormData();
    fd.append('action','assign_vehicle');
    fd.append('id', assignVehicleId);
    fd.append('username', username);
    const res=await fetch('../api/manager.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
    if(data.success){ setTimeout(()=>{ closeAssignModal(); loadVehicles(); },900); }
}

/* ---- USERS ---- */
async function loadUsers(){
    const res=await fetch('../api/manager.php?action=users');
    const data=await res.json();
    const uc=document.getElementById('user-count'); if(uc) uc.textContent=data.data?.length??0;
    const tbody=document.getElementById('user-tbody');
    if(!tbody) return;
    if(!data.success||!data.data.length){ tbody.innerHTML='<tr><td colspan="5" style="text-align:center;color:#aaa;">No users found.</td></tr>'; return; }
    tbody.innerHTML=data.data.map((u,i)=>`
        <tr>
            <td>${i+1}</td>
            <td>${u.full_name||'—'}</td>
            <td>@${u.username}</td>
            <td><span class="badge role-${u.role}">${u.role}</span></td>
            <td>${u.created_at}</td>
        </tr>`).join('');
}

function openAddUser(){ document.getElementById('add-user-form').style.display='block'; }
function closeAddUser(){ document.getElementById('add-user-form').style.display='none'; }

async function addUser(){
    const fullname=document.getElementById('u-fullname').value.trim();
    const username=document.getElementById('u-username').value.trim();
    const password=document.getElementById('u-password').value;
    const msg=document.getElementById('u-msg');
    if(!username||!password){ msg.textContent='Username and password are required.'; msg.className='auth-msg error'; return; }
    const fd=new FormData(); fd.append('action','register'); fd.append('username',username); fd.append('password',password); fd.append('full_name',fullname);
    const res=await fetch('../api/auth.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
    if(data.success){ setTimeout(()=>{ closeAddUser(); loadUsers(); },1000); }
}

/* ---- REPORTS ---- */
async function loadReports(){
    const res=await fetch('../api/manager.php?action=reports');
    const data=await res.json();
    const div=document.getElementById('reports-list');
    if(!data.success||!data.data.length){ div.innerHTML='<p style="color:#aaa;">No manager reports yet. Generate one above.</p>'; }
    else { div.innerHTML=data.data.map(r=>`
        <div class="report-card">
            <div class="report-title">${r.title}</div>
            <div class="report-content">${r.content||'No content.'}</div>
            <div class="report-meta">📅 ${r.created_at}</div>
        </div>`).join(''); }
    // Load user-submitted complaints
    loadUserComplaints();
}

async function loadUserComplaints(){
    const div=document.getElementById('user-complaints-list');
    if(!div) return;
    try {
        const res=await fetch('../api/manager.php?action=complaints');
        const data=await res.json();
        if(!data.success||!data.data.length){ div.innerHTML='<p style="color:#aaa;">No user reports submitted yet.</p>'; return; }
        div.innerHTML=data.data.map(c=>`
            <div class="complaint-card manager-complaint">
                <div class="complaint-header">
                    <span class="complaint-type">${c.type}</span>
                    <span style="font-size:.78rem;color:#aaa;">by @${c.username}</span>
                    <span class="complaint-status ${getStatusClass(c.status)}">${c.status}</span>
                </div>
                ${c.plate_number ? `<div class="complaint-row"><span class="complaint-label">Plate</span><span>${c.plate_number}</span></div>` : ''}
                ${c.location     ? `<div class="complaint-row"><span class="complaint-label">Location</span><span>${c.location}</span></div>` : ''}
                <div class="complaint-details">${c.details}</div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.6rem;flex-wrap:wrap;gap:.4rem;">
                    <div class="complaint-date">📅 ${c.created_at}</div>
                    <select onchange="updateComplaintStatus(${c.id},this.value)"
                        style="background:#2b2d36;color:#fff;border:1px solid #3a3c46;border-radius:6px;padding:3px 8px;font-size:.78rem;cursor:pointer;">
                        <option value="Pending Review"  ${c.status==='Pending Review' ?'selected':''}>Pending Review</option>
                        <option value="In Progress"     ${c.status==='In Progress'    ?'selected':''}>In Progress</option>
                        <option value="Resolved"        ${c.status==='Resolved'       ?'selected':''}>Resolved</option>
                    </select>
                </div>
            </div>`).join('');
    } catch(e){ div.innerHTML='<p style="color:#aaa;">Could not load user reports.</p>'; }
}

function getStatusClass(s){
    if(s==='Resolved')    return 'resolved';
    if(s==='In Progress') return 'inprogress';
    return 'pending';
}

async function updateComplaintStatus(id, status){
    const fd=new FormData(); fd.append('action','update_complaint'); fd.append('id',id); fd.append('status',status);
    await fetch('../api/manager.php',{method:'POST',body:fd});
    loadUserComplaints();
}

function openAddReport(){ document.getElementById('add-report-form').style.display='block'; }
function closeAddReport(){ document.getElementById('add-report-form').style.display='none'; }

async function addReport(){
    const title  =document.getElementById('r-title').value.trim();
    const content=document.getElementById('r-content').value.trim();
    const msg    =document.getElementById('r-msg');
    if(!title){ msg.textContent='Title is required.'; msg.className='auth-msg error'; return; }
    const fd=new FormData(); fd.append('action','add_report'); fd.append('title',title); fd.append('content',content);
    const res=await fetch('../api/manager.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
    if(data.success){ setTimeout(()=>{ closeAddReport(); loadReports(); },1000); }
}

/* ---- CHANGE PASSWORD ---- */
async function changePassword(){
    const op=document.getElementById('old-pass').value;
    const np=document.getElementById('new-pass').value;
    const msg=document.getElementById('pw-msg');
    if(!op||!np){ msg.textContent='Fill both fields.'; msg.className='auth-msg error'; return; }
    if(np.length<6){ msg.textContent='New password must be at least 6 chars.'; msg.className='auth-msg error'; return; }
    const fd=new FormData(); fd.append('action','change_password'); fd.append('old',op); fd.append('new',np);
    const res=await fetch('../api/manager.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
}

/* ---- CHARTS ---- */
const ctxOverview = document.getElementById('smogChart').getContext('2d');
const overviewChart = new Chart(ctxOverview,{
    type:'line', data:{labels:[],datasets:[{label:'Smog Level (μg/m³)',data:[],borderColor:'#4e9af1',backgroundColor:'rgba(78,154,241,0.1)',fill:true,tension:0.4,pointRadius:3}]},
    options:{responsive:true,animation:false,plugins:{legend:{labels:{color:'#fff'}}},scales:{x:{ticks:{color:'#aaa'},grid:{color:'#2b2d36'}},y:{beginAtZero:true,ticks:{color:'#aaa'},grid:{color:'#2b2d36'}}}}
});

function updateOverviewChart(){
    const rev=[...historyData].reverse();
    overviewChart.data.labels=rev.map(h=>h.time);
    overviewChart.data.datasets[0].data=rev.map(h=>parseFloat(h.value));
    overviewChart.update();
}

const ctxLive = document.getElementById('liveChart').getContext('2d');
liveChartInst = new Chart(ctxLive,{
    type:'bar', data:{labels:[],datasets:[{label:'Smog (μg/m³)',data:[],backgroundColor:'rgba(78,154,241,0.6)',borderColor:'#4e9af1',borderWidth:1}]},
    options:{responsive:true,animation:false,plugins:{legend:{labels:{color:'#fff'}}},scales:{x:{ticks:{color:'#aaa'},grid:{color:'#2b2d36'}},y:{beginAtZero:true,ticks:{color:'#aaa'},grid:{color:'#2b2d36'}}}}
});

function updateLiveChartData(){
    const last20=[...historyData].reverse().slice(0,20);
    liveChartInst.data.labels=last20.map(h=>h.time);
    liveChartInst.data.datasets[0].data=last20.map(h=>parseFloat(h.value));
    liveChartInst.update();
}

/* ══════════════════════════════════════
   DEVICE MAP — NBSC Manolo Fortich
══════════════════════════════════════ */
// Northern Bukidnon State College coordinates
// ── Exact GPS coordinates of NBSC Manolo Fortich, Bukidnon ──
const NBSC_LAT = 8.360000;
const NBSC_LNG = 124.868103;

let nbscMap       = null;
let currentLayer  = 'auto';   // 'street' | 'satellite' | 'auto'
let tileLayerInst = null;

// Tile layer definitions
const TILE_LAYERS = {
    street: {
        url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        attr: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 21,
        label: '🗺️ Street'
    },
    satellite: {
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        attr: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, GeoEye, Earthstar Geographics',
        maxZoom: 21,
        label: '🛰️ Satellite'
    },
    auto: {
        url: 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
        attr: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, Tiles by HOT',
        maxZoom: 21,
        label: '🌐 Auto'
    }
};

// Main Gate device
// Parking Area: 4 sensors spread across the parking lot
let mapDevices = [
    { id:1,  name:'Main Gate – Sensor 01',        lat:8.36055, lng:124.86760, value:42,  online:true  },
    { id:2,  name:'Parking Area – Sensor 01',     lat:8.35975, lng:124.86830, value:67,  online:true  },
    { id:3,  name:'Parking Area – Sensor 02',     lat:8.35963, lng:124.86850, value:110, online:true  },
    { id:4,  name:'Parking Area – Sensor 03',     lat:8.35950, lng:124.86820, value:155, online:true  },
    { id:5,  name:'Parking Area – Sensor 04',     lat:8.35940, lng:124.86845, value:88,  online:true  },
];
let mapMarkers  = [];
let nextDeviceId = 6;

function getDeviceColor(value, online){
    if(!online) return '#555555';
    if(value < 50)  return '#2ecc71';
    if(value < 100) return '#f1c40f';
    if(value < 150) return '#e67e22';
    return '#e74c3c';
}

function getDeviceStatus(value, online){
    if(!online) return '⚫ Offline';
    if(value < 50)  return '✅ Good';
    if(value < 100) return '⚠️ Moderate';
    if(value < 150) return '🟠 Unhealthy';
    return '🚨 Hazardous';
}

function makeIcon(value, online){
    const color = getDeviceColor(value, online);
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="36" height="44" viewBox="0 0 36 44">
        <path d="M18 0 C8 0 0 8 0 18 C0 30 18 44 18 44 C18 44 36 30 36 18 C36 8 28 0 18 0Z" fill="${color}" stroke="#fff" stroke-width="2.5"/>
        <circle cx="18" cy="18" r="8" fill="rgba(0,0,0,0.3)"/>
        <text x="18" y="23" text-anchor="middle" font-size="11" font-weight="bold" fill="#fff" font-family="Arial">📡</text>
    </svg>`;
    return L.divIcon({
        html: `<div style="filter:drop-shadow(0 3px 6px rgba(0,0,0,.5))">${svg}</div>`,
        iconSize:[36,44], iconAnchor:[18,44], popupAnchor:[0,-44], className:''
    });
}

function buildPopup(dev){
    const color  = getDeviceColor(dev.value, dev.online);
    const status = getDeviceStatus(dev.value, dev.online);
    const pct    = dev.online ? Math.min((dev.value/200)*100,100) : 0;
    return `
    <div style="min-width:220px;font-family:Arial,sans-serif;">
        <div style="font-weight:700;font-size:1rem;margin-bottom:.4rem;color:#1E3A5F;">${dev.name}</div>
        <div style="font-size:.82rem;color:#555;margin-bottom:.6rem;">ID: DEV-${String(dev.id).padStart(3,'0')}</div>
        <div style="background:#f0f4fb;border-radius:8px;padding:.5rem .7rem;margin-bottom:.5rem;">
            <span style="font-size:1.3rem;font-weight:800;color:${color};">${dev.online?dev.value+' μg/m³':'—'}</span>
        </div>
        <div style="background:#eee;border-radius:6px;height:10px;overflow:hidden;margin-bottom:.4rem;">
            <div style="height:100%;width:${pct}%;background:${color};border-radius:6px;transition:width .4s;"></div>
        </div>
        <div style="font-weight:600;color:${color};font-size:.88rem;margin-bottom:.5rem;">${status}</div>
        <div style="font-size:.78rem;color:#888;">Last updated: ${new Date().toLocaleTimeString()}</div>
    </div>`;
}

function initMap(){
    if(nbscMap){ nbscMap.invalidateSize(); renderDeviceList(); return; }

    nbscMap = L.map('nbsc-map', { zoomControl:true, attributionControl:true })
                .setView([NBSC_LAT, NBSC_LNG], 18);

    // Default tile layer (auto)
    const def = TILE_LAYERS[currentLayer];
    tileLayerInst = L.tileLayer(def.url, { attribution: def.attr, maxZoom: def.maxZoom }).addTo(nbscMap);

    // NBSC campus boundary circle
    L.circle([NBSC_LAT, NBSC_LNG], {
        radius: 180,
        color: '#4E9AF1', fillColor: '#4E9AF1',
        fillOpacity: 0.05, weight: 2, dashArray: '6,4'
    }).addTo(nbscMap);

    // Campus label pin
    L.marker([NBSC_LAT + 0.0012, NBSC_LNG], {
        icon: L.divIcon({
            html:`<div style="background:rgba(30,58,95,.92);color:#fff;padding:5px 12px;border-radius:8px;font-size:.74rem;font-weight:700;white-space:nowrap;font-family:Arial;box-shadow:0 3px 10px rgba(0,0,0,.4);">📍 Northern Bukidnon State College</div>`,
            iconAnchor:[120,10], className:''
        })
    }).addTo(nbscMap);

    // Place all device markers
    mapMarkers = [];
    mapDevices.forEach(dev => placeMarker(dev));

    // Live simulation every 6 seconds
    setInterval(()=>{
        mapDevices.forEach(dev=>{
            if(!dev.online) return;
            dev.value = Math.max(0, Math.min(200, dev.value + Math.floor(Math.random()*21)-10));
        });
        refreshMarkers();
        renderDeviceList();
    }, 6000);

    renderDeviceList();
    setTimeout(()=>nbscMap.invalidateSize(), 300);
}

function switchTileLayer(mode){
    if(!nbscMap) return;
    currentLayer = mode;
    if(tileLayerInst) nbscMap.removeLayer(tileLayerInst);
    const def = TILE_LAYERS[mode];
    tileLayerInst = L.tileLayer(def.url, { attribution: def.attr, maxZoom: def.maxZoom }).addTo(nbscMap);
    // Update button states
    ['street','satellite','auto'].forEach(m=>{
        const btn = document.getElementById('tile-btn-'+m);
        if(btn) btn.classList.toggle('tile-btn-active', m===mode);
    });
}

function placeMarker(dev){
    const marker = L.marker([dev.lat, dev.lng], {
        icon: makeIcon(dev.value, dev.online),
        draggable: true   // ← pins can now be dragged directly on the map
    })
    .addTo(nbscMap)
    .bindPopup(buildPopup(dev), { maxWidth:260 });

    // When drag ends, save the new position
    marker.on('dragend', function(e){
        const pos = e.target.getLatLng();
        dev.lat = parseFloat(pos.lat.toFixed(6));
        dev.lng = parseFloat(pos.lng.toFixed(6));
        // Refresh popup with updated coords
        marker.setPopupContent(buildPopup(dev));
        renderDeviceList();
        // Brief confirmation toast
        showMapToast(`📍 ${dev.name} moved!`);
    });

    marker._devId = dev.id;
    mapMarkers.push(marker);
}

function refreshMarkers(){
    // Remove old markers
    mapMarkers.forEach(m => nbscMap.removeLayer(m));
    mapMarkers = [];
    mapDevices.forEach(dev => placeMarker(dev));
}

function resetMapView(){ if(nbscMap) nbscMap.setView([NBSC_LAT, NBSC_LNG], 18); }

function addDevicePin(){
    const name = prompt('Enter device name (e.g. Device 07 – Canteen):');
    if(!name) return;
    nbscMap.once('click', function(e){
        const dev = {
            id: nextDeviceId++,
            name: name,
            lat: e.latlng.lat,
            lng: e.latlng.lng,
            value: Math.floor(Math.random()*150),
            online: true
        };
        mapDevices.push(dev);
        placeMarker(dev);
        renderDeviceList();
        alert(`✅ ${dev.name} placed on the map!`);
    });
    alert('📍 Click anywhere on the map to place the new device.');
}

function renderDeviceList(){
    const div = document.getElementById('device-list');
    if(!div) return;
    div.innerHTML = mapDevices.map(dev=>{
        const color  = getDeviceColor(dev.value, dev.online);
        const status = getDeviceStatus(dev.value, dev.online);
        return `
        <div class="device-card">
            <div class="dc-dot" style="background:${color};box-shadow:0 0 8px ${color};"></div>
            <div class="dc-info" onclick="focusDevice(${dev.id})" style="cursor:pointer;">
                <div class="dc-name">${dev.name}</div>
                <div class="dc-status" style="color:${color};">${status}</div>
            </div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;">
                <div class="dc-value" style="color:${color};">${dev.online ? dev.value+' μg/m³' : '—'}</div>
                <button class="dc-move-btn" onclick="startMoveDevice(${dev.id})" title="Click to relocate this sensor on the map">✥ Move</button>
            </div>
        </div>`;
    }).join('');
}

// Move mode: click map to reposition a specific sensor
let movingDeviceId = null;
function startMoveDevice(id){
    const dev = mapDevices.find(d=>d.id===id);
    if(!dev||!nbscMap) return;
    movingDeviceId = id;
    // Focus the device first
    nbscMap.setView([dev.lat, dev.lng], 20);
    showMapToast(`🖱️ Click anywhere on the map to move "${dev.name}"`);
    // Change cursor
    nbscMap.getContainer().style.cursor = 'crosshair';
    // One-time click listener
    nbscMap.once('click', function(e){
        const dev = mapDevices.find(d=>d.id===movingDeviceId);
        if(dev){
            dev.lat = parseFloat(e.latlng.lat.toFixed(6));
            dev.lng = parseFloat(e.latlng.lng.toFixed(6));
            refreshMarkers();
            renderDeviceList();
            showMapToast(`✅ "${dev.name}" moved to new position!`);
        }
        movingDeviceId = null;
        nbscMap.getContainer().style.cursor = '';
    });
}

// Toast notification on the map
function showMapToast(msg){
    let toast = document.getElementById('map-toast');
    if(!toast){
        toast = document.createElement('div');
        toast.id = 'map-toast';
        toast.style.cssText='position:absolute;top:14px;left:50%;transform:translateX(-50%);background:rgba(15,17,21,.92);color:#fff;padding:8px 18px;border-radius:20px;font-size:.82rem;font-weight:600;z-index:1000;pointer-events:none;border:1px solid rgba(255,255,255,.12);box-shadow:0 4px 16px rgba(0,0,0,.5);white-space:nowrap;transition:opacity .3s;';
        document.querySelector('.map-wrap').style.position='relative';
        document.querySelector('.map-wrap').appendChild(toast);
    }
    toast.textContent = msg;
    toast.style.opacity = '1';
    clearTimeout(toast._timer);
    toast._timer = setTimeout(()=>{ toast.style.opacity='0'; }, 3000);
}

function focusDevice(id){
    const dev = mapDevices.find(d=>d.id===id);
    if(!dev||!nbscMap) return;
    nbscMap.setView([dev.lat, dev.lng], 20);
    const marker = mapMarkers.find(m=>m._devId===id);
    if(marker) marker.openPopup();
}
</script>
</body>
</html>
