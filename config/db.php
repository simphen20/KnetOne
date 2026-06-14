<?php
/**
 * config/db.php
 * KnetOne - Secure Database Connection
 * FINAL SAFE VERSION (No redeclaration, corrected casing configuration)
 */

// Prevent multiple inclusions across dynamic components
if (defined('MMI_DB_LOADED')) {
    return;
}
define('MMI_DB_LOADED', true);

// ================= DATABASE CONFIG =================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'Knetone'); // Aligned casing with your MySQL instance name

// ================= CONNECTION =================
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verify runtime connection state
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Global engine context presets
$conn->set_charset("utf8mb4");
date_default_timezone_set('Africa/Kigali');

// ================= SAFE QUERY FUNCTION =================
if (!function_exists('secure_query')) {
    function secure_query($sql, $params = [], $types = null) {
        global $conn;

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("SQL Prepare Error: " . $conn->error);
        }

        // Dynamically auto-detect types if not explicitly passed
        if (!empty($params)) {
            if (!$types) {
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) {
                        $types .= 'i';
                    } elseif (is_float($param)) {
                        $types .= 'd';
                    } else {
                        $types .= 's';
                    }
                }
            }
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            die("SQL Execute Error: " . $stmt->error);
        }

        return $stmt;
    }
}

// ================= AUDIT LOGGING SERVICE =================
if (!function_exists('log_audit')) {
    function log_audit($user_id, $action, $table_name, $record_id, $old_values = null, $new_values = null) {
        global $conn;

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $sql = "INSERT INTO audit_log 
                (user_id, action, table_name, record_id, old_values, new_values, ip_address) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) return false;

        $old_json = $old_values ? json_encode($old_values) : null;
        $new_json = $new_values ? json_encode($new_values) : null;

        $stmt->bind_param("issssss",
            $user_id,
            $action,
            $table_name,
            $record_id,
            $old_json,
            $new_json,
            $ip
        );

        return $stmt->execute();
    }
}

// ================= SYSTEM METADATA CONFIGURATION =================
if (!function_exists('get_config')) {
    function get_config($key, $default = null) {
        global $conn;

        $stmt = $conn->prepare("SELECT config_value FROM system_config WHERE config_key = ?");

        if (!$stmt) return $default;

        $stmt->bind_param("s", $key);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc()['config_value'];
        }

        return $default;
    }
}

if (!function_exists('set_config')) {
    function set_config($key, $value, $description = '') {
        global $conn;

        $stmt = $conn->prepare("
            INSERT INTO system_config (config_key, config_value, description)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE config_value = ?, description = ?
        ");

        if (!$stmt) return false;

        $stmt->bind_param("sssss", $key, $value, $description, $value, $description);

        return $stmt->execute();
    }
}

// ================= FETCHING EXTRACTION LAYER =================
if (!function_exists('fetch_all')) {
    function fetch_all($stmt) {
        $result = $stmt->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}

if (!function_exists('fetch_one')) {
    function fetch_one($stmt) {
        $result = $stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    }
}

// ================= END OF FILE =================
?>