<?php
require_once '../includes/auth.php';
if (isLoggedIn()) { redirectByRole(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Vehicle Smog Detection – User Login</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="auth-page" class="auth-page user-auth">
    <div class="auth-card">
        <div class="auth-logo">🚗</div>
        <h1>Smart Vehicle Smog Detection</h1>
        <p class="auth-subtitle">User Portal</p>

        <!-- LOGIN -->
        <div id="login-form">
            <input type="text"     id="login-user" placeholder="Username" autocomplete="username">
            <input type="password" id="login-pass" placeholder="Password" autocomplete="current-password">
            <input type="hidden"   id="login-role" value="user">
            <button onclick="doLogin()">Login</button>
            <p style="margin-top:1rem;font-size:.9rem;color:#aaa;">
                No account? <span class="link" onclick="toggleForm('register')">Sign up</span>
            </p>
            <div class="portal-links">
                <a href="../index.php">← Admin Portal</a>
                <a href="../manager/login.php">Manager Portal</a>
            </div>
            <div id="login-msg" class="auth-msg"></div>
        </div>

        <!-- REGISTER -->
        <div id="register-form" style="display:none;">
            <input type="text"     id="reg-fullname" placeholder="Full Name">
            <input type="text"     id="reg-user"     placeholder="Choose Username" autocomplete="username">
            <input type="password" id="reg-pass"     placeholder="Password (min 6)" autocomplete="new-password">
            <button onclick="doRegister()">Create Account</button>
            <p style="margin-top:1rem;font-size:.9rem;color:#aaa;">
                Have an account? <span class="link" onclick="toggleForm('login')">Log in</span>
            </p>
            <div id="reg-msg" class="auth-msg"></div>
        </div>
    </div>
</div>

<script>
function toggleForm(w){
    document.getElementById('login-form').style.display    = w==='login'    ? 'block':'none';
    document.getElementById('register-form').style.display = w==='register' ? 'block':'none';
}

async function doLogin(){
    const username=document.getElementById('login-user').value.trim();
    const password=document.getElementById('login-pass').value;
    const role    =document.getElementById('login-role').value;
    const msgEl   =document.getElementById('login-msg');
    if(!username||!password){ msgEl.textContent='Please fill all fields.'; msgEl.className='auth-msg error'; return; }
    const fd=new FormData(); fd.append('action','login'); fd.append('username',username); fd.append('password',password); fd.append('role',role);
    const res=await fetch('../api/auth.php',{method:'POST',body:fd});
    const data=await res.json();
    if(data.success){ window.location.href=data.redirect; }
    else { msgEl.textContent=data.message; msgEl.className='auth-msg error'; }
}

async function doRegister(){
    const fullname=document.getElementById('reg-fullname').value.trim();
    const username=document.getElementById('reg-user').value.trim();
    const password=document.getElementById('reg-pass').value;
    const msgEl=document.getElementById('reg-msg');
    if(!username||!password){ msgEl.textContent='Please fill all fields.'; msgEl.className='auth-msg error'; return; }
    const fd=new FormData(); fd.append('action','register'); fd.append('username',username); fd.append('password',password); fd.append('full_name',fullname);
    const res=await fetch('../api/auth.php',{method:'POST',body:fd});
    const data=await res.json();
    msgEl.textContent=data.message; msgEl.className='auth-msg '+(data.success?'success':'error');
    if(data.success){ setTimeout(()=>toggleForm('login'),1500); }
}

document.addEventListener('keydown',e=>{
    if(e.key==='Enter'){
        const loginVisible=document.getElementById('login-form').style.display!=='none';
        if(loginVisible) doLogin(); else doRegister();
    }
});
</script>
</body>
</html>
