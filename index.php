<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL); //error log
require_once __DIR__ . '/includes/functions.php'; 

$today = date('Y-m-d');
//$themes = getAvailableThemes($pdo, $today);
$themes = getThemesForDate($pdo, $today);

$songs = $pdo->query("
    SELECT id, song_number, song_title
    FROM songs
    WHERE is_active = 1
    ORDER BY song_number
")->fetchAll();

$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= e(APP_NAME) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="assets/style.css" rel="stylesheet">
</head>

<body>

<nav class="navbar navbar-dark bg-primary">
<div class="container">
<a class="navbar-brand" href="index.php">
<h5>Iba Congregation Talk Theme Scheduler</h5>
</a>

<a href="calendar.php" class="btn btn-light btn-sm">
View Calendar
</a>
</div>
</nav>

<div class="container py-5">

<div class="row justify-content-center">
<div class="col-lg-6">

<div class="card shadow-sm border-0">
<div class="card-body p-4">

<h3 class="mb-2">Submit Your Talk Schedule</h3>

<p class="text-muted">
Choose your preferred theme, song and date.
</p>

<?php if ($message): ?>
<div class="alert alert-info">
<?= e($message) ?>
</div>
<?php endif; ?>

<form action="submit.php" method="POST">

<input type="hidden"
name="csrf_token"
value="<?= e(csrfToken()) ?>">

<div class="mb-3">
<label class="form-label">Ang iyong Pangalan</label>

<input type="text"
name="person_name"
class="form-control"
maxlength="150"
required>
</div>

<div class="mb-3">
<label class="form-label">Date ng iyong pahayag.</label>

<input type="date"
name="talk_date"
id="talk_date"
class="form-control"
min="<?= e($today) ?>"
value="<?= e($today) ?>"
required>
</div>

<div class="mb-3">
<label class="form-label">Tema ng Iyong Pahayag</label>

<select name="theme_id"
id="theme_id"
class="form-select"
required>

<option value="">Please Select Public Talk Theme</option>

<?php foreach ($themes as $theme): ?>
<option value="<?= (int)$theme['id'] ?>">
<?= e($theme['theme_name']) ?>
</option>
<?php endforeach; ?>

</select>

<div class="form-text">
Themes are subject to six-month availability.
</div>
</div>

<div class="mb-3">
<label class="form-label">Song</label>

<select name="song_id"
class="form-select"
required>

<option value="">Select Song</option>

<?php foreach ($songs as $song): ?>
<option value="<?= (int)$song['id'] ?>">
<?= (int)$song['song_number'] ?> -
<?= e($song['song_title']) ?>
</option>
<?php endforeach; ?>

</select>
</div>

<!-- Honeypot anti-spam field -->
<div style="position:absolute;left:-9999px"
aria-hidden="true">
<input type="text" name="website"
tabindex="-1" autocomplete="off">
</div>

<button type="submit"
class="btn btn-primary w-100">
Submit Schedule
</button>

</form>

</div>
</div>

<div class="text-center mt-3">
<a href="calendar.php">View all schedules</a>
</div>

</div>
</div>
</div>

<script>
document.getElementById('talk_date')
.addEventListener('change', async function() {

    const date = this.value;
    const themeSelect = document.getElementById('theme_id');

    themeSelect.innerHTML =
        '<option value="">Loading themes...</option>';

    try {
        const response = await fetch(
            'submit.php?action=themes&date=' +
            encodeURIComponent(date)
        );

        const themes = await response.json();

        themeSelect.innerHTML =
            '<option value="">Select Theme</option>';

        // themes.forEach(theme => {
        //     const option = document.createElement('option');
        //     option.value = theme.id;
        //     option.textContent = theme.theme_name;
        //     themeSelect.appendChild(option);
        // });

    //ibabato niya ang mga hindi na available na theme sa loob ng 6months 
    themes.forEach(theme => {
    const option = document.createElement('option');
    option.value = theme.id;
    if (theme.available) {
         option.textContent =
         theme.theme_name;

    } else {

        option.textContent =
            theme.theme_name +
            ' (Not Available)';

        option.disabled = true;
    }

    themeSelect.appendChild(option);

});

        if (!themes.length) {
            themeSelect.innerHTML =
                '<option value="">No available themes</option>';
        }

    } catch (error) {
        themeSelect.innerHTML =
            '<option value="">Unable to load themes</option>';
    }
});
</script>

</body>
</html>
