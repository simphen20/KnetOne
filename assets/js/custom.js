// assets/js/custom.js - MMI Live Features
$(document).ready(function() {

    // Live Debit = Credit check (Double-Entry)
    function checkDoubleEntry() {
        let totalDebit = 0, totalCredit = 0;
        $('.debit-input').each(function() { totalDebit += parseFloat($(this).val()) || 0; });
        $('.credit-input').each(function() { totalCredit += parseFloat($(this).val()) || 0; });
        
        if (Math.abs(totalDebit - totalCredit) < 0.01) {
            $('#balance-status').html('<span class="text-success">✓ Balanced (Double-Entry OK)</span>');
            $('#post-btn').prop('disabled', false);
        } else {
            $('#balance-status').html('<span class="text-danger">✗ Debit ≠ Credit</span>');
            $('#post-btn').prop('disabled', true);
        }
    }
    $('.debit-input, .credit-input').on('input', checkDoubleEntry);

    // Auto Depreciation Calculator (Asset Schedule)
    $('#period-select').change(function() {
        let period = $(this).val();
        $.post('modules/assets/auto_depreciation.php', {period: period}, function(data) {
            $('#asset-schedule-body').html(data);
        });
    });

    // Beautiful Carousel Auto-slide (Dashboard)
    $('.carousel').carousel({ interval: 4000 });

    // Email Alert Toast (after transaction)
    function showEmailAlert(msg) {
        $('#toast-email').toast('show');
        $('#toast-body').text(msg);
    }

    // One-click Backup Button (future hook)
    $('#backup-btn').click(function() {
        $.get('admin/backup.php', function(res) {
            alert('✅ Backup completed! File: ' + res.file);
        });
    });
});