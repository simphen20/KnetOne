<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

if (!has_permission('all')) {
    die("Access Denied");
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <h3 class="fw-bold mb-4">
            <i class="fas fa-shield-alt text-primary me-2"></i>
            Authority Levels & Permissions
        </h3>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="bg-dark text-white">
                            <tr>
                                <th class="ps-4">Role Name</th>
                                <th class="text-center">Authority Level</th>
                                <th>Permissions</th>
                                <th>Description</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php
                        $result = $conn->query("
                            SELECT *
                            FROM roles
                            ORDER BY approval_level DESC
                        ");

                        while ($row = $result->fetch_assoc()):

                            // SAFE permission decoding (prevents crashes)
                            $perms = [];

                            if (!empty($row['permissions'])) {
                                $decoded = json_decode($row['permissions'], true);

                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $perms = is_array($decoded) ? $decoded : [$decoded];
                                } else {
                                    $perms = [$row['permissions']];
                                }
                            }
                        ?>

                        <tr>

                            <!-- ROLE NAME -->
                            <td class="ps-4">
                                <span class="fw-bold text-dark">
                                    <?= strtoupper(htmlspecialchars($row['role_name'])) ?>
                                </span>
                            </td>

                            <!-- LEVEL -->
                            <td class="text-center">
                                <span class="badge rounded-pill bg-primary px-3">
                                    Level <?= (int)$row['approval_level'] ?>
                                </span>
                            </td>

                            <!-- PERMISSIONS -->
                            <td>
                                <?php if (!empty($perms)): ?>
                                    <?php foreach ($perms as $p): ?>
                                        <span class="badge bg-light text-dark border me-1 small fw-normal">
                                            <?= htmlspecialchars($p) ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted small">No permissions assigned</span>
                                <?php endif; ?>
                            </td>

                            <!-- DESCRIPTION -->
                            <td class="text-muted small">
                                <?= htmlspecialchars($row['description'] ?? '—') ?>
                            </td>

                        </tr>

                        <?php endwhile; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

        <!-- FUTURE EXTENSION NOTE -->
        <div class="alert alert-info mt-3 small">
            <b>System Note:</b> Role permissions will be extended to module-level access control (HR, Payroll, Finance, etc.) in next update.
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>