<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

App\Core\Session::start();
if (App\Core\Auth::check()) {
    App\Core\Response::redirect('/' . App\Core\Auth::role());
}

$uni = App\Core\Setting::university();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title>Login · PAI Class</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-side">
    <div class="inner">
      <div class="side-logo" style="margin-bottom:34px;padding:0;overflow:hidden"><?= !empty($uni['logo']) ? '<img src="' . e($uni['logo']) . '" style="width:100%;height:100%;object-fit:cover">' : 'P' ?></div>
      <div class="auth-quote">
        Empowering education with AI &amp; intelligent attendance.
        <small><?= e($uni['name']) ?> — a single platform for learning, assessments, results and communication.</small>
      </div>
      <div class="auth-feats">
        <div class="auth-feat"><span style="font-size:20px">🤖</span><div><b>AI Assistant</b><span>Instant help for studies, LMS &amp; university FAQs</span></div></div>
        <div class="auth-feat"><span style="font-size:20px">📅</span><div><b>Swipe Attendance</b><span>Modern touch-based class attendance</span></div></div>
        <div class="auth-feat"><span style="font-size:20px">💬</span><div><b>Real-time Chat</b><span>Message teachers &amp; students instantly</span></div></div>
      </div>
    </div>
    <div class="inner" style="opacity:.6;font-size:12.5px">© <?= date('Y') ?> <?= e($uni['name']) ?></div>
  </div>

  <div class="auth-main">
    <div class="auth-card">
      <div class="logo-row">
        <div class="side-logo" style="padding:0;overflow:hidden;background:#09090b;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:18px"><?= !empty($uni['logo']) ? '<img src="' . e($uni['logo']) . '" style="width:100%;height:100%;object-fit:cover">' : 'P' ?></div>
        <div><b>PAI Class</b></div>
      </div>
      <h1>Welcome back 👋</h1>
      <p class="sub">Sign in to continue to your dashboard.</p>

      <div class="role-tabs" id="roleTabs">
        <button class="role-tab active" data-role="student"><span class="rt-ic">🎓</span><b>Student</b></button>
        <button class="role-tab" data-role="teacher"><span class="rt-ic">👩‍🏫</span><b>Teacher</b></button>
        <button class="role-tab" data-role="admin"><span class="rt-ic">🛡️</span><b>Admin</b></button>
      </div>

      <form id="loginForm" novalidate>
        <div class="field">
          <label for="email">Email Address</label>
          <input class="input" type="email" id="email" name="email" placeholder="you@ptut.edu.pk" autocomplete="email" required>
          <div class="form-error" data-err="email"></div>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="input" type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
          <div class="form-error" data-err="password"></div>
        </div>
        <div class="auth-links">
          <label class="flex items-center gap-8 text-sm" style="color:var(--text-2);cursor:pointer">
            <input type="checkbox" id="remember"> Remember me
          </label>
          <a href="/forgot-password">Forgot password?</a>
        </div>
        <button class="btn btn-primary btn-lg w-full" type="submit" id="loginBtn">Sign in</button>
      </form>

      <p class="auth-hint" style="display:flex;justify-content:center;gap:16px;margin-top:20px">
        <a href="/" style="font-weight:600">← Back to Home</a>
        <span>·</span>
        <a href="/how-to-use" style="font-weight:600;color:var(--brand)">📖 How to Use Guide</a>
      </p>
    </div>
    <div class="auth-foot">© <?= date('Y') ?> <?= e($uni['name']) ?> · All rights reserved</div>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  let role = 'student';
  const tabs = document.querySelectorAll('.role-tab');
  tabs.forEach(t => t.addEventListener('click', () => {
    tabs.forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    role = t.dataset.role;
  }));

  document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('loginBtn');
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    document.querySelectorAll('.form-error').forEach(el => el.textContent = '');
    document.querySelectorAll('.input').forEach(el => el.classList.remove('invalid'));

    btn.disabled = true;
    btn.textContent = 'Signing in…';
    try {
      const res = await App.api('POST', '/api/auth/login', { email, password, role });
      App.Toast.show('Welcome back!', 'Redirecting to your dashboard…', 'success');
      setTimeout(() => window.location.href = res.data.redirect, 500);
    } catch (err) {
      App.Toast.show('Login failed', err.message, 'error');
      if (err.errors) {
        Object.keys(err.errors).forEach(k => {
          const el = document.querySelector(`[data-err="${k}"]`);
          if (el) { el.textContent = err.errors[k]; }
        });
      }
      btn.disabled = false;
      btn.textContent = 'Sign in';
    }
  });

  const r = new URLSearchParams(location.search).get('role');
  if (r && ['student','teacher','admin'].includes(r)) {
    tabs.forEach(t => t.classList.toggle('active', t.dataset.role === r));
    role = r;
  }
});
</script>
</body>
</html>
