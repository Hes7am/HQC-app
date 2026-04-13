<?php
// HQC Planner - Database Setup Script
// Run this once via command line: php setup_db.php
// Or use install.php via the browser for an easier setup

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bedrijfs_planner');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `bedrijfs_planner` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `bedrijfs_planner`");
    echo "✅ Database aangemaakt\n";

    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        username     VARCHAR(80)  NOT NULL UNIQUE,
        email        VARCHAR(180) NOT NULL UNIQUE,
        password     VARCHAR(255) NOT NULL,
        role         ENUM('admin','staff') NOT NULL DEFAULT 'staff',
        last_read_at DATETIME DEFAULT NULL,
        created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✅ Tabel 'users' aangemaakt\n";

    // Create tasks table - uses: status, reminder_at, is_self_task, completed_at
    $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        created_by    INT NOT NULL,
        title         VARCHAR(255) NOT NULL,
        description   TEXT,
        task_date     DATE NOT NULL,
        task_time     TIME NOT NULL,
        reminder_at   DATETIME DEFAULT NULL,
        reminder_sent TINYINT(1) DEFAULT 0,
        is_self_task  TINYINT(1) DEFAULT 0,
        status        ENUM('pending','done') DEFAULT 'pending',
        completed_at  DATETIME DEFAULT NULL,
        created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✅ Tabel 'tasks' aangemaakt\n";

    // Add missing columns to existing tasks table (safe to run multiple times)
    $alterCols = [
        "ALTER TABLE tasks ADD COLUMN is_self_task  TINYINT(1) DEFAULT 0",
        "ALTER TABLE tasks ADD COLUMN status        ENUM('pending','done') DEFAULT 'pending'",
        "ALTER TABLE tasks ADD COLUMN completed_at  DATETIME DEFAULT NULL",
        "ALTER TABLE tasks ADD COLUMN reminder_at   DATETIME DEFAULT NULL",
    ];
    foreach ($alterCols as $sql) {
        try { $pdo->exec($sql); } catch(Exception $e) { /* column already exists */ }
    }

    // Create task_recipients table
    $pdo->exec("CREATE TABLE IF NOT EXISTS task_recipients (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        task_id          INT NOT NULL,
        user_id          INT NOT NULL,
        reminder_sent    TINYINT(1) DEFAULT 0,
        reminder_sent_at DATETIME DEFAULT NULL,
        UNIQUE KEY uq_task_user (task_id, user_id),
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id)  ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✅ Tabel 'task_recipients' aangemaakt\n";

    // Create messages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        message    TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✅ Tabel 'messages' aangemaakt\n";

    // Indexes
    try { $pdo->exec("CREATE INDEX idx_tasks_date     ON tasks(task_date)"); }          catch(Exception $e) {}
    try { $pdo->exec("CREATE INDEX idx_tasks_reminder ON tasks(reminder_at, reminder_sent)"); } catch(Exception $e) {}
    try { $pdo->exec("CREATE INDEX idx_tasks_status   ON tasks(status)"); }              catch(Exception $e) {}

    // Create / update user accounts
    $users = [
        ['akkari',     'i.akkari@halaloffice.com',       'akkari20120',     'admin'],
        ['safwan',     'safwan@halalqualitycontrol.com', 'safwan20130',     'staff'],
        ['ghassan',    'ghassan@halaloffice.com',        'ghassan20140',    'staff'],
        ['nurita',     'nurita@halaloffice.com',         'nurita20150',     'staff'],
        ['a.alchaman', 'a.alchaman@halaloffice.com',     'a.alchaman20160', 'staff'],
        ['laila',      'laila@halaloffice.com',          'laila20170',      'staff'],
    ];

    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, role)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            email    = VALUES(email),
            password = VALUES(password),
            role     = VALUES(role)
    ");

    foreach ($users as $u) {
        $hash = password_hash($u[2], PASSWORD_BCRYPT);
        $stmt->execute([$u[0], $u[1], $hash, $u[3]]);
        $badge = $u[3] === 'admin' ? '👑 Admin' : '👤 Medewerker';
        echo "✅ Gebruiker '{$u[0]}' aangemaakt — {$badge}\n";
    }

    echo "\n✅ Database setup voltooid!\n";
    echo "Login: akkari / akkari20120 (Admin)\n";

} catch (PDOException $e) {
    die("❌ Fout: " . $e->getMessage() . "\n");
}
?>
