<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/../app/bootstrap.php';

App\Core\Session::start();
if (!App\Core\Auth::check()) {
    App\Core\Response::redirect('/login');
}
if (App\Core\Auth::role() !== 'student') {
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
<title>Student Portal · PAI Class</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div id="app"></div>
<script>
window.PTUT = { university: <?= json_encode($uni['name'] ?? 'PTUT') ?>, universityShort: <?= json_encode($uni['shortName'] ?? 'PTUT') ?>, logo: <?= json_encode($uni['logo'] ?? null) ?> };
</script>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/components.js"></script>
<script src="/assets/js/portal.js"></script>
<script src="/assets/js/subject-ai.js"></script>
<script src="/assets/js/student.js"></script>
<script src="/assets/js/student-quiz.js"></script>
<script src="/assets/js/student-appeals.js"></script>
<script>App.boot({ authed: true, role: 'student' });</script>
</body>
</html>
