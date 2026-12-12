<?php
require_once __DIR__ . '/includes/functions.php';

$events = $pdo->query("
    SELECT
        s.id,
        s.person_name,
        s.talk_date,
        t.theme_name,
        so.song_number
    FROM schedules s
    JOIN themes t ON t.id = s.theme_id
    JOIN songs so ON so.id = s.song_id
    WHERE s.status = 'active'
    ORDER BY s.talk_date
")->fetchAll();

$calendarEvents = [];

foreach ($events as $event) {
    $calendarEvents[] = [
        'title' => $event['person_name']
            . ' | ' . $event['theme_name']
            . ' | Song ' . $event['song_number'],

        'start' => $event['talk_date'],
        'allDay' => true,
        'extendedProps' => [
            'person' => $event['person_name'],
            'theme' => $event['theme_name'],
            'song' => $event['song_number']
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Iba Congregation Talk Calendar</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
<div class="container">
<a class="navbar-brand" href="index.php">
Talk Theme Scheduler
</a>

<a href="index.php" class="btn btn-light btn-sm">
Submit Schedule
</a>
</div>
</nav>

<div class="container py-4">

<div class="card border-0 shadow-sm">
<div class="card-body p-3 p-md-4">

<h3 class="mb-4">Talk Schedule Calendar</h3>

<div id="calendar"></div>

</div>
</div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    const events = <?= json_encode(
        $calendarEvents,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    ) ?>;

    const calendar = new FullCalendar.Calendar(
        document.getElementById('calendar'),
        {
            initialView: 'dayGridMonth',
            height: 'auto',
            events: events,

            eventClick: function(info) {
                const p = info.event.extendedProps;

                alert(
                    'Speaker: ' + p.person +
                    '\nTheme: ' + p.theme +
                    '\nSong Number: ' + p.song
                );
            },

            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listMonth'
            }
        }
    );

    calendar.render();
});
</script>

</body>
</html>
