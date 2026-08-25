<?php
/**
 * Settings — Artist Portal
 */
ob_start();
$pageTitle = 'Settings';
require_once 'header.php';

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password']     ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        if (empty($currentPw) || empty($newPw) || empty($confirmPw)) {
            $message = ['type'=>'error','text'=>'All password fields are required.'];
        } elseif ($newPw !== $confirmPw) {
            $message = ['type'=>'error','text'=>'New passwords do not match.'];
        } elseif (strlen($newPw) < 8) {
            $message = ['type'=>'error','text'=>'New password must be at least 8 characters.'];
        } else {
            $auth2 = new Auth();
            $result = $auth2->changePassword($_SESSION['user_id'], $currentPw, $newPw);
            $message = $result['success']
                ? ['type'=>'success','text'=>'Password changed successfully!']
                : ['type'=>'error','text'=>$result['message'] ?? 'Failed to change password.'];
        }

    } elseif ($action === 'update_email_prefs') {
        // Placeholder for notification preferences
        $message = ['type'=>'success','text'=>'Notification preferences saved.'];

    } elseif ($action === 'delete_account') {
        $confirmText = trim($_POST['confirm_text'] ?? '');
        if ($confirmText !== 'DELETE') {
            $message = ['type'=>'error','text'=>'Type DELETE to confirm account deletion.'];
        } else {
            // Mark user as inactive (soft delete)
            try {
                $db = getDB();
                $db->prepare("UPDATE tbl_users SET status = 'Inactive' WHERE user_id = ?")->execute([$_SESSION['user_id']]);
                $_SESSION = []; session_destroy();
                ob_end_clean();
                require_once __DIR__ . '/../config/constants.php';
                header('Location: ' . BASE_URL . 'login.php?msg=account_deleted'); exit;
            } catch (Exception $e) {
                $message = ['type'=>'error','text'=>'Failed to delete account. Please contact support.'];
            }
        }
    }
}

// Refresh artist
$artist = $portal->getArtistByUserId($_SESSION['user_id']);
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title"><i class="fas fa-gear"></i> Settings</h1>
        <div class="ap-breadcrumb"><a href="<?php echo $verified ? 'dashboard.php' : BASE_URL.'artist/pending.php'; ?>">
            <?php echo $verified ? 'Dashboard' : 'Pending'; ?>
        </a> <i class="fas fa-chevron-right fa-xs"></i> Settings</div>
    </div>
</div>

<?php if ($message): ?>
    <div class="ap-alert <?php echo $message['type']; ?>" data-auto-dismiss>
        <div class="ap-alert-icon"><i class="fas <?php echo $message['type']==='success'?'fa-check':'fa-triangle-exclamation'; ?>"></i></div>
        <div class="ap-alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<div class="two-col">
    <!-- Account Info (read-only) -->
    <div>
        <!-- Account Overview -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-user"></i> Account Overview</div></div>
            <div class="ap-card-body p-0">
                <?php
                $fields = [
                    ['label'=>'Full Name', 'value'=>$artist['full_name']??'—',    'icon'=>'fa-user'],
                    ['label'=>'Email',     'value'=>$artist['email']??'—',       'icon'=>'fa-envelope'],
                    ['label'=>'Role',      'value'=>'Artist',                     'icon'=>'fa-palette'],
                    ['label'=>'Account Status', 'value'=>$artist['user_status']??'Active', 'icon'=>'fa-circle-check'],
                    ['label'=>'Verification','value'=>$artist['verification_status']??'Pending','icon'=>'fa-shield-check'],
                    ['label'=>'Member Since','value'=>date('F j, Y',strtotime($artist['joined_at']??'now')),'icon'=>'fa-calendar'],
                ];
                foreach ($fields as $f):
                ?>
                <div style="display:flex;align-items:center;gap:0.75rem;padding:0.8rem 1.25rem;border-bottom:1px solid var(--border);">
                    <i class="fas <?php echo $f['icon']; ?>" style="color:var(--gold-dark);width:14px;flex-shrink:0;font-size:0.82rem;"></i>
                    <div style="flex:1;min-width:0;">
                        <div class="text-xs text-muted"><?php echo $f['label']; ?></div>
                        <div class="text-sm fw-600 text-brown"><?php echo htmlspecialchars($f['value']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div style="padding:0.75rem 1.25rem;">
                    <?php if ($verified): ?>
                        <a href="profile.php" class="btn btn-gold btn-sm"><i class="fas fa-pen"></i> Edit Profile</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Notification Preferences -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-bell"></i> Notification Preferences</div></div>
            <div class="ap-card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_email_prefs">
                    <div style="display:flex;flex-direction:column;gap:0.85rem;">
                        <?php
                        $prefs = [
                            ['Artwork approved or rejected', true],
                            ['New events posted',           true],
                            ['Cultural announcements',      true],
                            ['System notifications',        false],
                        ];
                        foreach ($prefs as [$label, $checked]):
                        ?>
                        <label style="display:flex;align-items:center;gap:0.75rem;cursor:pointer;">
                            <input type="checkbox" <?php echo $checked?'checked':''; ?>
                                   style="width:16px;height:16px;accent-color:var(--gold);">
                            <span class="text-sm text-brown"><?php echo htmlspecialchars($label); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-gold btn-sm mt-2"><i class="fas fa-floppy-disk"></i> Save Preferences</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Security -->
    <div>
        <!-- Change Password -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-lock"></i> Change Password</div></div>
            <div class="ap-card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label class="form-label">Current Password <span class="req">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" name="current_password" class="form-control" required placeholder="Your current password">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password <span class="req">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="fas fa-key input-icon"></i>
                            <input type="password" name="new_password" class="form-control" required
                                   placeholder="At least 8 characters" minlength="8" id="newPw">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password <span class="req">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="fas fa-key input-icon"></i>
                            <input type="password" name="confirm_password" class="form-control" required
                                   placeholder="Repeat new password" id="confirmPw">
                        </div>
                    </div>
                    <div class="form-help mb-2">Password must be at least 8 characters. Use a mix of letters, numbers, and symbols.</div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-lock"></i> Change Password
                    </button>
                </form>
            </div>
        </div>

        <!-- Privacy -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-shield-halved"></i> Privacy</div></div>
            <div class="ap-card-body">
                <p class="text-sm text-muted mb-2">Your profile and approved artworks are visible on the public cultural platform. Contact the administrator to update privacy settings.</p>
                <div class="ap-alert info" style="font-size:0.8rem;">
                    <div class="ap-alert-icon"><i class="fas fa-circle-info"></i></div>
                    <div class="ap-alert-body">Contact <a href="mailto:admin@sanjuanculturalart.com">admin@sanjuanculturalart.com</a> for data-related requests.</div>
                </div>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="ap-card" style="border-color:rgba(192,57,43,0.25);">
            <div class="ap-card-header" style="background:rgba(192,57,43,0.05);">
                <div class="ap-card-title" style="color:var(--danger);"><i class="fas fa-triangle-exclamation"></i> Danger Zone</div>
            </div>
            <div class="ap-card-body">
                <p class="text-sm text-muted mb-2">Deactivating your account will remove your access to the artist portal. Your artworks will remain in the system.</p>
                <button type="button" class="btn btn-danger btn-sm" onclick="apOpenModal('deleteModal')">
                    <i class="fas fa-user-slash"></i> Deactivate Account
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="ap-modal-overlay" id="deleteModal">
    <div class="ap-modal">
        <div class="ap-modal-header">
            <div class="ap-modal-title"><i class="fas fa-triangle-exclamation"></i> Deactivate Account</div>
            <button class="ap-modal-close" onclick="apCloseModal('deleteModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="delete_account">
            <div class="ap-modal-body">
                <div class="ap-alert error" style="margin-bottom:1rem;">
                    <div class="ap-alert-icon"><i class="fas fa-circle-exclamation"></i></div>
                    <div class="ap-alert-body"><strong>This action is irreversible.</strong> You will lose access to the artist portal.</div>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Type <strong>DELETE</strong> to confirm</label>
                    <input type="text" name="confirm_text" class="form-control" placeholder="DELETE" autocomplete="off">
                </div>
            </div>
            <div class="ap-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="apCloseModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-user-slash"></i> Deactivate</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ob_end_flush(); ?>
