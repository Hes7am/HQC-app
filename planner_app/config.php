<?php
// ============================================================
// DATABASE CONFIGURATIE — pas deze gegevens aan voor jouw server
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bedrijfs_planner');

// ============================================================
// SMTP CONFIGURATIE (voor herinneringen via email)
// Pas aan naar jouw eigen SMTP server
// ============================================================
define('SMTP_HOST',      'smtp.mail.yahoo.com');
define('SMTP_PORT',      587);
define('SMTP_USER',      'hesham_20130@yahoo.com');
define('SMTP_PASS',      'gwpahmyrayafflql');
define('SMTP_FROM',      'hesham_20130@yahoo.com');
define('SMTP_FROM_NAME', 'HQC Planner');
define('SMTP_SECURE',    'tls');

// ============================================================
// AUTO-SETUP: Database + tabellen + gebruikers automatisch aanmaken
// Dit draait alleen als de database of tabellen nog niet bestaan
// ============================================================
function autoSetupDatabase(): PDO {
    try {
        // Verbind eerst ZONDER database naam
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        // Database aanmaken als die niet bestaat
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . DB_NAME . "`");

        // ── Tabel: users ──────────────────────────────────────────────
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            username     VARCHAR(80)  NOT NULL UNIQUE,
            email        VARCHAR(180) NOT NULL,
            password     VARCHAR(255) NOT NULL,
            role         ENUM('admin','staff') NOT NULL DEFAULT 'staff',
            last_read_at DATETIME DEFAULT NULL,
            created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // ── Tabel: tasks ──────────────────────────────────────────────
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

        // ── Tabel: task_recipients ────────────────────────────────────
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

        // ── Tabel: messages ───────────────────────────────────────────
        $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            user_id    INT NOT NULL,
            message    TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // ── Bestaande database bijwerken: ontbrekende kolommen toevoegen ──
        // (veilig om meerdere keren te draaien — fouten worden genegeerd)
        $alterCols = [
            "ALTER TABLE tasks ADD COLUMN is_self_task  TINYINT(1) DEFAULT 0",
            "ALTER TABLE tasks ADD COLUMN status        ENUM('pending','done') DEFAULT 'pending'",
            "ALTER TABLE tasks ADD COLUMN completed_at  DATETIME DEFAULT NULL",
            "ALTER TABLE tasks ADD COLUMN reminder_at   DATETIME DEFAULT NULL",
            "ALTER TABLE tasks ADD COLUMN reminder_sent TINYINT(1) DEFAULT 0",
        ];
        foreach ($alterCols as $sql) {
            try { $pdo->exec($sql); } catch (Exception $e) { /* kolom bestaat al */ }
        }

        // Indexes aanmaken
        try { $pdo->exec("CREATE INDEX idx_tasks_date     ON tasks(task_date)"); }          catch(Exception $e) {}
        try { $pdo->exec("CREATE INDEX idx_tasks_reminder ON tasks(reminder_at, reminder_sent)"); } catch(Exception $e) {}

        // Zorg dat eventuele oude 'assigned_to' kolom veilig is ingesteld
        // (sommige installaties gebruikten deze kolom; geef NULL als default om FK-fouten te voorkomen)
        try { $pdo->exec("ALTER TABLE tasks ADD COLUMN assigned_to INT DEFAULT NULL"); } catch(Exception $e) {}
        try { $pdo->exec("UPDATE tasks SET assigned_to = NULL WHERE assigned_to = 0"); } catch(Exception $e) {}
        try { $pdo->exec("ALTER TABLE tasks MODIFY COLUMN assigned_to INT DEFAULT NULL"); } catch(Exception $e) {}
        try {
            $pdo->exec("ALTER TABLE tasks ADD CONSTRAINT fk_tasks_assigned_to FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE");
        } catch(Exception $e) { /* constraint kan al bestaan of DB ondersteunt andere naam */ }

        // ── Gebruikers aanmaken ───────────────────────────────────────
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
        }

        return $pdo;

    } catch (PDOException $e) {
        die('<div style="font-family:sans-serif;padding:40px;background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;max-width:600px;margin:40px auto;">
            <h2 style="color:#dc2626;margin:0 0 12px;">❌ Database Verbinding Mislukt</h2>
            <p style="color:#7f1d1d;margin:0 0 8px;">Controleer de database instellingen in <strong>config.php</strong></p>
            <p style="color:#991b1b;font-size:13px;background:#fff;padding:10px;border-radius:4px;font-family:monospace;">' . htmlspecialchars($e->getMessage()) . '</p>
            <p style="color:#7f1d1d;font-size:13px;margin-top:12px;">
                Zorg dat MySQL actief is en de gebruiker <strong>' . DB_USER . '</strong> toegang heeft.
            </p>
        </div>');
    }
}

// ============================================================
// DATABASE VERBINDING (met auto-setup)
// ============================================================
$pdo = autoSetupDatabase();

// ============================================================
// SESSION
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inactiviteits-timeout: 30 minuten (1800 seconden)
$inactiveTimeout = 30 * 60; // seconds
// Alleen toepassen als gebruiker is ingelogd
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > $inactiveTimeout) {
        session_unset();
        session_destroy();
        // Start een nieuwe sessie om een korte flag via GET te tonen
        session_start();
        header('Location: login.php?timeout=1');
        exit;
    }
    // Update last activity timestamp
    $_SESSION['last_activity'] = time();
}

// ============================================================
// HELPER FUNCTIES
// ============================================================
function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function writeLog(string $message, string $level = 'INFO'): void {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/reminder_' . date('Y-m-d') . '.log';
    @file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] [{$level}] {$message}\n", FILE_APPEND | LOCK_EX);
}
?>
