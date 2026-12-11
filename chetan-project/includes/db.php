<?php
// includes/db.php
require_once 'config.php';

function connectDatabase() {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        // If connection was refused (code 2002) and local portable MariaDB is bundled, auto-start it!
        if ($e->getCode() == 2002 || strpos($e->getMessage(), '2002') !== false || strpos($e->getMessage(), 'refused') !== false) {
            $mysqld = realpath(__DIR__ . '/../mysql/bin/mysqld.exe');
            $dataDir = realpath(__DIR__ . '/../mysql/data');
            if ($mysqld && file_exists($mysqld) && $dataDir && is_dir($dataDir)) {
                $cmd = 'start /b "" "' . $mysqld . '" --port=' . DB_PORT . ' --datadir="' . $dataDir . '" --console';
                @pclose(@popen($cmd, "r"));
                sleep(2);
                try {
                    $pdo = new PDO($dsn, DB_USER, DB_PASS);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                    return $pdo;
                } catch (PDOException $e2) {
                    throw $e2;
                }
            }
        }
        throw $e;
    }
}

try {
    $pdo = connectDatabase();
} catch(PDOException $e) {
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed. Please ensure MySQL/MariaDB server is running.']);
        exit;
    }
    die("<div style='font-family:sans-serif;max-width:650px;margin:50px auto;padding:25px;border:1px solid #f5c6cb;border-radius:10px;background:#f8d7da;color:#721c24;box-shadow:0 4px 12px rgba(0,0,0,0.1);'>
        <h3 style='margin-top:0;'>⚠️ Database Connection Error (Port " . htmlspecialchars(DB_PORT) . ")</h3>
        <p><strong>SQLSTATE[2002]:</strong> The database server is currently stopped or unreachable.</p>
        <p><strong>How to solve:</strong></p>
        <ol style='padding-left:20px;line-height:1.6;'>
            <li>Double-click <code>Start Campus AI.bat</code> in the project folder to start both PHP & MariaDB automatically.</li>
            <li>Or start the bundled database manually: <code>mysql\\bin\\mysqld.exe --port=" . htmlspecialchars(DB_PORT) . " --datadir=mysql\\data --console</code></li>
        </ol>
        <small style='color:#666;'>Technical details: " . htmlspecialchars($e->getMessage()) . "</small>
    </div>");
}

/**
 * Ensures chat_sessions and chat_messages match the columns expected by the chatbot and analytics.
 */
function ensureChatSchema(PDO $pdo) {
    static $checked = false;
    if ($checked) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `chat_sessions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `session_token` VARCHAR(255) NULL UNIQUE,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $sessionCols = $pdo->query("SHOW COLUMNS FROM `chat_sessions`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('session_token', $sessionCols, true)) {
        $pdo->exec("ALTER TABLE `chat_sessions` ADD COLUMN `session_token` VARCHAR(255) NULL UNIQUE AFTER `user_id`");
        $pdo->exec("UPDATE `chat_sessions` SET `session_token` = CONCAT('legacy_', `id`, '_', UNIX_TIMESTAMP()) WHERE `session_token` IS NULL");
    }
    if (!in_array('created_at', $sessionCols, true)) {
        $pdo->exec("ALTER TABLE `chat_sessions` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
        if (in_array('started_at', $sessionCols, true)) {
            $pdo->exec("UPDATE `chat_sessions` SET `created_at` = `started_at`");
        }
    }
    if (!in_array('updated_at', $sessionCols, true)) {
        $pdo->exec("ALTER TABLE `chat_sessions` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        if (in_array('started_at', $sessionCols, true)) {
            $pdo->exec("UPDATE `chat_sessions` SET `updated_at` = `started_at`");
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `chat_messages` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `session_id` INT NOT NULL,
            `role` ENUM('user', 'assistant') NOT NULL,
            `content` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `feedback` TINYINT DEFAULT 0,
            `latency_ms` INT DEFAULT NULL,
            FOREIGN KEY (`session_id`) REFERENCES `chat_sessions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $msgCols = $pdo->query("SHOW COLUMNS FROM `chat_messages`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('content', $msgCols, true)) {
        if (in_array('message', $msgCols, true)) {
            $pdo->exec("ALTER TABLE `chat_messages` CHANGE COLUMN `message` `content` TEXT NOT NULL");
        } else {
            $pdo->exec("ALTER TABLE `chat_messages` ADD COLUMN `content` TEXT NOT NULL AFTER `role`");
        }
    }
    if (!in_array('feedback', $msgCols, true)) {
        $pdo->exec("ALTER TABLE `chat_messages` ADD COLUMN `feedback` TINYINT DEFAULT 0");
    }
    if (!in_array('latency_ms', $msgCols, true)) {
        $pdo->exec("ALTER TABLE `chat_messages` ADD COLUMN `latency_ms` INT DEFAULT NULL");
    }

    $tokenCol = $pdo->query("SHOW FULL COLUMNS FROM `chat_sessions` LIKE 'session_token'")->fetch();
    if ($tokenCol && stripos($tokenCol['Collation'] ?? '', 'utf8mb4') === false) {
        $pdo->exec("ALTER TABLE `chat_sessions` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    $contentCol = $pdo->query("SHOW FULL COLUMNS FROM `chat_messages` LIKE 'content'")->fetch();
    if ($contentCol && stripos($contentCol['Collation'] ?? '', 'utf8mb4') === false) {
        $pdo->exec("ALTER TABLE `chat_messages` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    $checked = true;
}
