<?php
require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/csrf.php';
require_once __DIR__ . '/../php/mailer.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_form()) {
        $flash = ['type' => 'error', 'msg' => 'Invalid form token. Please refresh and try again.'];
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $name       = trim($_POST['name'] ?? '');
            $email      = trim($_POST['email'] ?? '');
            $phone      = trim($_POST['phone'] ?? '');
            $employeeId = trim($_POST['employee_id'] ?? '');

            if ($name === '' || $email === '' || $employeeId === '') {
                $flash = ['type' => 'error', 'msg' => 'Please fill in name, email, and employee ID.'];
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $flash = ['type' => 'error', 'msg' => 'Invalid email format.'];
            } else {
                try {
                    $dummyHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                    $token     = bin2hex(random_bytes(32));
                    $expires   = date('Y-m-d H:i:s', time() + 86400);

                    $stmt = $pdo->prepare("
                        INSERT INTO salespersons
                            (name, email, phone, employee_id, password, is_active,
                             invite_token, invite_expires_at)
                        VALUES (?, ?, ?, ?, ?, 0, ?, ?)
                    ");
                    $stmt->execute([
                        $name, $email, $phone, $employeeId, $dummyHash, $token, $expires
                    ]);

                    $sent = send_sales_invitation_email($email, $name, $employeeId, $token);

                    if ($sent) {
                        $flash = ['type' => 'success',
                            'msg' => 'Sales account created. Invitation email sent to <strong>'
                                . htmlspecialchars($email)
                                . '</strong>. The employee can click the link to set a password and activate the account.'];
                    } else {
                        $flash = ['type' => 'error',
                            'msg' => 'Account created, but failed to send invitation email. Please check SMTP settings or click "Resend Invite" in the list.'];
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        $flash = ['type' => 'error', 'msg' => 'Email or employee ID already exists.'];
                    } else {
                        error_log('[Admin create sales] ' . $e->getMessage());
                        $flash = ['type' => 'error', 'msg' => 'Creation failed, please try again later.'];
                    }
                }
            }
        } elseif ($action === 'toggle') {
            $sid = (int)($_POST['sales_id'] ?? 0);
            if ($sid > 0) {
                $stmt = $pdo->prepare("
                    UPDATE salespersons SET is_active = 1 - is_active WHERE id = ?
                ");
                $stmt->execute([$sid]);
                $flash = ['type' => 'success', 'msg' => 'Sales account status updated.'];
            }
        } elseif ($action === 'resend_invite') {
            $sid = (int)($_POST['sales_id'] ?? 0);
            if ($sid > 0) {
                $stmt = $pdo->prepare("
                    SELECT name, email, employee_id FROM salespersons WHERE id = ?
                ");
                $stmt->execute([$sid]);
                $s = $stmt->fetch();

                if ($s) {
                    $token   = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', time() + 86400);

                    $stmt = $pdo->prepare("
                        UPDATE salespersons
                        SET invite_token = ?, invite_expires_at = ?, is_active = 0
                        WHERE id = ?
                    ");
                    $stmt->execute([$token, $expires, $sid]);

                    $sent = send_sales_invitation_email(
                        $s['email'], $s['name'], $s['employee_id'], $token
                    );

                    $flash = $sent
                        ? ['type' => 'success',
                            'msg' => 'Invitation email resent to <strong>'
                                . htmlspecialchars($s['email'])
                                . '</strong>. The account is temporarily deactivated and will activate automatically after the employee sets a new password.']
                        : ['type' => 'error', 'msg' => 'Failed to send email, please check SMTP settings.'];
                }
            }
        }
    }
}

$rows = $pdo->query("
    SELECT id, name, email, phone, employee_id, is_active,
           invite_token, invite_expires_at, created_at
    FROM salespersons
    ORDER BY created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Admin Panel</h1>
        <nav><ul>
            <li>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></li>
            <li><a href="logout.php">Logout</a></li>
        </ul></nav>
    </div>
</header>

<main>
<div class="container">
    <h2>Sales Staff Management</h2>

    <?php if ($flash): ?>
        <div class="message <?php echo $flash['type']; ?>"><?php echo $flash['msg']; ?></div>
    <?php endif; ?>

    <div class="registration" style="max-width:100%; margin-bottom:2rem;">
        <h3 style="margin-bottom:1rem;">Add Sales Staff</h3>
        <p style="margin-bottom:1rem; color:#666; font-size:0.9rem;">
            An invitation email will be sent to this address. The employee will set their own login password via the link. Administrator never sees or sets the employee password.
        </p>
        <form method="POST" autocomplete="off">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label>Name *</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone">
            </div>
            <div class="form-group">
                <label>Employee ID * (Unique)</label>
                <input type="text" name="employee_id" required>
            </div>
            <button type="submit" class="btn">Create &amp; Send Invitation Email</button>
        </form>
    </div>

    <h3 style="margin-bottom:1rem;">Sales Staff List</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Name</th><th>Email</th><th>Phone</th>
                <th>Employee ID</th><th>Status</th><th>Invite Link</th><th>Created At</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="9" style="text-align:center;">No sales staff yet</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $s): ?>
                <tr>
                    <td><?php echo (int)$s['id']; ?></td>
                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                    <td><?php echo htmlspecialchars($s['phone']); ?></td>
                    <td><?php echo htmlspecialchars($s['employee_id']); ?></td>
                    <td><?php echo $s['is_active'] ? '✅ Active' : '⏳ Pending Activation'; ?></td>
                    <td>
                        <?php
                        if ($s['invite_token'] && $s['invite_expires_at']) {
                            if (strtotime($s['invite_expires_at']) > time()) {
                                echo 'Valid until ' . htmlspecialchars(date('m-d H:i', strtotime($s['invite_expires_at'])));
                            } else {
                                echo '<span style="color:#d9534f;">Expired</span>';
                            }
                        } else {
                            echo '—';
                        }
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($s['created_at']); ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="sales_id" value="<?php echo (int)$s['id']; ?>">
                            <button type="submit" class="btn btn-secondary">
                                <?php echo $s['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="resend_invite">
                            <input type="hidden" name="sales_id" value="<?php echo (int)$s['id']; ?>">
                            <button type="submit" class="btn"
                                onclick="return confirm('A new invitation email will be sent and the account will be temporarily deactivated until the employee sets a new password. Continue?');">
                                Resend Invite / Reset Password
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</main>

<footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys</p></div></footer>
</body>
</html>
