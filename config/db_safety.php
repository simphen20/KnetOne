<?php

/*
|--------------------------------------------------------------------------
| SAFE DATABASE LAYER (ANTI-FATAL ERROR ENGINE)
|--------------------------------------------------------------------------
| - Checks table existence before query
| - Prevents system crashes
| - Logs missing tables automatically
*/

function tableExists($conn, $table){

    $stmt = $conn->prepare("SHOW TABLES LIKE ?");
    $stmt->bind_param("s", $table);
    $stmt->execute();

    $result = $stmt->get_result();

    return ($result && $result->num_rows > 0);
}

/*
|--------------------------------------------------------------------------
| SAFE QUERY WRAPPER
|--------------------------------------------------------------------------
*/
function safeQuery($conn, $sql, $tableName = null){

    if ($tableName && !tableExists($conn, $tableName)) {

        // log missing table
        error_log("MISSING TABLE: " . $tableName);

        return false;
    }

    $result = $conn->query($sql);

    if (!$result) {
        error_log("SQL ERROR: " . $conn->error);
        return false;
    }

    return $result;
}

/*
|--------------------------------------------------------------------------
| SAFE COUNT HELPER
|--------------------------------------------------------------------------
*/
function safeCount($conn, $table){

    if (!tableExists($conn, $table)) {
        return 0;
    }

    $res = $conn->query("SELECT COUNT(*) FROM `$table`");

    if ($res && $row = $res->fetch_row()) {
        return $row[0];
    }

    return 0;
}
?>