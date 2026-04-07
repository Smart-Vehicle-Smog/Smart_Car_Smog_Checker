<?php
require_once '../includes/auth.php';
requireRole('user');
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard – Smart Smog Detection</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="dashboard-page">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="sidebar-icon">🚗</span>
            <div>
                <h2>Smart Vehicle<br>Smog Detection</h2>
                <span class="role-badge user-badge">User</span>
            </div>
        </div>
        <ul>
            <li onclick="showSection('home')"       class="active" id="nav-home">🏠 Home</li>
            <li onclick="showSection('live')"        id="nav-live">🔴 Live Monitor</li>
            <li onclick="showSection('myvehicles')"  id="nav-myvehicles">🚗 My Vehicles</li>
            <li onclick="showSection('myreadings')"  id="nav-myreadings">📈 My Readings</li>
            <li onclick="showSection('myalerts')"    id="nav-myalerts">🚨 My Alerts</li>
            <li onclick="showSection('complaint')"   id="nav-complaint">📝 Submit Report</li>
            <li onclick="showSection('profile')"     id="nav-profile">👤 Profile</li>
        </ul>
        <div class="sidebar-user">
            <div class="sidebar-avatar">🚗</div>
            <div>
                <div class="sidebar-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                <div class="sidebar-role">User Account</div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">
            <div class="topbar-title" id="page-title">Home</div>
            <div class="topbar-actions">
                <span class="topbar-time" id="clock"></span>
                <button class="btn-logout" onclick="doLogout()">Logout</button>
            </div>
        </header>

        <!-- ===== HOME ===== -->
        <div id="home" class="section">
            <div class="welcome-banner">
                <div class="welcome-text">
                    <h2>Welcome back, <?= htmlspecialchars($user['full_name'] ?? $user['username']) ?>! 👋</h2>
                    <p>Here's today's air quality summary for your registered vehicles.</p>
                </div>
                <div class="welcome-icon">💨</div>
            </div>

            <div class="dashboard-summary">
                <div class="metric-card blue">
                    <div class="metric-icon">💨</div>
                    <div class="metric-info">
                        <div class="metric-label">Current Smog</div>
                        <div class="metric-value" id="home-current">— μg/m³</div>
                    </div>
                </div>
                <div class="metric-card green">
                    <div class="metric-icon">📊</div>
                    <div class="metric-info">
                        <div class="metric-label">My Avg Today</div>
                        <div class="metric-value" id="home-avg">— μg/m³</div>
                    </div>
                </div>
                <div class="metric-card yellow">
                    <div class="metric-icon">🚨</div>
                    <div class="metric-info">
                        <div class="metric-label">My Alerts</div>
                        <div class="metric-value" id="home-alerts">0</div>
                    </div>
                </div>
                <div class="metric-card cyan">
                    <div class="metric-icon">🚗</div>
                    <div class="metric-info">
                        <div class="metric-label">My Vehicles</div>
                        <div class="metric-value" id="home-vehicles">0</div>
                    </div>
                </div>
            </div>

            <div class="dashboard-content">
                <div class="chart-panel">
                    <h3>My Smog History</h3>
                    <canvas id="homeChart"></canvas>
                </div>
                <div class="history-panel">
                    <h3>Recent Readings</h3>
                    <ul id="home-history-list"></ul>
                </div>
            </div>
            <!-- Assigned vehicles strip on home -->
            <div id="home-vehicles-strip" style="margin-top:1.5rem;display:none;">
                <div style="font-size:.82rem;font-weight:700;color:#4e9af1;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.6rem;">🚗 My Assigned Vehicles</div>
                <div id="home-vehicles-list" style="display:flex;gap:.75rem;flex-wrap:wrap;"></div>
            </div>
        </div>

        <!-- ===== LIVE MONITOR ===== -->
        <div id="live" class="section" style="display:none;">
            <h2>Live Smog Monitor</h2>
            <div class="live-grid">
                <div class="live-card">
                    <div class="live-value" id="smog-level">—</div>
                    <div class="live-label">μg/m³ Now</div>
                </div>
                <div class="live-card">
                    <div class="live-value" id="live-avg">—</div>
                    <div class="live-label">μg/m³ Avg</div>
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
            <div class="info-box" style="margin-top:1.5rem;">
                <h4>Air Quality Guide</h4>
                <div class="aqi-guide">
                    <div class="aqi-row"><span class="aqi-dot" style="background:#2ecc71;"></span><span>0–49 μg/m³ — Good</span></div>
                    <div class="aqi-row"><span class="aqi-dot" style="background:#f1c40f;"></span><span>50–99 μg/m³ — Moderate</span></div>
                    <div class="aqi-row"><span class="aqi-dot" style="background:#e67e22;"></span><span>100–149 μg/m³ — Unhealthy</span></div>
                    <div class="aqi-row"><span class="aqi-dot" style="background:#e74c3c;"></span><span>150+ μg/m³ — Hazardous</span></div>
                </div>
            </div>
        </div>

        <!-- ===== MY VEHICLES ===== -->
        <div id="myvehicles" class="section" style="display:none;">
            <div class="section-header">
                <h2>My Vehicles</h2>
                <button class="btn-ghost" onclick="loadMyVehicles()" style="font-size:.82rem;">🔄 Refresh</button>
            </div>
            <!-- New assignment notification -->
            <div id="new-vehicle-banner" class="new-vehicle-banner" style="display:none;">
                🎉 A new vehicle was just assigned to your account!
            </div>
            <!-- Vehicle cards grid -->
            <div id="vehicle-cards" class="vehicle-cards-grid"></div>
            <!-- Empty state -->
            <div id="no-vehicles-msg" style="display:none;" class="empty-state">
                <div class="empty-icon">🚗</div>
                <div class="empty-title">No vehicles assigned yet</div>
                <div class="empty-sub">Ask your manager to assign a vehicle to your account.</div>
            </div>
        </div>

        <!-- ===== MY READINGS ===== -->
        <div id="myreadings" class="section" style="display:none;">
            <h2>My Smog Readings</h2>
            <div class="chart-panel" style="margin-bottom:1.5rem;">
                <h3>Readings Over Time</h3>
                <canvas id="readingsChart"></canvas>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>#</th><th>Smog Value</th><th>Status</th><th>Recorded At</th></tr>
                    </thead>
                    <tbody id="readings-tbody">
                        <tr><td colspan="4" style="text-align:center;color:#aaa;">Loading…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== MY ALERTS ===== -->
        <div id="myalerts" class="section" style="display:none;">
            <h2>My Alerts</h2>
            <div id="myalerts-content"><p style="color:#aaa;">Loading alerts…</p></div>
        </div>

        <!-- ===== SUBMIT REPORT / COMPLAINT ===== -->
        <div id="complaint" class="section" style="display:none;">
            <h2>📝 Submit a Smog Report</h2>
            <div class="info-box" style="margin-bottom:1.5rem;">
                <p>Use this form to report a vehicle producing excessive smoke, or to flag a location with very high smog levels. Your report will be reviewed by the manager.</p>
            </div>

            <!-- Submit form -->
            <div class="card-form">
                <h3>New Report</h3>
                <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                    <input type="text" id="c-plate"    placeholder="Vehicle Plate No. (e.g. ABC 1234)">
                    <input type="text" id="c-location" placeholder="Location (e.g. Main Gate, Parking Area)">
                </div>
                <select id="c-type" style="width:100%;background:#2b2d36;color:#fff;border:1px solid #3a3c46;border-radius:8px;padding:.6rem 1rem;font-size:.9rem;margin:.5rem 0;">
                    <option value="">— Select Report Type —</option>
                    <option value="Excessive Smoke">Excessive Smoke from Vehicle</option>
                    <option value="High Smog Area">High Smog Level in Area</option>
                    <option value="Device Issue">Sensor / Device Issue</option>
                    <option value="Other">Other</option>
                </select>
                <textarea id="c-details" placeholder="Describe what you observed…" rows="4"
                    style="width:100%;background:#2b2d36;color:#fff;border:1px solid #3a3c46;border-radius:8px;padding:.7rem 1rem;font-size:.9rem;resize:vertical;margin:.5rem 0;"></textarea>
                <div class="form-actions">
                    <button class="btn-primary" onclick="submitComplaint()">Submit Report</button>
                    <button class="btn-ghost"   onclick="clearComplaintForm()">Clear</button>
                </div>
                <div id="c-msg" class="auth-msg"></div>
            </div>

            <!-- My submitted reports -->
            <h3 style="margin-top:1.5rem;color:#4e9af1;font-size:.95rem;text-transform:uppercase;letter-spacing:.05em;">My Submitted Reports</h3>
            <div id="my-complaints-list" style="margin-top:.8rem;"></div>
        </div>

        <!-- ===== PROFILE ===== -->
        <div id="profile" class="section" style="display:none;">
            <h2>My Profile</h2>
            <div class="settings-card">
                <div class="settings-avatar">🚗</div>
                <div class="settings-info">
                    <div class="settings-name"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                    <div class="settings-role">User Account</div>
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

<script>
const CURRENT_USER = <?= json_encode($user['username']) ?>;
let smogLevel=0, historyData=[], readingsChartInst=null;

document.addEventListener('DOMContentLoaded',()=>{
    updateClock();
    setInterval(updateClock,1000);
    showSection('home');
    startMonitoring();
});

function updateClock(){
    document.getElementById('clock').textContent=new Date().toLocaleTimeString();
}

/* ---- NAV ---- */
function showSection(id){
    const all=['home','live','myvehicles','myreadings','myalerts','complaint','profile'];
    all.forEach(s=>{
        document.getElementById(s).style.display='none';
        const n=document.getElementById('nav-'+s); if(n) n.classList.remove('active');
    });
    document.getElementById(id).style.display='block';
    const n=document.getElementById('nav-'+id); if(n) n.classList.add('active');
    const titles={'home':'Home','live':'Live Monitor','myvehicles':'My Vehicles','myreadings':'My Readings','myalerts':'My Alerts','complaint':'Submit Report','profile':'Profile'};
    document.getElementById('page-title').textContent=titles[id]||id;

    if(id==='myvehicles') loadMyVehicles();
    if(id==='myreadings') loadMyReadings();
    if(id==='myalerts')   loadMyAlerts();
    if(id==='complaint')  loadMyComplaints();
    if(id==='home'){       loadStats(); loadHistory(); loadMyVehicles(); }
}

/* ---- LOGOUT ---- */
async function doLogout(){
    const fd=new FormData(); fd.append('action','logout');
    await fetch('../api/auth.php',{method:'POST',body:fd});
    window.location.href='../user/login.php';
}

/* ---- MONITORING ---- */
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
    ['smog-level','home-current'].forEach(id=>{ const e=document.getElementById(id); if(e) e.textContent=v+(id==='home-current'?' μg/m³':''); });
    const bar=document.getElementById('smog-bar');
    if(!bar) return;
    const pct=Math.min((v/200)*100,100);
    bar.style.width=pct+'%';
    const s=document.getElementById('smog-status');
    if(v<50){   bar.style.background='#2ecc71'; if(s){s.textContent='✅ Air Quality: Good';s.style.color='#2ecc71';}}
    else if(v<100){ bar.style.background='#f1c40f'; if(s){s.textContent='⚠️ Air Quality: Moderate';s.style.color='#f1c40f';}}
    else if(v<150){ bar.style.background='#e67e22'; if(s){s.textContent='🟠 Air Quality: Unhealthy';s.style.color='#e67e22';}}
    else { bar.style.background='#e74c3c'; if(s){s.textContent='🚨 Air Quality: Hazardous!';s.style.color='#e74c3c';}}
}

async function loadHistory(){
    const res=await fetch('../api/smog.php?action=history');
    const data=await res.json();
    if(!data.success) return;
    historyData=data.data;
    const list=document.getElementById('home-history-list');
    if(list){ list.innerHTML=''; historyData.forEach(h=>{ const li=document.createElement('li'); li.textContent=`${h.time} → ${h.value} μg/m³`; list.appendChild(li); }); }
    updateHomeChart();
}

async function loadStats(){
    const res=await fetch('../api/smog.php?action=stats');
    const data=await res.json();
    if(!data.success) return;
    const ha=document.getElementById('home-avg'); if(ha) ha.textContent=(data.avg_smog??0)+' μg/m³';
    const hac=document.getElementById('home-alerts'); if(hac) hac.textContent=data.alert_count??0;
    const la=document.getElementById('live-avg'); if(la) la.textContent=data.avg_smog??0;
    const lm=document.getElementById('live-max'); if(lm) lm.textContent=data.max_smog??0;
}

/* ---- MY VEHICLES ---- */
let prevVehicleCount = 0;

async function loadMyVehicles(){
    const res  = await fetch('../api/user.php?action=my_vehicles');
    const data = await res.json();
    const vehicles = data.data || [];

    // Update home counter
    const hv = document.getElementById('home-vehicles');
    if(hv) hv.textContent = vehicles.length;

    // Show new-assignment banner if count increased
    if(vehicles.length > prevVehicleCount && prevVehicleCount > 0){
        const banner = document.getElementById('new-vehicle-banner');
        if(banner){ banner.style.display='block'; setTimeout(()=>banner.style.display='none', 5000); }
    }
    prevVehicleCount = vehicles.length;

    // ---- VEHICLE CARDS (My Vehicles page) ----
    const cardsEl  = document.getElementById('vehicle-cards');
    const emptyMsg = document.getElementById('no-vehicles-msg');
    if(cardsEl){
        if(!vehicles.length){
            cardsEl.innerHTML='';
            if(emptyMsg) emptyMsg.style.display='block';
        } else {
            if(emptyMsg) emptyMsg.style.display='none';
            cardsEl.innerHTML = vehicles.map(v=>`
                <div class="vehicle-card">
                    <div class="vc-plate">${v.plate_number}</div>
                    <div class="vc-type">${v.vehicle_type||'Vehicle'}</div>
                    <div class="vc-row"><span class="vc-label">Owner</span><span class="vc-val">${v.owner_name}</span></div>
                    <div class="vc-row"><span class="vc-label">Assigned</span><span class="vc-val">${v.created_at}</span></div>
                    <div class="vc-badge">✅ Assigned to you</div>
                </div>`).join('');
        }
    }

    // ---- HOME STRIP ----
    const strip    = document.getElementById('home-vehicles-strip');
    const stripList= document.getElementById('home-vehicles-list');
    if(strip && stripList){
        if(!vehicles.length){ strip.style.display='none'; }
        else {
            strip.style.display='block';
            stripList.innerHTML = vehicles.map(v=>`
                <div class="home-vehicle-chip" onclick="showSection('myvehicles')">
                    🚗 <strong>${v.plate_number}</strong>
                    <span style="color:#aaa;font-size:.78rem;margin-left:.3rem;">${v.vehicle_type||''}</span>
                </div>`).join('');
        }
    }
}

// Poll for new vehicle assignments every 15 seconds
setInterval(()=>{ loadMyVehicles(); }, 15000);

/* ---- MY READINGS ---- */
async function loadMyReadings(){
    const res=await fetch('../api/user.php?action=my_readings');
    const data=await res.json();
    const tbody=document.getElementById('readings-tbody');
    if(!tbody) return;
    if(!data.success||!data.data?.length){ tbody.innerHTML='<tr><td colspan="4" style="text-align:center;color:#aaa;">No readings recorded yet.</td></tr>'; return; }
    tbody.innerHTML=data.data.map((r,i)=>{
        let status='✅ Good'; let sc='#2ecc71';
        if(r.value>=150){status='🚨 Hazardous';sc='#e74c3c';}
        else if(r.value>=100){status='🟠 Unhealthy';sc='#e67e22';}
        else if(r.value>=50){status='⚠️ Moderate';sc='#f1c40f';}
        return `<tr><td>${i+1}</td><td><strong>${r.value} μg/m³</strong></td><td style="color:${sc};">${status}</td><td>${r.recorded_at}</td></tr>`;
    }).join('');

    if(readingsChartInst){
        const rev=[...data.data].reverse();
        readingsChartInst.data.labels=rev.map(r=>r.recorded_at);
        readingsChartInst.data.datasets[0].data=rev.map(r=>parseFloat(r.value));
        readingsChartInst.update();
    }
}

/* ---- MY ALERTS ---- */
async function loadMyAlerts(){
    const res=await fetch('../api/smog.php?action=alerts');
    const data=await res.json();
    const div=document.getElementById('myalerts-content');
    div.innerHTML='';
    if(!data.success||!data.data?.length){ div.innerHTML='<p style="color:#aaa;">No alerts recorded. Great air quality! 🌿</p>'; return; }
    data.data.forEach(a=>{ const p=document.createElement('p'); p.textContent=`🚨 ${a.time} → ${a.value} μg/m³ — ${a.message}`; div.appendChild(p); });
}

/* ---- CHANGE PASSWORD ---- */
async function changePassword(){
    const op=document.getElementById('old-pass').value;
    const np=document.getElementById('new-pass').value;
    const msg=document.getElementById('pw-msg');
    if(!op||!np){ msg.textContent='Fill both fields.'; msg.className='auth-msg error'; return; }
    if(np.length<6){ msg.textContent='New password too short.'; msg.className='auth-msg error'; return; }
    const fd=new FormData(); fd.append('action','change_password'); fd.append('old',op); fd.append('new',np);
    const res=await fetch('../api/user.php',{method:'POST',body:fd});
    const data=await res.json();
    msg.textContent=data.message; msg.className='auth-msg '+(data.success?'success':'error');
}

/* ---- CHARTS ---- */
const ctxHome=document.getElementById('homeChart').getContext('2d');
const homeChart=new Chart(ctxHome,{
    type:'line', data:{labels:[],datasets:[{label:'Smog Level (μg/m³)',data:[],borderColor:'#4e9af1',backgroundColor:'rgba(78,154,241,0.1)',fill:true,tension:0.4,pointRadius:3}]},
    options:{responsive:true,animation:false,plugins:{legend:{labels:{color:'#fff'}}},scales:{x:{ticks:{color:'#aaa'},grid:{color:'#2b2d36'}},y:{beginAtZero:true,ticks:{color:'#aaa'},grid:{color:'#2b2d36'}}}}
});

function updateHomeChart(){
    const rev=[...historyData].reverse();
    homeChart.data.labels=rev.map(h=>h.time);
    homeChart.data.datasets[0].data=rev.map(h=>parseFloat(h.value));
    homeChart.update();
}

const ctxReadings=document.getElementById('readingsChart').getContext('2d');
readingsChartInst=new Chart(ctxReadings,{
    type:'bar', data:{labels:[],datasets:[{label:'Smog (μg/m³)',data:[],backgroundColor:'rgba(46,204,113,0.5)',borderColor:'#2ecc71',borderWidth:1}]},
    options:{responsive:true,animation:false,plugins:{legend:{labels:{color:'#fff'}}},scales:{x:{ticks:{color:'#aaa'},grid:{color:'#2b2d36'}},y:{beginAtZero:true,ticks:{color:'#aaa'},grid:{color:'#2b2d36'}}}}
});

/* ══════════════════════════════════════
   SUBMIT COMPLAINT / REPORT
══════════════════════════════════════ */
// Store complaints in sessionStorage so they persist while logged in
function getComplaints(){
    try { return JSON.parse(sessionStorage.getItem('user_complaints')||'[]'); }
    catch(e){ return []; }
}
function saveComplaints(list){
    sessionStorage.setItem('user_complaints', JSON.stringify(list));
}

async function submitComplaint(){
    const plate    = document.getElementById('c-plate').value.trim();
    const location = document.getElementById('c-location').value.trim();
    const type     = document.getElementById('c-type').value;
    const details  = document.getElementById('c-details').value.trim();
    const msg      = document.getElementById('c-msg');

    if(!type){ msg.textContent='Please select a report type.'; msg.className='auth-msg error'; return; }
    if(!details){ msg.textContent='Please describe what you observed.'; msg.className='auth-msg error'; return; }

    // Save to server via user API
    const fd = new FormData();
    fd.append('action',   'submit_complaint');
    fd.append('plate',    plate);
    fd.append('location', location);
    fd.append('type',     type);
    fd.append('details',  details);

    try {
        const res  = await fetch('../api/user.php', {method:'POST', body:fd});
        const data = await res.json();
        if(data.success){
            // Also keep locally for instant display
            const list = getComplaints();
            list.unshift({
                plate, location, type, details,
                status: 'Pending Review',
                submitted_at: new Date().toLocaleString()
            });
            saveComplaints(list);
            msg.textContent = '✅ Report submitted successfully! The manager will review it.';
            msg.className   = 'auth-msg success';
            clearComplaintForm();
            loadMyComplaints();
        } else {
            msg.textContent = data.message || 'Failed to submit. Please try again.';
            msg.className   = 'auth-msg error';
        }
    } catch(e){
        msg.textContent = 'Connection error. Please try again.';
        msg.className   = 'auth-msg error';
    }
}

function clearComplaintForm(){
    document.getElementById('c-plate').value    = '';
    document.getElementById('c-location').value = '';
    document.getElementById('c-type').value     = '';
    document.getElementById('c-details').value  = '';
}

async function loadMyComplaints(){
    const div = document.getElementById('my-complaints-list');
    if(!div) return;

    // Load from server
    try {
        const res  = await fetch('../api/user.php?action=my_complaints');
        const data = await res.json();
        const list = (data.success && data.data.length) ? data.data : getComplaints();

        if(!list.length){
            div.innerHTML='<p style="color:#aaa;">No reports submitted yet.</p>';
            return;
        }
        div.innerHTML = list.map(c=>`
            <div class="complaint-card">
                <div class="complaint-header">
                    <span class="complaint-type">${c.type||'Report'}</span>
                    <span class="complaint-status ${getStatusClass(c.status||'Pending Review')}">${c.status||'Pending Review'}</span>
                </div>
                ${c.plate    ? `<div class="complaint-row"><span class="complaint-label">Plate</span><span>${c.plate}</span></div>` : ''}
                ${c.location ? `<div class="complaint-row"><span class="complaint-label">Location</span><span>${c.location}</span></div>` : ''}
                <div class="complaint-details">${c.details||c.content||''}</div>
                <div class="complaint-date">📅 ${c.submitted_at||c.created_at||''}</div>
            </div>`).join('');
    } catch(e){
        // Fallback to local storage
        const list = getComplaints();
        if(!list.length){ div.innerHTML='<p style="color:#aaa;">No reports submitted yet.</p>'; return; }
        div.innerHTML = list.map(c=>`
            <div class="complaint-card">
                <div class="complaint-header">
                    <span class="complaint-type">${c.type}</span>
                    <span class="complaint-status pending">${c.status}</span>
                </div>
                ${c.plate    ? `<div class="complaint-row"><span class="complaint-label">Plate</span><span>${c.plate}</span></div>` : ''}
                ${c.location ? `<div class="complaint-row"><span class="complaint-label">Location</span><span>${c.location}</span></div>` : ''}
                <div class="complaint-details">${c.details}</div>
                <div class="complaint-date">📅 ${c.submitted_at}</div>
            </div>`).join('');
    }
}

function getStatusClass(status){
    if(status==='Resolved')      return 'resolved';
    if(status==='In Progress')   return 'inprogress';
    return 'pending';
}
</script>
</body>
</html>
