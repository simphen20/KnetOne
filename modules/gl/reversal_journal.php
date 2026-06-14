<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

if (!has_permission('gl_post')) {
    die("Access Denied");
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4">
<div class="container-fluid">

<h3 class="text-danger fw-bold mb-4">
    <i class="fas fa-undo me-2"></i>Journal Reversal
</h3>

<!-- SEARCH BOX -->
<div class="card shadow-sm p-4 mb-4">
    <div class="row">
        <div class="col-md-6">
            <label class="fw-bold">Journal Reference</label>
            <input type="text" id="journal_reference" class="form-control" placeholder="e.g. JR-2026-0001">
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <button type="button" class="btn btn-primary w-100" onclick="loadJournal()">
                <i class="fas fa-search me-2"></i>Search Journal
            </button>
        </div>
    </div>
</div>

<!-- PREVIEW -->
<div id="previewBox" class="card shadow-sm p-4 d-none">

    <h5 class="text-primary mb-3">Journal Preview</h5>

    <div class="row mb-2">
        <div class="col-md-4"><b>Reference:</b> <span id="refView"></span></div>
        <div class="col-md-4"><b>Date:</b> <span id="dateView"></span></div>
        <div class="col-md-4"><b>Status:</b> <span id="statusView"></span></div>
    </div>

    <div class="mb-3">
        <b>Description:</b>
        <div id="descView" class="p-2 bg-light border rounded"></div>
    </div>

    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>Account</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Credit</th>
            </tr>
        </thead>
        <tbody id="linesView"></tbody>
    </table>

    <hr>

    <!-- REVERSAL FORM -->
    <form method="POST" action="process_reversal.php"
          onsubmit="return confirm('Are you sure you want to reverse this journal?');">

        <input type="hidden" name="journal_reference" id="hidden_ref">

        <div class="mb-3">
            <label class="fw-bold">Reversal Narration</label>
            <textarea name="narration" class="form-control" required
                      placeholder="Explain why this journal is being reversed..."></textarea>
        </div>

        <button class="btn btn-danger btn-lg">
            <i class="fas fa-undo me-2"></i>Post Reversal
        </button>
    </form>

</div>

</div>
</div>

<script>
async function loadJournal() {

    let ref = document.getElementById('journal_reference').value.trim();

    if (!ref) {
        alert("Enter Journal Reference");
        return;
    }

    try {
        const res = await fetch(`get_journal_preview.php?ref=${encodeURIComponent(ref)}`);
        const data = await res.json();

        if (!data.success) {
            alert(data.message);
            return;
        }

        document.getElementById('previewBox').classList.remove('d-none');

        document.getElementById('refView').innerText = data.journal.journal_reference;
        document.getElementById('dateView').innerText = data.journal.journal_date;
        document.getElementById('statusView').innerText = data.journal.status;
        document.getElementById('descView').innerText = data.journal.description;
        document.getElementById('hidden_ref').value = data.journal.journal_reference;

        let html = '';

        data.lines.forEach(l => {
            html += `
                <tr>
                    <td>${l.account_name}</td>
                    <td class="text-end">${parseFloat(l.debit || 0).toLocaleString()}</td>
                    <td class="text-end">${parseFloat(l.credit || 0).toLocaleString()}</td>
                </tr>
            `;
        });

        document.getElementById('linesView').innerHTML = html;

    } catch (e) {
        console.error(e);
        alert("Error loading journal");
    }
}
</script>

<?php include '../../includes/footer.php'; ?>