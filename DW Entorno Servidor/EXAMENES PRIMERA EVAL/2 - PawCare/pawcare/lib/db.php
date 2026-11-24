<?php
// Conexión SQLite y ayudas de consulta (siempre con sentencias preparadas)
function db(): SQLite3 {
    static $db = null;
    if ($db) return $db;
    $nuevo = !file_exists(DB_FILE);
    $db = new SQLite3(DB_FILE);
    $db->enableExceptions(true);
    $db->busyTimeout(3000);
    $db->exec('PRAGMA foreign_keys=ON');
    if ($nuevo) {                       // primera ejecución: crea esquema y datos de demostración
        require_once __DIR__ . '/../bd/semilla.php';
        try { sembrar($db); } catch (Throwable $e) { $db->close(); @unlink(DB_FILE); throw $e; }
    }
    return $db;
}
function preparar(string $sql, array $p): SQLite3Stmt {
    $st = db()->prepare($sql);
    foreach ($p as $k => $v) {
        $t = is_int($v) ? SQLITE3_INTEGER : (is_float($v) ? SQLITE3_FLOAT : (is_null($v) ? SQLITE3_NULL : SQLITE3_TEXT));
        $st->bindValue(is_int($k) ? $k + 1 : ':' . ltrim($k, ':'), $v, $t);
    }
    return $st;
}
function consulta(string $sql, array $p = []): array {
    $r = preparar($sql, $p)->execute(); $out = [];
    while ($f = $r->fetchArray(SQLITE3_ASSOC)) $out[] = $f;
    return $out;
}
function una(string $sql, array $p = []): ?array { return consulta($sql, $p)[0] ?? null; }
function escalar(string $sql, array $p = []) { $f = una($sql, $p); return $f ? array_values($f)[0] : null; }
function ejecutar(string $sql, array $p = []): void { preparar($sql, $p)->execute(); }
