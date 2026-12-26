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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title>Forgot Password · PTUT LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:20px">
<div class="auth-card" style="max-width:400px">
  <div class="logo-row"><div class="side-logo"><?= e(mb_substr($uni['shortName'] ?? 'P', 0, 1)) ?></div>
    <div><b><?= e($uni['shortName'] ?? 'PTUT') ?> LMS</b></div></div>
  <h1>Forgot password?</h1>
  <p class="sub">Enter your registered email and we'll send you a reset link.</p>

  <div class="role-tabs" id="roleTabs" style="grid-template-columns:repeat(3,1fr)">
    <button class="role-tab active" data-role="student"><span class="rt-ic">🎓</span><b>Student</b></button>
    <button class="role-tab" data-role="teacher"><span class="rt-ic">👩‍🏫</span><b>Teacher</b></button>
    <button class="role-tab" data-role="admin"><span class="rt-ic">🛡️</span><b>Admin</b></button>
  </div>

  <form id="fpForm" novalidate>
    <div class="field">
      <label>Email Address</label>
      <input class="input" type="email" id="email" placeholder="you@ptut.edu.pk" required>
    </div>
    <button class="btn btn-primary btn-lg w-full" type="submit" id="btn">Send reset link</button>
  </form>
  <p class="auth-hint"><a href="/login">← Back to login</a></p>
</div>
<script src="/assets/js/app.js"></script>
<script>
let role = 'student';
document.querySelectorAll('.role-tab').forEach(t => t.addEventListener('click', () => {
  document.querySelectorAll('.role-tab').forEach(x => x.classList.remove('active'));
  t.classList.add('active'); role = t.dataset.role;
}));
document.getElementById('fpForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btn');
  btn.disabled = true; btn.textContent = 'Sending…';
  try {
    const res = await App.api('POST', '/api/auth/forgot', { email: document.getElementById('email').value.trim(), role });
    App.Toast.show('Reset link sent', res.message, 'success');
    btn.textContent = '✓ Sent — check your email';
    btn.disabled = true;
  } catch (err) {
    App.Toast.show('Error', err.message, 'error');
    btn.disabled = false; btn.textContent = 'Send reset link';
  }
});
</script>
</body>
</html>
