<?php
// modules/gl/get_journal_preview.php

require_once '../../config/db.php';

header('Content-Type: application/json');

// optional: safe debug switch
$debug = true;

function respond($arr) {
    echo json_encode($arr);
    exit;
}

$ref = trim($_GET['ref'] ?? '');

if ($ref == '') {
    respond([
        'success' => false,
        'message' => 'Journal reference is required'
    ]);
}

/*
|--------------------------------------------------------------------------
| FETCH JOURNAL HEADER
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        id,
        journal_reference,
        journal_date,
        description,
        status
    FROM journals
    WHERE journal_reference = ?
");

if (!$stmt) {
    respond([
        'success' => false,
        'message' => 'SQL prepare failed: ' . $conn->error
    ]);
}

$stmt->bind_param("s", $ref);
$stmt->execute();
$journal = $stmt->get_result()->fetch_assoc();

if (!$journal) {
    respond([
        'success' => false,
        'message' => 'Journal not found for reference: ' . $ref
    ]);
}

/*
|--------------------------------------------------------------------------
| FETCH JOURNAL LINES
|--------------------------------------------------------------------------
*/
$stmt2 = $conn->prepare("
    SELECT 
        account_name,
        debit,
        credit
    FROM journal_lines
    WHERE journal_id = ?
");

if (!$stmt2) {
    respond([
        'success' => false,
        'message' => 'Line SQL error: ' . $conn->error
    ]);
}

$stmt2->bind_param("i", $journal['id']);
$stmt2->execute();
$res = $stmt2->get_result();

$lines = [];
while ($row = $res->fetch_assoc()) {
    $lines[] = $row;
}

/*
|--------------------------------------------------------------------------
| RETURN RESPONSE
|--------------------------------------------------------------------------
*/
respond([
    'success' => true,
    'journal' => $journal,
    'lines' => $lines
]);