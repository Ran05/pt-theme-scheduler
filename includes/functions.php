<?php
// Magsimula ng session para gumana ang $_SESSION sa index.php at dito sa functions.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'] ?? '',
            $_POST['csrf_token']
        )
    ) {
        http_response_code(403);
        exit('Invalid request token.');
    }
}

function isValidDate(string $date): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

function isThemeAvailable(
    PDO $pdo,
    int $themeId,
    string $talkDate
): bool {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM schedules
        WHERE theme_id = ?
          AND status = 'active'
          AND talk_date > DATE_SUB(?, INTERVAL 6 MONTH)
          AND talk_date < DATE_ADD(?, INTERVAL 6 MONTH)
    ");

    $stmt->execute([
        $themeId,
        $talkDate,
        $talkDate
    ]);

    return (int)$stmt->fetchColumn() === 0;
}

// function getAvailableThemes(
//     PDO $pdo,
//     string $talkDate
// ): array {

//     $stmt = $pdo->prepare("
//         SELECT t.id, t.theme_name
//         FROM themes t
//         WHERE t.is_active = 1
//         AND NOT EXISTS (
//             SELECT 1
//             FROM schedules s
//             WHERE s.theme_id = t.id
//               AND s.status = 'active'
//               AND s.talk_date > DATE_SUB(?, INTERVAL 6 MONTH)
//               AND s.talk_date < DATE_ADD(?, INTERVAL 6 MONTH)
//         )
//         ORDER BY t.theme_name ASC
//     ");

//     $stmt->execute([$talkDate, $talkDate]);

//     return $stmt->fetchAll();
// }



// function getAvailableThemes(
//     PDO $pdo,
//     string $talkDate
// ): array {

//     $stmt = $pdo->prepare("
//         SELECT t.id, t.theme_name
//         FROM themes t
//         WHERE t.is_active = 1
//         AND NOT EXISTS (
//             SELECT 1
//             FROM schedules s
//             WHERE s.theme_id = t.id
//               AND s.status = 'active'
//               AND s.talk_date > DATE_SUB(?, INTERVAL 6 MONTH)
//               AND s.talk_date < DATE_ADD(?, INTERVAL 6 MONTH)
//         )
//         ORDER BY
//             CAST(
//                 SUBSTRING_INDEX(t.theme_name, '.', 1)
//                 AS UNSIGNED
//             ) ASC,
//             t.theme_name ASC
//     ");

//     $stmt->execute([$talkDate, $talkDate]);

//     return $stmt->fetchAll();
//}

// another function view pa din sa dropdown pero naka disable : para alam ng user na napili na sa loob ng 6 months.

function getThemesForDate(
    PDO $pdo,
    string $talkDate
): array {

//return sa dropdown numeric order. 
    $stmt = $pdo->query("
     SELECT
        id,
        theme_name
    FROM themes
    WHERE is_active = 1
    ORDER BY
        CAST(
            SUBSTRING_INDEX(theme_name, '.', 1)
            AS UNSIGNED
        ) ASC,
        theme_name ASC
    ");

    $themes = $stmt->fetchAll();

    foreach ($themes as &$theme) {

        $theme['available'] = isThemeAvailable(
            $pdo,
            (int)$theme['id'],
            $talkDate
        );
    }

    return $themes;
}

function requireAdmin(): void {
    if (empty($_SESSION['is_admin'])) {
        http_response_code(403);
        exit('Unauthorized access.');
    }
}