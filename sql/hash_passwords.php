<?php
/**
 * sql/hash_passwords.php
 * One-time migration: converts plain-text passwords in the User table
 * into secure bcrypt hashes using PHP's password_hash().
 *
 * Run from the shell only:  php sql/hash_passwords.php
 * Safe to run more than once: passwords that are already hashed are skipped.
 * Must also be run once on the shared teemudash database when deploying.
 */

// Refuse to run from a web browser
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/db.php';

$users   = db_select("SELECT UserID, Password FROM `User`");
$hashed  = 0;
$skipped = 0;

foreach ($users as $u) {
    $pw = $u['Password'];

    // Skip empty passwords and ones that are already hashes
    if ($pw === null || $pw === '' || password_get_info($pw)['algo'] !== null) {
        $skipped++;
        continue;
    }

    db_execute("UPDATE `User` SET Password = ? WHERE UserID = ?",
               [password_hash($pw, PASSWORD_DEFAULT), $u['UserID']]);
    $hashed++;
}

echo "Hashed: $hashed, skipped: $skipped\n";
