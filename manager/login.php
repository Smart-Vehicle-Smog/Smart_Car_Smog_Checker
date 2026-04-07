<?php
require_once '../includes/auth.php';
if (isLoggedIn()) { redirectByRole(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Vehicle Smog Detection – Manager Login</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="auth-page" class="auth-page manager-auth">
    <div class="auth-card">
        <div class="auth-logo">📋</div>
        <h1>Smart Vehicle Smog Detection</h1>
        <p class="auth-subtitle">Manager Portal</p>

        <div id="login-form">
            <input type="text"     id="login-user" placeholder="Manager Username" autocomplete="username">
            <input type="password" id="login-pass" placeholder="Password" autocomplete="current-password">
            <input type="hidden"   id="login-role" value="manager">
            <button onclick="doLogin()">Login as Manager</button>
            <div class="portal-links">
                <a href="../index.php">← Admin Portal</a>
                <a href="../user/login.php">User Portal →</a>
            </div>
            <div id="login-msg" class="auth-msg"></div>
        </div>
    </div>
</div>

<script>
async function doLogin() {
    const username = document.getElementById('login-user').value.trim();
    const password = document.getElementById('login-pass').value;
    const role     = document.getElementById('login-role').value;
    const msgEl    = document.getElementById('login-msg');

    if (!username || !password) { msgEl.textContent='Please fill all fields.'; msgEl.className='auth-msg error'; return; }

    const fd = new FormData();
    fd.append('action',   'login');
    fd.append('username', username);
    fd.append('password', password);
    fd.append('role',     role);

    const res  = await fetch('../api/auth.php', { method:'POST', body:fd });
    const data = await res.json();

    if (data.success) {
        window.location.href = data.redirect;
    } else {
        msgEl.textContent = data.message;
        msgEl.className   = 'auth-msg error';
    }
}
document.addEventListener('keydown', e => { if (e.key==='Enter') doLogin(); });
</script>
</body>
</html>
