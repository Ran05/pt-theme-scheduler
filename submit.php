<?php

require_once __DIR__ . '/includes/functions.php';

// AJAX: Return available themes for selected date.
if ($_SERVER['REQUEST_METHOD'] === 'GET'
    && ($_GET['action'] ?? '') === 'themes') {

    header('Content-Type: application/json');

    $date = $_GET['date'] ?? '';

    if (!isValidDate($date) || $date < date('Y-m-d')) {
        http_response_code(400);
        echo json_encode([]);
        exit;
    }

    echo json_encode(
        // getAvailableThemes($pdo, $date)
        getThemesForDate($pdo,$date) //update sa new function show availability ng theme
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verifyCsrf();

function fail(string $message): void {
    $_SESSION['flash'] = $message;
    header('Location: index.php');
    exit;
}

if (!empty($_POST['website'])) {
    fail('Unable to process submission.');
}

$name = trim($_POST['person_name'] ?? '');
$themeId = filter_var(
    $_POST['theme_id'] ?? null,
    FILTER_VALIDATE_INT
);
$songId = filter_var(
    $_POST['song_id'] ?? null,
    FILTER_VALIDATE_INT
);
$date = $_POST['talk_date'] ?? '';

if ($name === '' || mb_strlen($name) > 150) {
    fail('Please enter a valid name.');
}

if (!$themeId || !$songId) {
    fail('Please select a theme and song.');
}

if (!isValidDate($date) || $date < date('Y-m-d')) {
    fail('Invalid talk date.');
}

// Basic session submission rate limit.
$lastSubmit = $_SESSION['last_submit'] ?? 0;

if (time() - $lastSubmit < 5) {
    fail('Please wait before submitting again.');
}

try {

    $pdo->beginTransaction();

    // Lock the theme row to serialize bookings
    // for this particular theme.
    $lock = $pdo->prepare("
        SELECT id
        FROM themes
        WHERE id = ?
          AND is_active = 1
        FOR UPDATE
    ");

    $lock->execute([$themeId]);

    if (!$lock->fetch()) {
        throw new Exception('Selected theme is unavailable.');
    }

    // Validate song.
    $songCheck = $pdo->prepare("
        SELECT id
        FROM songs
        WHERE id = ?
          AND is_active = 1
    ");

    $songCheck->execute([$songId]);

    if (!$songCheck->fetch()) {
        throw new Exception('Invalid song selection.');
    }

   // Check if date is already booked.
$dateCheck = $pdo->prepare("
    SELECT id
    FROM schedules
    WHERE talk_date = ?
      AND status = 'active'
    LIMIT 1
");

$dateCheck->execute([$date]);

if ($dateCheck->fetch()) {
    throw new Exception(
        'May naka-schedule nang Public Talk para sa petsang ito. Pakisuyo i-double check ang schedule na naka-assign sa iyo o makipag-ugnayan sa PT Coordinator. Thank you!'
    );
}

// Re-check availability inside transaction.
if (!isThemeAvailable($pdo, $themeId, $date)) {
    throw new Exception(
        'This theme is already reserved within the six-month period.'
    );
}

// Check if date already has a speaker assigned.
$dateCheck = $pdo->prepare("
    SELECT id
    FROM schedules
    WHERE talk_date = ?
      AND status = 'active'
    LIMIT 1
");

$dateCheck->execute([$date]);

if ($dateCheck->fetch()) {
    throw new Exception(
        'May naka-schedule nang Public Talk para sa petsang ito. Pakisuyo i-double check ang schedule na naka-assign sa iyo o makipag-ugnayan sa PT Coordinator.'
    );
}

$insert = $pdo->prepare("
    INSERT INTO schedules
    (person_name, theme_id, song_id, talk_date)
    VALUES (?, ?, ?, ?)
");

    $insert->execute([
        $name,
        $themeId,
        $songId,
        $date
    ]);

    $pdo->commit();

    $_SESSION['last_submit'] = time();
    $_SESSION['flash'] =
        'Your talk schedule was successfully submitted!';

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

   $_SESSION['flash'] = $e->getMessage();
}

header('Location: index.php');
exit;
