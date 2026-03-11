<?php
// ============================================
// index.php - Login / Register Page
// ============================================
require_once 'includes/auth.php';

// Already logged in → go to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Vehicle Smog Detection – Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div id="auth-page" class="auth-page">
    <div class="auth-card">
        <h1>Smart Vehicle Smog Detection</h1>

        <!-- LOGIN FORM -->
        <div id="login-form">
            <input type="text"     id="login-user" placeholder="Username" autocomplete="username">
            <input type="password" id="login-pass" placeholder="Password" autocomplete="current-password">
            <button onclick="doLogin()">Login</button>
            <p style="margin-top:1rem; font-size:.9rem; color:#aaa;">
                No account? <span class="link" onclick="toggleForm('register')">Sign up</span>
            </p>
            <div id="login-msg" class="auth-msg"></div>
        </div>

        <!-- REGISTER FORM -->
        <div id="register-form" style="display:none;">
            <input type="text"     id="reg-user"  placeholder="Choose Username" autocomplete="username">
            <input type="password" id="reg-pass"  placeholder="Choose Password (min 6)" autocomplete="new-password">
            <button onclick="doRegister()">Create Account</button>
            <p style="margin-top:1rem; font-size:.9rem; color:#aaa;">
                Have an account? <span class="link" onclick="toggleForm('login')">Log in</span>
            </p>
            <div id="reg-msg" class="auth-msg"></div>
        </div>
    </div>
</div>

<script>
function toggleForm(which) {
    document.getElementById('login-form').style.display    = which === 'login'    ? 'block' : 'none';
    document.getElementById('register-form').style.display = which === 'register' ? 'block' : 'none';
}

async function doLogin() {
    const username = document.getElementById('login-user').value.trim();
    const password = document.getElementById('login-pass').value;
    const msgEl    = document.getElementById('login-msg');

    if (!username || !password) { msgEl.textContent = 'Please fill all fields.'; msgEl.className = 'auth-msg error'; return; }

    const fd = new FormData();
    fd.append('action',   'login');
    fd.append('username', username);
    fd.append('password', password);

    const res  = await fetch('api/auth.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
        window.location.href = 'dashboard.php';
    } else {
        msgEl.textContent = data.message;
        msgEl.className   = 'auth-msg error';
    }
}

async function doRegister() {
    const username = document.getElementById('reg-user').value.trim();
    const password = document.getElementById('reg-pass').value;
    const msgEl    = document.getElementById('reg-msg');

    if (!username || !password) { msgEl.textContent = 'Please fill all fields.'; msgEl.className = 'auth-msg error'; return; }

    const fd = new FormData();
    fd.append('action',   'register');
    fd.append('username', username);
    fd.append('password', password);

    const res  = await fetch('api/auth.php', { method: 'POST', body: fd });
    const data = await res.json();

    msgEl.textContent = data.message;
    msgEl.className   = 'auth-msg ' + (data.success ? 'success' : 'error');

    if (data.success) {
        setTimeout(() => toggleForm('login'), 1500);
    }
}

// Allow Enter key to submit
document.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        const loginVisible = document.getElementById('login-form').style.display !== 'none';
        if (loginVisible) doLogin(); else doRegister();
    }
});
</script>
</body>
</html>
