<?php
declare(strict_types=1);

$dsn = getenv('CTG_MARIADB_DSN') ?: '';
$user = getenv('CTG_MARIADB_USER') ?: '';
$password = getenv('CTG_MARIADB_PASSWORD') ?: '';
if ($dsn === '') {
    fwrite(STDERR, "CTG_MARIADB_DSN is required.\n");
    exit(2);
}

$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$requiredTables = [
    'users', 'clients', 'roles', 'permissions', 'user_roles', 'role_permissions',
    'project_requests', 'projects', 'tasks', 'conversations',
    'conversation_participants', 'messages', 'message_attachments',
    'password_reset_tokens', 'activity_logs',
];
$checkTable = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
);
foreach ($requiredTables as $table) {
    $checkTable->execute([$table]);
    if ((int) $checkTable->fetchColumn() !== 1) {
        throw new RuntimeException('Required table is missing: ' . $table);
    }
}

$checkColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
);
foreach ([['users', 'session_version'], ['clients', 'user_id']] as [$table, $column]) {
    $checkColumn->execute([$table, $column]);
    if ((int) $checkColumn->fetchColumn() !== 1) {
        throw new RuntimeException('Migration column is missing: ' . $table . '.' . $column);
    }
}

$engineCheck = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','clients','projects','project_requests','tasks','conversations','messages')
       AND ENGINE <> 'InnoDB'"
);
if ((int) $engineCheck->fetchColumn() !== 0) {
    throw new RuntimeException('A transactional application table is not InnoDB.');
}

$foreignKeyCheck = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND CONSTRAINT_NAME='fk_clients_user'"
);
$foreignKeyCheck->execute();
if ((int) $foreignKeyCheck->fetchColumn() !== 1) {
    throw new RuntimeException('Client-user foreign key migration was not applied.');
}

$pdo->beginTransaction();
try {
    $probe = $pdo->prepare('INSERT INTO clients (user_id,name) VALUES (?,?)');
    $probe->execute([PHP_INT_MAX, '__ctg_fk_probe__']);
    $pdo->rollBack();
    throw new RuntimeException('Client-user foreign key did not reject an orphan user id.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
}

echo "MariaDB 10.4 schema, migrations, InnoDB engines and client-user FK verified.\n";
