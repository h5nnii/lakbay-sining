<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/CommunityMember.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$memberModel = new CommunityMember();
$member = $memberModel->getProfile($_SESSION['member_id']);
$message = '';
$messageType = '';

// Handle profile update (UNIFIED: now supports artist fields)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $updateData = [
        'contact_number' => $_POST['contact_number'] ?? '',
        'address' => $_POST['address'] ?? '',
        'interests' => $_POST['interests'] ?? '',
        'bio' => $_POST['bio'] ?? '',
        'biography' => $_POST['biography'] ?? '',
        'artistic_specialization' => $_POST['artistic_specialization'] ?? '',
        'facebook_link' => $_POST['facebook_link'] ?? '',
        'instagram_link' => $_POST['instagram_link'] ?? '',
        'website_link' => $_POST['website_link'] ?? ''
    ];

    $result = $memberModel->updateProfile($_SESSION['member_id'], $updateData);
    if ($result['success']) {
        $message = 'Profile updated successfully!';
        $messageType = 'success';
        $member = $memberModel->getProfile($_SESSION['member_id']);
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_picture') {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $result = $memberModel->uploadProfilePicture($_SESSION['member_id'], $_FILES['profile_picture']);
        if ($result['success']) {
            $message = 'Profile picture uploaded successfully!';
            $messageType = 'success';
            $member = $memberModel->getProfile($_SESSION['member_id']);
        } else {
            $message = $result['message'];
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">👤 My Profile</h2>
                </div>
                <div class="topbar-right">
                    <div class="user-info">
                        <?php if ($member['profile_picture']): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($member['profile_picture']); ?>" 
                                 class="user-avatar" style="width: 45px; height: 45px; border-radius: 50%; object-fit: cover; margin: 0;">
                        <?php else: ?>
                            <div class="user-avatar"><?php echo substr($_SESSION['full_name'], 0, 1); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Manage Your Profile</h1>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Picture Section -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">Profile Picture</div>
                    <div class="card-body" style="text-align: center;">
                        <?php if ($member['profile_picture']): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($member['profile_picture']); ?>" 
                                 style="width: 200px; height: 200px; border-radius: 12px; object-fit: cover; margin-bottom: 1rem;">
                        <?php else: ?>
                            <div style="width: 200px; height: 200px; background: var(--color-secondary); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                                <div style="font-size: 4rem;">📸</div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="upload_picture">
                            <div class="form-group">
                                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Upload Picture</button>
                        </form>
                    </div>
                </div>

                <!-- Profile Form -->
                <div class="card">
                    <div class="card-header">Edit Profile Information</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">

                            <!-- BASIC INFORMATION -->
                            <div style="margin-bottom: 2rem;">
                                <h3 style="color: var(--color-primary-dark); margin-bottom: 1rem;">Basic Information</h3>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="full_name">Full Name</label>
                                        <input type="text" id="full_name" value="<?php echo htmlspecialchars($member['full_name']); ?>" disabled style="background: #f5f5f5;">
                                    </div>

                                    <div class="form-group">
                                        <label for="email">Email Address</label>
                                        <input type="email" id="email" value="<?php echo htmlspecialchars($member['email']); ?>" disabled style="background: #f5f5f5;">
                                    </div>
                                </div>
                            </div>

                            <!-- CONTACT & LOCATION -->
                            <div style="margin-bottom: 2rem; padding: 1rem; background: #fafafa; border-radius: 8px;">
                                <h3 style="color: var(--color-primary-dark); margin-bottom: 1rem;">Contact & Location</h3>
                                <div class="form-group">
                                    <label for="contact_number">Contact Number</label>
                                    <input type="tel" id="contact_number" name="contact_number" placeholder="+1 (555) 000-0000" value="<?php echo htmlspecialchars($member['contact_number'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="address">Address</label>
                                    <textarea id="address" name="address" placeholder="Street, City, State, Zip Code" style="min-height: 100px;"><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <!-- ARTISTIC PROFILE (UNIFIED) -->
                            <div style="margin-bottom: 2rem; padding: 1rem; background: #f0f8ff; border-radius: 8px; border-left: 4px solid var(--color-accent);">
                                <h3 style="color: var(--color-primary-dark); margin-bottom: 1rem;">🎨 Artistic Profile</h3>
                                
                                <div class="form-group">
                                    <label for="artistic_specialization">Artistic Specialization</label>
                                    <input type="text" id="artistic_specialization" name="artistic_specialization" placeholder="e.g., Watercolor, Sculpture, Photography" value="<?php echo htmlspecialchars($member['artistic_specialization'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="biography">Biography / Artist Statement</label>
                                    <textarea id="biography" name="biography" placeholder="Tell your story as an artist..." style="min-height: 120px;"><?php echo htmlspecialchars($member['biography'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="interests">Interests & Specializations</label>
                                    <input type="text" id="interests" name="interests" placeholder="e.g., Cultural Heritage, Traditional Crafts, Modern Art" value="<?php echo htmlspecialchars($member['interests'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="bio">Personal Bio / About You</label>
                                    <textarea id="bio" name="bio" placeholder="Share more about yourself..." style="min-height: 100px;"><?php echo htmlspecialchars($member['bio'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <!-- SOCIAL MEDIA LINKS -->
                            <div style="margin-bottom: 2rem; padding: 1rem; background: #fff9e6; border-radius: 8px; border-left: 4px solid #FFA500;">
                                <h3 style="color: var(--color-primary-dark); margin-bottom: 1rem;">🔗 Social Media & Web Links</h3>
                                
                                <div class="form-group">
                                    <label for="facebook_link">Facebook Profile</label>
                                    <input type="url" id="facebook_link" name="facebook_link" placeholder="https://facebook.com/yourprofile" value="<?php echo htmlspecialchars($member['facebook_link'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="instagram_link">Instagram Profile</label>
                                    <input type="url" id="instagram_link" name="instagram_link" placeholder="https://instagram.com/yourprofile" value="<?php echo htmlspecialchars($member['instagram_link'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="website_link">Website / Portfolio</label>
                                    <input type="url" id="website_link" name="website_link" placeholder="https://yourwebsite.com" value="<?php echo htmlspecialchars($member['website_link'] ?? ''); ?>">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Save All Changes</button>
                        </form>
                    </div>
                </div>

                <div class="card" style="margin-top: 2rem;">
                    <div class="card-header">Account Information</div>
                    <div class="card-body">
                        <div style="display: grid; gap: 1rem;">
                            <div style="padding-bottom: 1rem; border-bottom: 1px solid var(--color-border);">
                                <div style="font-size: 0.9rem; color: #999;">Member ID</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);">#<?php echo $_SESSION['member_id']; ?></div>
                            </div>
                            <div style="padding-bottom: 1rem; border-bottom: 1px solid var(--color-border);">
                                <div style="font-size: 0.9rem; color: #999;">Member Since</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);"><?php echo date('F d, Y', strtotime($member['member_since'])); ?></div>
                            </div>
                            <div>
                                <div style="font-size: 0.9rem; color: #999;">Last Updated</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);"><?php echo date('F d, Y H:i', strtotime($member['updated_at'])); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2024 Cultural Preservation Platform - Community Portal. All rights reserved.</p>
            </footer>
        </div>
    </div>
</body>
</html>
