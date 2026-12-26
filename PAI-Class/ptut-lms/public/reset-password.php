<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

App\Core\Session::start();
if (App\Core\Auth::check()) {
    App\Core\Response::redirect('/' . App\Core\Auth::role());
}
$token = trim($_GET['token'] ?? '');
$role = trim($_GET['role'] ?? 'student');
if (!in_array($role, ['student', 'teacher', 'admin'], true)) $role = 'student';
if (strlen($token) < 32) {
    App\Core\Response::html('<h3 style="font-family:sans-serif;padding:40px;text-align:center">Invalid reset link. <a href="/forgot-password">Request a new one</a>.</h3>', 400);
}
$uni = App\Core\Setting::university();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title>Reset Password · PTUT LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:20px">
<div class="auth-card" style="max-width:400px">
  <div class="logo-row"><div class="side-logo"><?= e(mb_substr($uni['shortName'] ?? 'P', 0, 1)) ?></div>
    <div><b><?= e($uni['shortName'] ?? 'PTUT') ?> LMS</b></div></div>
  <h1>Set a new password</h1>
  <p class="sub">Choose a strong password (min 8 characters) for your <?= e($role) ?> account.</p>
  <form id="rpForm" novalidate>
    <div class="field">
      <label>New Password</label>
      <input class="input" type="password" id="password" placeholder="Min 8 characters" required>
      <div class="form-error" data-err="password"></div>
    </div>
    <div class="field">
      <label>Confirm Password</label>
      <input class="input" type="password" id="password2" placeholder="Repeat password" required>
      <div class="form-error" data-err="password_confirmation"></div>
    </div>
    <button class="btn btn-primary btn-lg w-full" type="submit" id="btn">Reset password</button>
  </form>
  <p class="auth-hint"><a href="/login">← Back to login</a></p>
</div>
<script src="/assets/js/app.js"></script>
<script>
const TOKEN = <?= json_encode($token) ?>;
const ROLE = <?= json_encode($role) ?>;
document.getElementById('rpForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btn');
  const p1 = document.getElementById('password').value;
  const p2 = document.getElementById('password2').value;
  document.querySelectorAll('.form-error').forEach(el => el.textContent = '');
  if (p1 !== p2) {
    document.querySelector('[data-err="password_confirmation"]').textContent = 'Passwords do not match.';
    return;
  }
  btn.disabled = true; btn.textContent = 'Resetting…';
  try {
    await App.api('POST', '/api/auth/reset', { token: TOKEN, role: ROLE, password: p1, password_confirmation: p2 });
    App.Toast.show('Success', 'Password reset. You can now log in.', 'success');
    setTimeout(() => window.location.href = '/login?role=' + ROLE, 1200);
  } catch (err) {
    App.Toast.show('Reset failed', err.message, 'error');
    if (err.errors) Object.keys(err.errors).forEach(k => {
      const el = document.querySelector(`[data-err="${k}"]`);
      if (el) el.textContent = err.errors[k];
    });
    btn.disabled = false; btn.textContent = 'Reset password';
  }
});
</script>
</body>
</html>
