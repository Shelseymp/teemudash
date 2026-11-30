<?php
/**
 * includes/db.php
 * Opens one MariaDB connection per page request and provides helper
 * functions for running queries, views, and stored procedures.
 *
 * Credentials are read from ~/teemudash_db.ini in the home folder of the
 * Artemis account that owns this file:
 *   - personal account (mpangilinan) -> personal database
 *   - group account (teemudash)      -> shared teemudash database
 * That file lives outside public_html and is never committed to git.
 */

// Make every database error throw an exception we can catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/** Returns the single shared connection, opening it the first time. */
function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $home = posix_getpwuid(fileowner(__FILE__))['dir'];
        $ini  = $home . '/teemudash_db.ini';
        if (!is_readable($ini)) {
            http_response_code(500);
            exit('Database settings file not found.');
        }
        $cfg  = parse_ini_file($ini, true, INI_SCANNER_RAW)['database'];
        $conn = new mysqli($cfg['host'], $cfg['user'], $cfg['password'], $cfg['name']);
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

/**
 * SELECT rows from a table or view. Use ? for every user-supplied value.
 * Example: db_select("SELECT * FROM OrderSummary WHERE CustomerName = ?", [$name]);
 */
function db_select(string $sql, array $params = []): array {
    return db()->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
}

/**
 * INSERT / UPDATE / DELETE. Returns the number of rows changed.
 * Example: db_execute("UPDATE MenuItem SET Price = ? WHERE MenuItemID = ?", [$p, $id]);
 */
function db_execute(string $sql, array $params = []): int {
    db()->execute_query($sql, $params);
    return db()->affected_rows;
}

/**
 * CALL a stored procedure. Returns an array of result sets, because a
 * procedure can return more than one (RestaurantSalesReport returns two).
 * Example: [$topItem, $avg] = db_call("CALL RestaurantSalesReport(?)", [$rid]);
 */
function db_call(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params ?: null);
    $sets = [];
    do {
        if ($res = $stmt->get_result()) {
            $sets[] = $res->fetch_all(MYSQLI_ASSOC);
            $res->free();
        }
    } while ($stmt->more_results() && $stmt->next_result());
    $stmt->close();
    return $sets;
}

/**
 * Turns a database error into a message that is safe to show users.
 * SIGNAL errors from our procedures/triggers (SQLSTATE 45000) are shown
 * as-is, since we wrote those messages ourselves.
 */
function db_friendly_error(mysqli_sql_exception $e): string {
    if ($e->getSqlState() === '45000') {
        return $e->getMessage();
    }
    switch ($e->getCode()) {
        case 1062: return 'That value is already in use (for example, the email is already registered).';
        case 1451: return 'This record is still used by other records, so it cannot be deleted.';
        case 1452: return 'That refers to something that does not exist.';
        default:   return 'Something went wrong with the database. Please try again.';
    }
}
