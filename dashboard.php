<?php
require_once 'includes/auth.php';
requireRole('admin');
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard – Smart Smog Detection</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="dashboard-page">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="sidebar-icon">🛡️</span>
            <div>
                <h2>Smart Vehicle<br>Smog Detection</h2>
                <span class="role-badge admin-badge">Admin</span>
            </div>
        </div>
        <ul>
            <li onclick="showSection('overview')"    class="active" id="nav-overview">📊 System Overview</li>
            <li onclick="showSection('allreadings')" id="nav-allreadings">📡 All Sensor Data</li>
            <li onclick="showSection('allalerts')"   id="nav-allalerts">🚨 All Alerts</li>
            <li onclick="showSection('usermgmt')"    id="nav-usermgmt">👥 User Management</li>
            <li onclick="showSection('auditlog')"    id="nav-auditlog">🗂️ Audit Log</li>
            <li onclick="showSection('syssettings')" id="nav-syssettings">⚙️ System Settings</li>
        </ul>
        <div class="sidebar-user">
            <div class="sidebar-avatar">🛡️</div>
            <div>
                <div class="sidebar-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                <div class="sidebar-role">Administrator</div>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-title" id="page-title">System Overview</div>
            <div class="topbar-actions">
                <span class="admin-status-dot">● SYSTEM ONLINE</span>
                <span class="topbar-time" id="clock"></span>
                <button class="btn-logout" onclick="doLogout()">Logout</button>
            </div>
        </header>

        <!-- ===== SYSTEM OVERVIEW ===== -->
        <div id="overview" class="section">
            <div class="dashboard-summary">
                <div class="metric-card blue">
                    <div class="metric-icon">👥</div>
                    <div class="metric-info">
                        <div class="metric-label">Total Users</div>
                        <div class="metric-value" id="total-users">0</div>
                    </div>
                </div>
                <div class="metric-card green">
                    <div class="metric-icon">🚗</div>
                    <div class="metric-info">
                        <div class="metric-label">Total Vehicles</div>
                        <div class="metric-value" id="total-vehicles">0</div>
                    </div>
                </div>
                <div class="metric-card yellow">
                    <div class="metric-icon">🚨</div>
                    <div class="metric-info">
                        <div class="metric-label">Total Alerts</div>
                        <div class="metric-value" id="total-alerts">0</div>
                    </div>
                </div>
                <div class="metric-card cyan">
                    <div class="metric-icon">📡</div>
                    <div class="metric-info">
                        <div class="metric-label">Total Readings</div>
                        <div class="metric-value" id="total-readings">0</div>
                    </div>
                </div>
            </div>

            <!-- System-wide smog chart -->
            <div class="dashboard-content">
                <div class="chart-panel">
                    <h3>System-Wide Smog Readings (All Users)</h3>
                    <canvas id="adminSmogChart"></canvas>
                </div>
                <div class="history-panel">
                    <h3>Live System Feed</h3>
                    <ul id="admin-feed-list"></ul>
                </div>
            </div>

            <!-- Role breakdown -->
            <div style="margin-top:1.5rem;display:flex;gap:1rem;flex-wrap:wrap;">
                <div class="admin-stat-card">
                    <div class="asc-label">Admins</div>
                    <div class="asc-value" id="count-admins">—</div>
                </div>
                <div class="admin-stat-card">
                    <div class="asc-label">Managers</div>
                    <div class="asc-value" id="count-managers">—</div>
                </div>
                <div class="admin-stat-card">
                    <div class="asc-label">Regular Users</div>
                    <div class="asc-value" id="count-users">—</div>
                </div>
                <div class="admin-stat-card">
                    <div class="asc-label">Vehicles Assigned</div>
                    <div class="asc-value" id="count-assigned">—</div>
                </div>
                <div class="admin-stat-card">
                    <div class="asc-label">Vehicles Unassigned</div>
                    <div class="asc-value" id="count-unassigned">—</div>
                </div>
                <div class="admin-stat-card">
                    <div class="asc-label">Reports Written</div>
                    <div class="asc-value" id="count-reports">—</div>
                </div>
            </div>
        </div>

        <!-- ===== ALL SENSOR DATA ===== -->
        <div id="allreadings" class="section" style="display:none;">
            <h2>All Sensor Readings (System-Wide)</h2>
            <div class="info-box" style="margin-bottom:1rem;">
                <p>Showing the latest readings from every user in the system. Only the administrator can see all data across all accounts.</p>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Username</th><th>Smog Value</th><th>Status</th><th>Recorded At</th></tr></thead>
                    <tbody id="all-readings-tbody"><tr><td colspan="5" style="text-align:center;color:#aaa;">Loading…</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- ===== ALL ALERTS ===== -->
        <div id="allalerts" class="section" style="display:none;">
            <h2>All System Alerts</h2>
            <div class="info-box" style="margin-bottom:1rem;">
                <p>Every alert triggered across all user accounts. Alerts are created when a reading exceeds 150 μg/m³.</p>
            </div>
            <div id="all-alerts-content"><p style="color:#aaa;">Loading…</p></div>
        </div>

        <!-- ===== USER MANAGEMENT ===== -->
        <div id="usermgmt" class="section" style="display:none;">
            <div class="section-header">
                <h2>User Management</h2>
                <button class="btn-primary" onclick="openAdminAddUser()">+ Add User</button>
            </div>
            <div id="admin-add-user-form" class="card-form" style="display:none;">
                <h3>Create New Account</h3>
                <div class="form-grid">
                    <input type="text"     id="au-fullname" placeholder="Full Name">
                    <input type="text"     id="au-username" placeholder="Username">
                    <input type="password" id="au-password" placeholder="Password (min 6)">
                    <select id="au-role" style="background:#2b2d36;color:#fff;border:1px solid #3a3c46;border-radius:8px;padding:.6rem 1rem;font-size:.9rem;">
                        <option value="user">User</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-primary" onclick="adminAddUser()">Create Account</button>
                    <button class="btn-ghost" onclick="document.getElementById('admin-add-user-form').style.display='none'">Cancel</button>
                </div>
                <div id="au-msg" class="auth-msg"></div>
            </div>
            <div class="table-wrap" style="margin-top:1rem;">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Full Name</th><th>Username</th><th>Role</th><th>Joined</th><th>Action</th></tr></thead>
                    <tbody id="admin-user-tbody"><tr><td colspan="6" style="text-align:center;color:#aaa;">Loading…</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- ===== AUDIT LOG ===== -->
        <div id="auditlog" class="section" style="display:none;">
            <h2>Audit Log</h2>
            <div class="info-box" style="margin-bottom:1rem;">
                <p>A record of all recent system activity — smog readings, alerts, and registrations across all accounts.</p>
            </div>
            <div id="audit-content"><p style="color:#aaa;">Loading…</p></div>
        </div>

        <!-- ===== SYSTEM SETTINGS ===== -->
        <div id="syssettings" class="section" style="display:none;">
            <h2>System Settings</h2>
            <div class="settings-card">
                <div class="settings-avatar">🛡️</div>
                <div class="settings-info">
                    <div class="settings-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                    <div class="settings-role">Administrator Account</div>
                    <div class="settings-username">@<?= htmlspecialchars($user['username']) ?></div>
                </div>
            </div>
            <div class="settings-section">
                <h3>Alert Threshold</h3>
                <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-top:.5rem;">
                    <label style="color:#aaa;font-size:.9rem;">Trigger alerts when smog exceeds:</label>
                    <input type="number" id="alert-threshold" value="150" min="50" max="300"
                        style="width:100px;background:#2b2d36;border:1px solid #3a3c46;color:#fff;padding:.5rem .8rem;border-radius:8px;font-size:.95rem;">
                    <span style="color:#aaa;font-size:.9rem;">μg/m³</span>
                    <button class="btn-primary" onclick="saveThreshold()">Save</button>
                </div>
                <div id="threshold-msg" class="auth-msg"></div>
            </div>
            <div class="settings-section" style="margin-top:1.5rem;">
                <h3>Change Admin Password</h3>
                <input type="password" id="admin-old-pass" placeholder="Current Password" style="width:100%;max-width:340px;display:block;margin:.4rem 0;background:#2b2d36;border:1px solid #3a3c46;color:#fff;padding:.6rem 1rem;border-radius:8px;">
                <input type="password" id="admin-new-pass" placeholder="New Password"     style="width:100%;max-width:340px;display:block;margin:.4rem 0;background:#2b2d36;border:1px solid #3a3c46;color:#fff;padding:.6rem 1rem;border-radius:8px;">
                <button class="btn-primary" style="margin-top:.5rem;" onclick="adminChangePassword()">Update Password</button>
                <div id="admin-pw-msg" class="auth-msg"></div>
            </div>
            <button class="btn-danger" style="margin-top:2rem;" onclick="doLogout()">Logout</button>
        </div>

    </main>
</div>

<script>
const CURRENT_USER = <?= json_encode($user['username']) ?>;
let adminChartInst = null;

document.addEventListener('DOMContentLoaded', () => {
    updateClock(); setInterval(updateClock, 1000);
    showSection('overview');
    loadOverview();
    setInterval(loadOverview, 8000);
});

function updateClock(){ document.getElementById('clock').textContent = new Date().toLocaleTimeString(); }

function showSection(id){
    const all=['overview','allreadings','allalerts','usermgmt','auditlog','syssettings'];
    all.forEach(s=>{
        document.getElementById(s).style.display='none';
        const n=document.getElementById('nav-'+s); if(n) n.classList.remove('active');
    });
    document.getElementById(id).style.display='block';
    const n=document.getElementById('nav-'+id); if(n) n.classList.add('active');
    const titles={overview:'System Overview',allreadings:'All Sensor Data',allalerts:'All Alerts',usermgmt:'User Management',auditlog:'Audit Log',syssettings:'System Settings'};
    document.getElementById('page-title').textContent = titles[id]||id;
    if(id==='allreadings') loadAllReadings();
    if(id==='allalerts')   loadAllAlerts();
    if(id==='usermgmt')    loadAdminUsers();
    if(id==='auditlog')    loadAuditLog();
}

async function doLogout(){
    const fd=new FormData(); fd.append('action','logout');
    await fetch('api/auth.php',{method:'POST',body:fd});
    window.location.href='index.php';
}

/* ── OVERVIEW ── */
async function loadOverview(){
    const res  = await fetch('api/admin.php?action=overview');
    const data = await res.json();
    if(!data.success) return;
    const d = data.data;
    document.getElementById('total-users').textContent    = d.total_users    ?? 0;
    document.getElementById('total-vehicles').textContent = d.total_vehicles ?? 0;
    document.getElementById('total-alerts').textContent   = d.total_alerts   ?? 0;
    document.getElementById('total-readings').textContent = d.total_readings ?? 0;
    document.getElementById('count-admins').textContent    = d.count_admins    ?? 0;
    document.getElementById('count-managers').textContent  = d.count_managers  ?? 0;
    document.getElementById('count-users').textContent     = d.count_users     ?? 0;
    document.getElementById('count-assigned').textContent  = d.assigned        ?? 0;
    document.getElementById('count-unassigned').textContent= d.unassigned      ?? 0;
    document.getElementById('count-reports').textContent   = d.total_reports   ?? 0;
    // Feed
    if(d.recent_readings){
        const list = document.getElementById('admin-feed-list');
        if(list){ list.innerHTML=''; d.recent_readings.forEach(r=>{
            const li=document.createElement('li');
            li.textContent=`@${r.username} → ${r.value} μg/m³ at ${r.recorded_at}`;
            list.appendChild(li);
        }); }
        // Chart
        if(adminChartInst){
            const rev=[...d.recent_readings].reverse();
            adminChartInst.data.labels=rev.map(r=>r.recorded_at);
            adminChartInst.data.datasets[0].data=rev.map(r=>parseFloat(r.value));
            adminChartInst.update();
        }
    }
}

/* ── ALL READINGS ── */
async function loadAllReadings(){
    const res=await fetch('api/admin.php?action=all_readings');
    const data=await res.json();
    const tbody=document.getElementById('all-readings-tbody');
    if(!data.success||!data.data.length){ tbody.innerHTML='<tr><td colspan="5" style="text-align:center;color:#aaa;">No readings yet.</td></tr>'; return; }
    tbody.innerHTML=data.data.map((r,i)=>{
        let st='✅ Good',sc='#2ecc71';
        if(r.value>=150){st='🚨 Hazardous';sc='#e74c3c';}
        else if(r.value>=100){st='🟠 Unhealthy';sc='#e67e22';}
        else if(r.value>=50){st='⚠️ Moderate';sc='#f1c40f';}
        return `<tr><td>${i+1}</td><td><span class="assigned-chip">@${r.username}</span></td><td><strong>${r.value} μg/m³</strong></td><td style="color:${sc};">${st}</td><td>${r.recorded_at}</td></tr>`;
    }).join('');
}

/* ── ALL ALERTS ── */
async function loadAllAlerts(){
    const res=await fetch('api/admin.php?action=all_alerts');
    const data=await res.json();
    const div=document.getElementById('all-alerts-content');
    if(!data.success||!data.data.length){ div.innerHTML='<p style="color:#aaa;">No alerts in the system yet.</p>'; return; }
    div.innerHTML=data.data.map(a=>`<p>🚨 <strong>@${a.username}</strong> — ${a.smog_value} μg/m³ — ${a.message} <span style="color:#555;font-size:.8rem;"> ${a.triggered_at}</span></p>`).join('');
}

/* ── USER MANAGEMENT ── */
async function loadAdminUsers(){
    const res=await fetch('api/admin.php?action=users');
    const data=await res.json();
    const tbody=document.getElementById('admin-user-tbody');
    if(!data.success||!data.data.length){ tbody.innerHTML='<tr><td colspan="6" style="text-align:center;color:#aaa;">No users.</td></tr>'; return; }
    tbody.innerHTML=data.data.map((u,i)=>`
        <tr>
            <td>${i+1}</td>
            <td>${u.full_name||'—'}</td>
            <td>@${u.username}</td>
            <td><span class="badge role-${u.role}">${u.role}</span></td>
            <td>${u.created_at}</td>
            <td><button class="btn-sm btn-danger" onclick="adminDeleteUser(${u.id},'${u.username}')">Delete</button></td>
        </tr>`).join('');
}

function openAdminAddUser(){ document.getElementById('admin-add-user-form').style.display='block'; }

async function adminAddUser(){
    const fn=document.getElementById('au-fullname').value.trim();
    const un=document.getElementById('au-username').value.trim();
    const pw=document.getElementById('au-password').value;
    const rl=document.getElementById('au-role').value;
    const msg=document.getElementById('au-msg');
    if(!un||!pw){msg.textContent='Username and password required.';msg.className='auth-msg error';return;}
    const fd=new FormData(); fd.append('action','add_user'); fd.append('full_name',fn); fd.append('username',un); fd.append('password',pw); fd.append('role',rl);
    const res=await fetch('api/admin.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
    if(data.success){ setTimeout(()=>{ document.getElementById('admin-add-user-form').style.display='none'; loadAdminUsers(); },1000); }
}

async function adminDeleteUser(id, uname){
    if(!confirm(`Delete user @${uname}? This cannot be undone.`)) return;
    const fd=new FormData(); fd.append('action','delete_user'); fd.append('id',id);
    await fetch('api/admin.php',{method:'POST',body:fd});
    loadAdminUsers();
}

/* ── AUDIT LOG ── */
async function loadAuditLog(){
    const res=await fetch('api/admin.php?action=audit');
    const data=await res.json();
    const div=document.getElementById('audit-content');
    if(!data.success||!data.data.length){ div.innerHTML='<p style="color:#aaa;">No activity yet.</p>'; return; }
    div.innerHTML='<div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Type</th><th>User</th><th>Detail</th><th>Time</th></tr></thead><tbody>'+
        data.data.map((r,i)=>`<tr><td>${i+1}</td><td><span class="badge">${r.type}</span></td><td>@${r.username}</td><td>${r.detail}</td><td>${r.time}</td></tr>`).join('')+
        '</tbody></table></div>';
}

/* ── SETTINGS ── */
function saveThreshold(){
    const v=document.getElementById('alert-threshold').value;
    const msg=document.getElementById('threshold-msg');
    msg.textContent=`Alert threshold set to ${v} μg/m³ (saved locally).`;
    msg.className='auth-msg success';
    setTimeout(()=>msg.textContent='',3000);
}

async function adminChangePassword(){
    const op=document.getElementById('admin-old-pass').value;
    const np=document.getElementById('admin-new-pass').value;
    const msg=document.getElementById('admin-pw-msg');
    if(!op||!np){msg.textContent='Fill both fields.';msg.className='auth-msg error';return;}
    const fd=new FormData(); fd.append('action','change_password'); fd.append('old',op); fd.append('new',np);
    const res=await fetch('api/admin.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
}

/* ── CHART ── */
const ctxAdmin = document.getElementById('adminSmogChart').getContext('2d');
adminChartInst = new Chart(ctxAdmin,{
    type:'line',
    data:{labels:[],datasets:[{label:'Smog Level (μg/m³)',data:[],borderColor:'#e74c3c',backgroundColor:'rgba(231,76,60,0.1)',fill:true,tension:0.4,pointRadius:3}]},
    options:{responsive:true,animation:false,plugins:{legend:{labels:{color:'#fff'}}},scales:{x:{ticks:{color:'#aaa'},grid:{color:'#2b2d36'}},y:{beginAtZero:true,ticks:{color:'#aaa'},grid:{color:'#2b2d36'}}}}
});
</script>
</body>
</html>
