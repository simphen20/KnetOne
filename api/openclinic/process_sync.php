<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: text/html; charset=UTF-8");

// 1. Core Database Configuration (Points cleanly to your new 'Knetone' schema)
require_once '../../config/db.php'; 

// 2. OpenClinic Connection
$oc_conn = new mysqli('127.0.0.1', 'root', '', 'openclinic_dbo', 13306);
if ($oc_conn->connect_error) {
    die("<div style='color:red; font-family:sans-serif; padding:20px;'>❌ OpenClinic Connection Failed: " . $oc_conn->connect_error . "</div>");
}

// UI Styling Global Layout Variables
echo "<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; color: #333; margin: 40px; }
    .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); max-width: 1100px; margin: 0 auto; }
    h2 { color: #2c3e50; border-bottom: 2px solid #edf2f7; padding-bottom: 10px; margin-top: 0; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th { background-color: #f1f5f9; color: #475569; text-align: left; padding: 12px; font-weight: 600; border-bottom: 2px solid #cbd5e1; }
    td { padding: 12px; border-bottom: 1px solid #e2e8f0; color: #334155; }
    tr:hover { background-color: #f8fafc; }
    .btn { background: #10b981; color: white; padding: 12px 30px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 15px; transition: background 0.2s; }
    .btn:hover { background: #059669; }
    .console { background: #0f172a; color: #38bdf8; font-family: 'Courier New', Courier, monospace; padding: 20px; border-radius: 6px; overflow-y: auto; max-height: 400px; line-height: 1.6; }
    .badge { background: #e0f2fe; color: #0369a1; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
</style>";

echo "<div class='card'>";
echo "<h2>🏦 KnetOne Ledger ↔ OpenClinic Sync Engine</h2>";

$current_db = $conn->query("SELECT DATABASE()")->fetch_row()[0];
echo "<p style='color: #64748b; font-size: 14px; margin-bottom: 25px;'>Connected Ledger Database: <b>$current_db</b> | Origin: <b>openclinic_dbo</b></p>";

// --- STAGE 1: VISUAL PREVIEW CONTROL PANEL ---
if (!isset($_POST['confirm_sync'])) {
    
    $sql = "SELECT i.OC_PATIENTINVOICE_NUMBER, i.OC_PATIENTINVOICE_DATE, i.OC_PATIENTINVOICE_PATIENTUID, 
                   d.OC_DEBET_AMOUNT, d.OC_DEBET_INSURARAMOUNT, d.OC_DEBET_INSURANCEUID
            FROM oc_patientinvoices i
            INNER JOIN oc_debets d ON i.OC_PATIENTINVOICE_NUMBER = d.OC_DEBET_PATIENTINVOICEUID
            WHERE i.OC_PATIENTINVOICE_STATUS = 'open' 
            LIMIT 20";

    $result = $oc_conn->query($sql);

    if (!$result) {
        die("<p style='color:red;'>❌ SQL Query Error: " . $oc_conn->error . "</p>");
    }

    if ($result->num_rows > 0) {
        echo "<h3>📋 Invoices Pending Synchronization Pool (" . $result->num_rows . ")</h3>";
        echo "<table>
                <tr>
                    <th>Invoice Reference</th>
                    <th>Date</th>
                    <th>Patient Identification</th>
                    <th>Corporate Insurance Provider</th>
                    <th>Grand Total</th>
                    <th>Insurer Obligation</th>
                    <th>Patient Co-Pay</th>
                </tr>";

        while ($row = $result->fetch_assoc()) {
            $p_uid  = $row['OC_PATIENTINVOICE_PATIENTUID'];
            $ins_id = $row['OC_DEBET_INSURANCEUID'];
            $total  = (float)$row['OC_DEBET_AMOUNT'];
            $ins_a  = (float)$row['OC_DEBET_INSURARAMOUNT'];
            $pat_a  = $total - $ins_a;

            // ✅ SMART REAL NAME RESOLUTION FROM ADMIN TABLE
            $p_name = "Patient UID: $p_uid"; 
            $p_res  = $oc_conn->query("SELECT firstname, lastname FROM Admin WHERE personid = '$p_uid' LIMIT 1");
            if ($p_res && $p_data = $p_res->fetch_assoc()) {
                $p_name = trim(($p_data['firstname'] ?? '') . ' ' . ($p_data['lastname'] ?? ''));
            }

            // ✅ FIXED: DYNAMIC INSURANCE NAME EXTRACTION FOR PREVIEW
            $real_ins_name = "<span style='color:#94a3b8;'>Private Outpatient</span>";
            if (!empty($ins_id) && $ins_id != '0') {
                $ins_sql = "SELECT m.OC_INSURAR_NAME 
                            FROM oc_insurances i
                            INNER JOIN oc_insurars m ON i.OC_INSURANCE_INSURARUID = m.OC_INSURAR_OBJECTID 
                            WHERE i.OC_INSURANCE_OBJECTID = '$ins_id' 
                            LIMIT 1";
                $i_res = $oc_conn->query($ins_sql);
                if ($i_res && $i_data = $i_res->fetch_assoc()) {
                    $real_ins_name = "<b>" . htmlspecialchars($i_data['OC_INSURAR_NAME']) . "</b>";
                } else {
                    $real_ins_name = "<span style='color:#ef4444;'>Unmapped Plan ID: $ins_id</span>";
                }
            }

            echo "<tr>
                    <td><span class='badge'>{$row['OC_PATIENTINVOICE_NUMBER']}</span></td>
                    <td>{$row['OC_PATIENTINVOICE_DATE']}</td>
                    <td><b>$p_name</b></td>
                    <td>$real_ins_name</td>
                    <td>" . number_format($total) . " RWF</td>
                    <td style='color: #2563eb;'>" . number_format($ins_a) . " RWF</td>
                    <td style='color: #b45309;'>" . number_format($pat_a) . " RWF</td>
                  </tr>";
        }
        echo "</table><br>";
        
        echo "<form method='POST'>
                <input type='hidden' name='confirm_sync' value='1'>
                <button type='submit' class='btn'>🚀 Authorize and Post Transactions</button>
              </form>";
    } else {
        echo "<div style='text-align:center; padding: 40px; color:#64748b;'>";
        echo "<p style='font-size: 48px; margin:0;'>🎉</p>";
        echo "<p style='font-size: 18px; font-weight:600;'>System Synchronized</p>";
        echo "<p>No open billing records are currently awaiting data transmission.</p>";
        echo "</div>";
    }
} 

// --- STAGE 2: ATOMIC LEDGER PROCESSING UNIT ---
else {
    echo "<h3>⚡ Execution Console Output</h3>";
    echo "<div class='console'>";
    echo "[SYSTEM INITIATION] Beginning secure data transmission pipeline...<br><br>";

    $sql = "SELECT i.OC_PATIENTINVOICE_NUMBER, i.OC_PATIENTINVOICE_DATE, i.OC_PATIENTINVOICE_PATIENTUID, 
                   d.OC_DEBET_AMOUNT, d.OC_DEBET_INSURARAMOUNT, d.OC_DEBET_INSURANCEUID
            FROM oc_patientinvoices i
            INNER JOIN oc_debets d ON i.OC_PATIENTINVOICE_NUMBER = d.OC_DEBET_PATIENTINVOICEUID
            WHERE i.OC_PATIENTINVOICE_STATUS = 'open'";
            
    $result = $oc_conn->query($sql);
    $processed_count = 0;

    while ($row = $result->fetch_assoc()) {
        $inv_no    = $row['OC_PATIENTINVOICE_NUMBER'];
        $date      = $row['OC_PATIENTINVOICE_DATE'];
        $p_uid     = $row['OC_PATIENTINVOICE_PATIENTUID'];
        $ins_id    = $row['OC_DEBET_INSURANCEUID'];
        $total_amt = (float)$row['OC_DEBET_AMOUNT'];
        $ins_amt   = (float)$row['OC_DEBET_INSURARAMOUNT'];
        $pat_amt   = $total_amt - $ins_amt;

        // ✅ MATCHED RE-RESOLUTION FOR THE ACTUAL POSTING LOOP
        $p_name = "Patient $p_uid";
        $p_res = $oc_conn->query("SELECT firstname, lastname FROM Admin WHERE personid = '$p_uid' LIMIT 1");
        if ($p_res && $p_data = $p_res->fetch_assoc()) {
            $p_name = trim(($p_data['firstname'] ?? '') . ' ' . ($p_data['lastname'] ?? ''));
        }

        $conn->begin_transaction();
        try {
            // Uniqueness check running inside our transaction scope
            $dup_stmt = $conn->prepare("SELECT id FROM sales_invoices WHERE invoice_number = ? OR invoice_number = ?");
            $ins_check_no = "$inv_no-INS";
            $pat_check_no = "$inv_no-PAT";
            $dup_stmt->bind_param("ss", $ins_check_no, $pat_check_no);
            $dup_stmt->execute();
            if ($dup_stmt->get_result()->num_rows > 0) {
                throw new Exception("Duplicate Prevention: Entries already mapped to ledger profile.");
            }

            $patient_mid = syncMember($conn, "PAT-$p_uid", $p_name);
            
            if (empty($ins_id) || $ins_id == '0') {
                processEntry($conn, $inv_no, $date, $patient_mid, $total_amt, '16000', '40000', "Private Patient", $p_name);
            } else {
                // ✅ FIXED: DYNAMIC INSURANCE LOOKUP FOR MEMBER ATTRIBUTION
                $ins_sql = "SELECT m.OC_INSURAR_NAME 
                            FROM oc_insurances i
                            INNER JOIN oc_insurars m ON i.OC_INSURANCE_INSURARUID = m.OC_INSURAR_OBJECTID 
                            WHERE i.OC_INSURANCE_OBJECTID = '$ins_id' 
                            LIMIT 1";
                $i_res = $oc_conn->query($ins_sql);
                $i_name = ($i_res && $i_data = $i_res->fetch_assoc()) ? $i_data['OC_INSURAR_NAME'] : "Unmapped Insurer";
                
                $ins_mid = syncMember($conn, "INS-$ins_id", $i_name);

                if ($ins_amt > 0) {
                    processEntry($conn, "$inv_no-INS", $date, $ins_mid, $ins_amt, '16100', '41000', "Insurance Portion", $i_name);
                }
                if ($pat_amt > 0) {
                    processEntry($conn, "$inv_no-PAT", $date, $patient_mid, $pat_amt, '16110', '41100', "Patient Co-pay", $p_name);
                }
            }

            // Close invoice status in source OpenClinic framework
            $update_stmt = $oc_conn->prepare("UPDATE oc_patientinvoices SET OC_PATIENTINVOICE_STATUS = 'closed' WHERE OC_PATIENTINVOICE_NUMBER = ?");
            $update_stmt->bind_param("s", $inv_no);
            if (!$update_stmt->execute()) {
                throw new Exception("EMR Closure Update Blocked: " . $update_stmt->error);
            }

            $conn->commit();
            echo "<span style='color: #4ade80;'>✔ Success:</span> Balanced allocations written for transaction tracking group [<b>$inv_no</b>] ($p_name)<br>";
            $processed_count++;

        } catch (Exception $e) {
            $conn->rollback();
            echo "<span style='color: #f87171;'>❌ Aborted:</span> System isolation rollback executed for sequence [$inv_no] -> " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<br><hr style='border-color: #334155;'>";
    echo "[PROCESS COMPLETED] Target sequence cycles wrapped. Total records matched: <b>$processed_count</b><br><br>";
    echo "<a href='?' style='color: #38bdf8; text-decoration: none; font-weight: bold;'>← Return to Execution Dashboard</a>";
    echo "</div>";
}

echo "</div>"; 

// --- CORE UTILITY TRANSLATION SUB-ROUTINES ---

function processEntry($db, $inv_no, $date, $mid, $amt, $debit_gl, $credit_gl, $label, $fname) {
    $desc = "$label for $fname";

    $insI = $db->prepare("INSERT INTO sales_invoices (invoice_number, invoice_date, member_id, amount, grand_total, balance_due, invoice_status, description, created_by) VALUES (?, ?, ?, ?, ?, ?, 'Unpaid', ?, 1)");
    $insI->bind_param("ssiddds", $inv_no, $date, $mid, $amt, $amt, $amt, $desc);
    if (!$insI->execute()) {
        throw new Exception("Sales Ledger Matrix Registry Exception: " . $insI->error);
    }

    $journal_sql = "INSERT INTO journal_entries (transaction_date, account_code, gl_code, account_name, debit, credit, reference, transaction_type, description, member_id, full_name) VALUES (?, ?, ?, ?, ?, ?, ?, 'Sales', ?, ?, ?)";
    $zero = 0;

    // Balancing Side A: Asset Debit allocation
    $stmtD = $db->prepare($journal_sql);
    $descD = "Debit Allocation: $label ($inv_no)";
    $stmtD->bind_param("ssssddssis", $date, $debit_gl, $debit_gl, $label, $amt, $zero, $inv_no, $descD, $mid, $fname);
    if (!$stmtD->execute()) {
        throw new Exception("General Ledger Component Balanced Debit Exception: " . $stmtD->error);
    }

    // Balancing Side B: Revenue Credit allocation
    $stmtC = $db->prepare($journal_sql);
    $descC = "Credit Allocation: $label ($inv_no)";
    $stmtC->bind_param("ssssddssis", $date, $credit_gl, $credit_gl, $label, $zero, $amt, $inv_no, $descC, $mid, $fname);
    if (!$stmtC->execute()) {
        throw new Exception("General Ledger Component Balanced Credit Exception: " . $stmtC->error);
    }
}

function syncMember($db, $num, $name) {
    $stmt = $db->prepare("SELECT id FROM members_clients WHERE member_number = ?");
    $stmt->bind_param("s", $num);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        return $row['id'];
    }

    $ins = $db->prepare("INSERT INTO members_clients (member_number, full_name, contribution_balance) VALUES (?, ?, 0)");
    $ins->bind_param("ss", $num, $name);
    if (!$ins->execute()) {
        throw new Exception("Client Profile Creation Exception: " . $ins->error);
    }
    return $db->insert_id;
}

$oc_conn->close();
?>