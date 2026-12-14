<?php

require_once __DIR__ . '/../includes/functions.php';

// Check secret URL before showing admin page.
$key = $_GET['key'] ?? $_POST['key'] ?? '';

if (!hash_equals(ADMIN_SECRET, (string)$key)) {
    http_response_code(404);
    exit('Page not found.');
}

$error = '';

if (isset($_POST['login'])) {
    verifyCsrf();

    // if (password_verify(
    //     $_POST['password'] ?? '',
    //     ADMIN_PASSWORD_HASH
    // )) 
    if (
    ($_POST['password'] ?? '') === '123456qwerty'
)
    {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
    } else {
        $error = 'Incorrect password.';
    }
}

if (!empty($_POST['action'])) {
    requireAdmin();
    verifyCsrf();

    $action = $_POST['action'];

    try {
        if ($action === 'add_theme') {
            $name = trim($_POST['theme_name'] ?? '');

            if ($name === '') {
                throw new Exception('Theme name required.');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO themes (theme_name) VALUES (?)"
            );
            $stmt->execute([$name]);
        }

        if ($action === 'add_song') {
            $number = filter_var(
                $_POST['song_number'] ?? null,
                FILTER_VALIDATE_INT
            );

            $title = trim($_POST['song_title'] ?? '');

            if (!$number || $title === '') {
                throw new Exception('Invalid song details.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO songs (song_number, song_title)
                VALUES (?, ?)
            ");

            $stmt->execute([$number, $title]);
        }

        if ($action === 'toggle_theme') {
            $stmt = $pdo->prepare("
                UPDATE themes
                SET is_active = 1 - is_active
                WHERE id = ?
            ");
            $stmt->execute([(int)$_POST['id']]);
        }

        if ($action === 'toggle_song') {
            $stmt = $pdo->prepare("
                UPDATE songs
                SET is_active = 1 - is_active
                WHERE id = ?
            ");
            $stmt->execute([(int)$_POST['id']]);
        }

        if ($action === 'cancel_schedule') {
            $stmt = $pdo->prepare("
                UPDATE schedules
                SET status = 'cancelled'
                WHERE id = ?
            ");
            $stmt->execute([(int)$_POST['id']]);
        }
        // function for adding chairman schedule

        if ($action === 'add_chairman') {

            $chairman = trim(
                $_POST['chairman_name'] ?? ''
            );

            $date = $_POST['talk_date'] ?? '';

            $stmt = $pdo->prepare("
                INSERT INTO chairman_schedule
                (
                    chairman_name,
                    talk_date
                )
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE
                    chairman_name = VALUES(chairman_name)
            ");

            $stmt->execute([
                $chairman,
                $date
            ]);
        }

        $_SESSION['admin_message'] = 'Action completed successfully.';

    } catch (Throwable $e) {
        error_log($e->getMessage());
        $_SESSION['admin_message'] = 'Unable to complete action.';
    }

    header('Location: index.php?key=' . urlencode($key));
    exit;
}

if (empty($_SESSION['is_admin'])):



?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
<div class="row justify-content-center">
<div class="col-md-5">

<div class="card shadow-sm border-0">
<div class="card-body p-4">

<h3>Admin Login</h3>

<?php if ($error): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST">

<input type="hidden" name="key" value="<?= e($key) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

<div class="mb-3">
<label class="form-label">Password</label>
<input type="password" name="password" class="form-control" required>
</div>

<button class="btn btn-primary w-100" name="login" value="1">
Login
</button>

</form>
</div>
</div>

</div>
</div>
</div>

</body>
</html>

<?php
exit;
endif;

// $themes = $pdo->query("
//     SELECT * FROM themes ORDER BY theme_name
// ")->fetchAll();
$themes = $pdo->query("
SELECT *
FROM themes
ORDER BY CAST(
    SUBSTRING_INDEX(theme_name, '.', 1)
    AS UNSIGNED
)
")->fetchAll();

$songs = $pdo->query("
    SELECT * FROM songs ORDER BY song_number
")->fetchAll();

// $schedules = $pdo->query("
//     SELECT s.*, t.theme_name, so.song_number
//     FROM schedules s
//     JOIN themes t ON t.id = s.theme_id
//     JOIN songs so ON so.id = s.song_id
//     ORDER BY s.talk_date DESC
// ")->fetchAll();


// $schedules = $pdo->query("
//     SELECT s.*, t.theme_name, so.song_number
//     FROM schedules s
//     JOIN themes t ON t.id = s.theme_id
//     JOIN songs so ON so.id = s.song_id
//     ORDER BY s.talk_date ASC, s.id ASC
// ")->fetchAll();


// add chairman schedule
$schedules = $pdo->query("
    SELECT
        s.*,
        t.theme_name,
        so.song_number,
        cs.chairman_name
    FROM schedules s
    JOIN themes t
         ON t.id = s.theme_id
    JOIN songs so
         ON so.id = s.song_id
    LEFT JOIN chairman_schedule cs
         ON cs.talk_date = s.talk_date
    ORDER BY s.talk_date ASC
")->fetchAll();


$message = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Scheduler Admin</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
<div class="container">
<span class="navbar-brand">Scheduler Admin</span>

<a class="btn btn-outline-light btn-sm"
href="../logout.php?key=<?= urlencode($key) ?>">
Logout
</a>
</div>
</nav>

<div class="container py-4">

<?php if ($message): ?>
<div class="alert alert-info"><?= e($message) ?></div>
<?php endif; ?>

<div class="row g-3">

<div class="col-md-6">
<div class="card border-0 shadow-sm">
<div class="card-body">

<h5>Add Talk Theme</h5>

<form method="POST">
<input type="hidden" name="key" value="<?= e($key) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="action" value="add_theme">

<div class="input-group">
<input name="theme_name" class="form-control" placeholder="Theme name" required>
<button class="btn btn-primary">Add</button>
</div>
</form>

<hr>

<?php foreach ($themes as $theme): ?>
<div class="d-flex justify-content-between py-2 border-bottom">
<span><?= e($theme['theme_name']) ?></span>

<form method="POST">
<input type="hidden" name="key" value="<?= e($key) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="action" value="toggle_theme">
<input type="hidden" name="id" value="<?= (int)$theme['id'] ?>">

<button class="btn btn-sm <?= $theme['is_active'] ? 'btn-success' : 'btn-secondary' ?>">
<?= $theme['is_active'] ? 'Active' : 'Inactive' ?>
</button>
</form>
</div>
<?php endforeach; ?>

</div>
</div>
</div>

<div class="col-md-6">
<div class="card border-0 shadow-sm">
<div class="card-body">

<h5>Add Song</h5>

<form method="POST">
<input type="hidden" name="key" value="<?= e($key) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="action" value="add_song">

<div class="mb-2">
<input type="number" name="song_number" class="form-control" placeholder="Song number" required>
</div>

<div class="input-group">
<input name="song_title" class="form-control" placeholder="Song title" required>
<button class="btn btn-primary">Add</button>
</div>
</form>

<hr>

<?php foreach ($songs as $song): ?>
<div class="d-flex justify-content-between py-2 border-bottom">
<span>
<?= (int)$song['song_number'] ?> -
<?= e($song['song_title']) ?>
</span>

<form method="POST">
<input type="hidden" name="key" value="<?= e($key) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="action" value="toggle_song">
<input type="hidden" name="id" value="<?= (int)$song['id'] ?>">

<button class="btn btn-sm <?= $song['is_active'] ? 'btn-success' : 'btn-secondary' ?>">
<?= $song['is_active'] ? 'Active' : 'Inactive' ?>
</button>
</form>
</div>
<?php endforeach; ?>

</div>
</div>

<div class="card border-0 shadow-sm mt-4">
    <div class="card-body">

<h5>Assign Chairman</h5>

<form method="POST">

    <input type="hidden"
           name="action"
           value="add_chairman">

    <input type="hidden"
           name="csrf_token"
           value="<?= e(csrfToken()) ?>">

    <input type="hidden"
           name="key"
           value="<?= e($key) ?>">

    <div class="mb-3">

        <label>Chairman Name</label>

        <input type="text"
               name="chairman_name"
               class="form-control"
               required>

    </div>

    <div class="mb-3">

        <label>Schedule Date</label>

        <input type="date"
               name="talk_date"
               class="form-control"
               required>

    </div>

    <button class="btn btn-primary">
        Save Chairman
    </button>
</form>
</div>
</div>


</div>

<!-- form for chairman add schedule -->




<div class="card border-0 shadow-sm mt-4">
<div class="card-body">

<h5>All Schedules</h5>

<div class="table-responsive">
<table class="table table-striped align-middle">

<thead>
<tr>
<th>Date</th>
<th>Speaker</th>
<th>Chairman</th>
<th>Theme</th>
<th>Song</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach ($schedules as $s): ?>
<tr>
<td><?= date('M j, Y', strtotime($s['talk_date'])) ?></td>
<td><?= e($s['person_name']) ?></td>
<td><?= e($s['chairman_name'] ?? '-') ?></td>
<td><?= e($s['theme_name']) ?></td>
<td><?= (int)$s['song_number'] ?></td>
<td><?= e($s['status']) ?></td>
<td>

<?php if ($s['status'] === 'active'): ?>
<form method="POST" onsubmit="return confirm('Cancel this schedule?')">

<input type="hidden" name="key" value="<?= e($key) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="action" value="cancel_schedule">
<input type="hidden" name="id" value="<?= (int)$s['id'] ?>">

<button class="btn btn-sm btn-danger">Cancel</button>
</form>
<?php endif; ?>

</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

</div>
</div>

</div>
</body>
</html>
