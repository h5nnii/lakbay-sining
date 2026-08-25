<?php
/**
 * System Settings — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'System Settings';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$auditLog = new AuditLog();
$db       = getDB();

$settingsStmt = $db->query("SELECT setting_key, setting_value, setting_type FROM tbl_settings");
$settingsRaw  = $settingsStmt->fetchAll();
$settings     = [];
foreach ($settingsRaw as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

$categories = $db->query("SELECT * FROM tbl_categories ORDER BY category_type, category_name")->fetchAll();
$artCategories  = array_filter($categories, fn($c) => $c['category_type'] === 'Artwork');
$archCategories = array_filter($categories, fn($c) => $c['category_type'] === 'Archive');

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_general') {
        $fields = ['website_name','website_tagline','contact_email','contact_phone'];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                $stmt = $db->prepare("INSERT INTO tbl_settings (setting_key, setting_value, setting_type, updated_by) VALUES (?,?,'Text',?) ON DUPLICATE KEY UPDATE setting_value=?, updated_by=?");
                $stmt->execute([$f, $_POST[$f], $_SESSION['user_id'], $_POST[$f], $_SESSION['user_id']]);
            }
        }

        /* ── Logo upload ── */
        $logoMsg = '';
        if (!empty($_FILES['website_logo']['name']) && $_FILES['website_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedMimes = ['image/jpeg','image/png','image/gif','image/webp'];
            $mime = mime_content_type($_FILES['website_logo']['tmp_name']);
            $size = $_FILES['website_logo']['size'];
            if (in_array($mime, $allowedMimes) && $size <= 2097152) {
                $logoDir = __DIR__ . '/../assets/images/';
                if (!is_dir($logoDir)) mkdir($logoDir, 0755, true);
                // Always overwrite as logo.png (browsers render by content, not extension)
                if (move_uploaded_file($_FILES['website_logo']['tmp_name'], $logoDir . 'logo.png')) {
                    $logoMsg = ' Logo updated.';
                } else {
                    $logoMsg = ' Logo upload failed — check folder permissions.';
                }
            } else {
                $logoMsg = ' Logo not saved — must be PNG/JPG/WEBP/GIF under 2 MB.';
            }
        }

        $message = ['type' => 'success', 'text' => 'Branding settings saved.' . $logoMsg];
        $auditLog->logAction('Updated Settings', 'System Settings', 'General settings updated');

    } elseif ($action === 'update_system') {
        $numFields = ['session_timeout','max_upload_size'];
        foreach ($numFields as $f) {
            if (isset($_POST[$f])) {
                $stmt = $db->prepare("INSERT INTO tbl_settings (setting_key, setting_value, setting_type, updated_by) VALUES (?,?,'Number',?) ON DUPLICATE KEY UPDATE setting_value=?, updated_by=?");
                $stmt->execute([$f, (int)$_POST[$f], $_SESSION['user_id'], (int)$_POST[$f], $_SESSION['user_id']]);
            }
        }
        $boolFields = ['enable_user_registration','maintenance_mode'];
        foreach ($boolFields as $f) {
            $val = isset($_POST[$f]) ? '1' : '0';
            $stmt = $db->prepare("INSERT INTO tbl_settings (setting_key, setting_value, setting_type, updated_by) VALUES (?,?,'Boolean',?) ON DUPLICATE KEY UPDATE setting_value=?, updated_by=?");
            $stmt->execute([$f, $val, $_SESSION['user_id'], $val, $_SESSION['user_id']]);
        }
        $message = ['type' => 'success', 'text' => 'System settings saved.'];
        $auditLog->logAction('Updated Settings', 'System Settings', 'System settings updated');

    } elseif ($action === 'add_category') {
        $catName = trim($_POST['category_name'] ?? '');
        $catType = $_POST['category_type'] ?? 'Artwork';
        $catDesc = trim($_POST['category_desc'] ?? '');
        if ($catName) {
            $stmt = $db->prepare("INSERT INTO tbl_categories (category_name, description, category_type) VALUES (?,?,?)");
            $r = $stmt->execute([$catName, $catDesc, $catType]);
            $message = $r
                ? ['type' => 'success', 'text' => "Category '{$catName}' added."]
                : ['type' => 'danger',  'text' => 'Failed to add category (may already exist).'];
            if ($r) $auditLog->logAction('Added Category', 'System Settings', "Category: {$catName}");
        }

    } elseif ($action === 'delete_category') {
        $catId = (int)($_POST['category_id'] ?? 0);
        $stmt  = $db->prepare("DELETE FROM tbl_categories WHERE category_id = ?");
        $stmt->execute([$catId]);
        $message = ['type' => 'success', 'text' => 'Category deleted.'];
        $auditLog->logAction('Deleted Category', 'System Settings', 'Category ID: ' . $catId);

    } elseif ($action === 'add_slide') {
        if (!empty($_FILES['slide_image']['name']) && $_FILES['slide_image']['error'] === UPLOAD_ERR_OK) {
            $dir = __DIR__ . '/../assets/uploads/slideshow/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['slide_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif']) && $_FILES['slide_image']['size'] <= 5242880) {
                $fname = 'slide_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['slide_image']['tmp_name'], $dir . $fname)) {
                    $maxOrder = $db->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM tbl_slideshow")->fetchColumn();
                    $cap = trim($_POST['slide_caption'] ?? '');
                    $db->prepare("INSERT INTO tbl_slideshow (image_url, caption, sort_order) VALUES (?,?,?)")
                       ->execute(['assets/uploads/slideshow/' . $fname, $cap ?: null, $maxOrder]);
                    $message = ['type'=>'success','text'=>'Slide added successfully.'];
                    $auditLog->logAction('Added Slide','System Settings','Slideshow slide added');
                }
            } else { $message = ['type'=>'danger','text'=>'Invalid image file or exceeds 5 MB.']; }
        } else { $message = ['type'=>'danger','text'=>'No image file selected.']; }

    } elseif ($action === 'delete_slide') {
        $sid = (int)($_POST['slide_id'] ?? 0);
        $row = $db->prepare("SELECT image_url FROM tbl_slideshow WHERE slide_id=?")->execute([$sid]) ? null : null;
        $row = $db->query("SELECT image_url FROM tbl_slideshow WHERE slide_id=$sid")->fetch();
        if ($row && file_exists(__DIR__ . '/../' . $row['image_url'])) @unlink(__DIR__ . '/../' . $row['image_url']);
        $db->prepare("DELETE FROM tbl_slideshow WHERE slide_id=?")->execute([$sid]);
        $message = ['type'=>'success','text'=>'Slide deleted.'];
        $auditLog->logAction('Deleted Slide','System Settings','Slide ID: '.$sid);

    } elseif ($action === 'move_slide') {
        $sid = (int)($_POST['slide_id'] ?? 0);
        $dir2 = $_POST['direction'] ?? '';
        $curr = $db->query("SELECT sort_order FROM tbl_slideshow WHERE slide_id=$sid")->fetchColumn();
        if ($dir2 === 'up') {
            $swap = $db->query("SELECT slide_id,sort_order FROM tbl_slideshow WHERE sort_order < $curr ORDER BY sort_order DESC LIMIT 1")->fetch();
        } else {
            $swap = $db->query("SELECT slide_id,sort_order FROM tbl_slideshow WHERE sort_order > $curr ORDER BY sort_order ASC LIMIT 1")->fetch();
        }
        if ($swap) {
            $db->prepare("UPDATE tbl_slideshow SET sort_order=? WHERE slide_id=?")->execute([$swap['sort_order'], $sid]);
            $db->prepare("UPDATE tbl_slideshow SET sort_order=? WHERE slide_id=?")->execute([$curr, $swap['slide_id']]);
        }
        $message = ['type'=>'success','text'=>'Slide order updated.'];

    } elseif ($action === 'add_specialization') {
        $name = trim($_POST['spec_name'] ?? '');
        if ($name) {
            $maxOrd = $db->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM tbl_specializations WHERE name != 'Others'")->fetchColumn();
            $r = $db->prepare("INSERT IGNORE INTO tbl_specializations (name, sort_order) VALUES (?,?)")->execute([$name, $maxOrd]);
            $message = $db->lastInsertId()
                ? ['type'=>'success','text'=>"Specialization '{$name}' added."]
                : ['type'=>'danger','text'=>"'{$name}' already exists."];
            $auditLog->logAction('Added Specialization','System Settings','Name: '.$name);
        }

    } elseif ($action === 'delete_specialization') {
        $sid = (int)($_POST['spec_id'] ?? 0);
        $db->prepare("DELETE FROM tbl_specializations WHERE spec_id=?")->execute([$sid]);
        $message = ['type'=>'success','text'=>'Specialization deleted.'];
        $auditLog->logAction('Deleted Specialization','System Settings','Spec ID: '.$sid);

    }

    $settingsStmt = $db->query("SELECT setting_key, setting_value FROM tbl_settings");
    foreach ($settingsStmt->fetchAll() as $s) $settings[$s['setting_key']] = $s['setting_value'];
    $categories     = $db->query("SELECT * FROM tbl_categories ORDER BY category_type, category_name")->fetchAll();
    $artCategories  = array_filter($categories, fn($c) => $c['category_type'] === 'Artwork');
    $archCategories = array_filter($categories, fn($c) => $c['category_type'] === 'Archive');
}

// Load slides and specializations (outside POST block so they refresh after action)
try { $slides = $db->query("SELECT * FROM tbl_slideshow ORDER BY sort_order ASC, slide_id ASC")->fetchAll(); } catch(Exception $e){ $slides=[]; }
try { $specs  = $db->query("SELECT * FROM tbl_specializations ORDER BY sort_order ASC, name ASC")->fetchAll(); } catch(Exception $e){ $specs=[]; }

?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-gear"></i> System Settings</h1>
        <p class="page-subtitle">Configure platform preferences, branding, and taxonomy</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message['type']; ?>">
        <div class="alert-icon">
            <?php echo $message['type'] === 'success' ? '<i class="fas fa-check"></i>' : '<i class="fas fa-triangle-exclamation"></i>'; ?>
        </div>
        <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<div data-tabs>
    <div class="tab-nav">
        <button class="tab-btn active" onclick="switchTab('tabGeneral',this)"><i class="fas fa-building"></i> Site Branding</button>
        <button class="tab-btn" onclick="switchTab('tabSystem',this)"><i class="fas fa-gear"></i> System</button>
        <button class="tab-btn" onclick="switchTab('tabSlideshow',this)"><i class="fas fa-images"></i> Slideshow</button>
        <button class="tab-btn" onclick="switchTab('tabSpecializations',this)"><i class="fas fa-paintbrush"></i> Specializations</button>
        <button class="tab-btn" onclick="switchTab('tabTaxonomy',this)"><i class="fas fa-leaf"></i> Cultural Taxonomy</button>
    </div>

    <!-- Site Branding -->
    <div class="tab-panel active" id="tabGeneral">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-building"></i> Site Branding</div></div>
            <form method="POST" enctype="multipart/form-data" class="card-body">
                <input type="hidden" name="action" value="update_general">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Website Name</label>
                        <input type="text" name="website_name" class="form-control"
                               value="<?php echo htmlspecialchars($settings['website_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Website Tagline</label>
                        <input type="text" name="website_tagline" class="form-control"
                               value="<?php echo htmlspecialchars($settings['website_tagline'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Contact Email</label>
                        <input type="email" name="contact_email" class="form-control"
                               value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact Phone</label>
                        <input type="tel" name="contact_phone" class="form-control"
                               value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Website Logo</label>
                    <?php $logoExists = file_exists(__DIR__ . '/../assets/images/logo.png'); ?>
                    <div id="logoZone" style="display:flex;align-items:center;gap:1.2rem;padding:1rem;border:2px dashed rgba(200,161,101,0.4);border-radius:0.6rem;background:var(--parchment);">
                        <!-- Thumbnail — click to view full-size lightbox -->
                        <div id="logoThumbWrap" style="flex-shrink:0;<?php echo $logoExists ? '' : 'display:none;'; ?>">
                            <img id="logoPreview"
                                 src="<?php echo $logoExists ? BASE_URL . 'assets/images/logo.png?v=' . filemtime(__DIR__ . '/../assets/images/logo.png') : ''; ?>"
                                 alt="Website Logo"
                                 title="Click to view full size"
                                 onclick="openLogoLightbox()"
                                 style="height:72px;width:72px;object-fit:contain;border-radius:8px;border:1px solid rgba(200,161,101,0.3);background:#fff;cursor:zoom-in;padding:4px;">
                        </div>
                        <!-- No-logo placeholder -->
                        <div id="logoPlaceholder" style="<?php echo $logoExists ? 'display:none;' : ''; ?>flex-shrink:0;height:72px;width:72px;border-radius:8px;border:2px dashed rgba(200,161,101,0.4);display:flex;align-items:center;justify-content:center;color:var(--wood-medium);font-size:1.6rem;<?php echo $logoExists ? 'display:none;' : ''; ?>">
                            <i class="fas fa-image"></i>
                        </div>
                        <!-- Labels + actions -->
                        <div style="flex:1;min-width:0;">
                            <div id="logoStatusText" style="font-size:0.85rem;font-weight:600;color:var(--wood-dark);margin-bottom:0.3rem;">
                                <?php echo $logoExists ? 'Logo uploaded' : 'No logo set'; ?>
                            </div>
                            <div id="logoFileName" style="font-size:0.75rem;color:var(--wood-medium);margin-bottom:0.6rem;word-break:break-all;display:<?php echo $logoExists ? 'block' : 'none'; ?>;">
                                <?php echo $logoExists ? 'logo.png &mdash; ' . round(filesize(__DIR__ . '/../assets/images/logo.png') / 1024) . ' KB' : ''; ?>
                            </div>
                            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                                <button type="button" class="btn btn-sm" onclick="document.getElementById('logoUpload').click()"
                                        style="background:var(--gold);color:#fff;border:none;padding:0.35rem 0.8rem;border-radius:0.4rem;font-size:0.8rem;cursor:pointer;">
                                    <i class="fas fa-arrow-up-from-bracket"></i> <?php echo $logoExists ? 'Replace' : 'Upload Logo'; ?>
                                </button>
                                <?php if ($logoExists): ?>
                                <button type="button" onclick="openLogoLightbox()"
                                        style="background:transparent;border:1px solid rgba(200,161,101,0.5);color:var(--wood-medium);padding:0.35rem 0.8rem;border-radius:0.4rem;font-size:0.8rem;cursor:pointer;">
                                    <i class="fas fa-magnifying-glass-plus"></i> View
                                </button>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:0.72rem;color:var(--wood-medium);margin-top:0.4rem;">PNG, JPG, WEBP — max 2 MB, recommended 200&times;200</div>
                        </div>
                        <input type="file" id="logoUpload" name="website_logo" accept="image/*" style="display:none;">
                    </div>
                </div>

                <!-- Logo Lightbox -->
                <div id="logoLightbox" onclick="closeLogoLightbox()" style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;z-index:9999;background:rgba(0,0,0,0.82);align-items:center;justify-content:center;cursor:zoom-out;">
                    <div style="position:relative;max-width:90vw;max-height:90vh;" onclick="event.stopPropagation()">
                        <img id="logoLightboxImg" src="" alt="Logo Preview"
                             style="max-width:80vw;max-height:80vh;object-fit:contain;border-radius:10px;box-shadow:0 8px 40px rgba(0,0,0,0.6);background:#fff;padding:12px;">
                        <button onclick="closeLogoLightbox()" title="Close"
                                style="position:absolute;top:-14px;right:-14px;background:#fff;border:none;border-radius:50%;width:32px;height:32px;font-size:1rem;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;">
                            &times;
                        </button>
                    </div>
                </div>
                <div class="card-footer" style="background:none;padding:0;border:none;margin-top:1rem;">
                    <button type="submit" class="btn btn-gold"><i class="fas fa-floppy-disk"></i> Save Branding</button>
                </div>
            </form>
        </div>
    </div>

    <!-- System Settings -->
    <div class="tab-panel" id="tabSystem">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-gear"></i> System Configuration</div></div>
            <form method="POST" class="card-body">
                <input type="hidden" name="action" value="update_system">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Session Timeout (seconds)</label>
                        <input type="number" name="session_timeout" class="form-control"
                               value="<?php echo (int)($settings['session_timeout'] ?? 3600); ?>" min="600" step="60">
                        <div class="form-help">Minimum 600 seconds (10 minutes). Default: 3600 (1 hour).</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Upload Size (bytes)</label>
                        <input type="number" name="max_upload_size" class="form-control"
                               value="<?php echo (int)($settings['max_upload_size'] ?? 52428800); ?>" min="1048576">
                        <div class="form-help">Current: <?php echo round(($settings['max_upload_size'] ?? 52428800) / 1048576, 1); ?> MB</div>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;">
                            <input type="checkbox" name="enable_user_registration" value="1"
                                   <?php echo ($settings['enable_user_registration'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            Enable User Registration
                        </label>
                        <div class="form-help">Allow new users to register on the public portal.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;">
                            <input type="checkbox" name="maintenance_mode" value="1"
                                   <?php echo ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>>
                            <i class="fas fa-triangle-exclamation"></i> Maintenance Mode
                        </label>
                        <div class="form-help">When enabled, the public portal displays a maintenance page.</div>
                    </div>
                </div>
                <div class="card-footer" style="background:none;padding:0;border:none;margin-top:1rem;">
                    <button type="submit" class="btn btn-gold"><i class="fas fa-floppy-disk"></i> Save System Settings</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Slideshow Management -->
    <div class="tab-panel" id="tabSlideshow">
        <div class="card" style="margin-bottom:1.5rem;">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-images"></i> Homepage Slideshow</div>
                <span class="badge badge-gold"><?php echo count($slides); ?> slide<?php echo count($slides)!==1?'s':''; ?></span>
            </div>
            <?php if (!empty($slides)): ?>
            <div class="card-body" style="padding:0;">
                <?php foreach ($slides as $sl): ?>
                <div style="display:flex;align-items:center;gap:1rem;padding:0.75rem 1.25rem;border-bottom:1px solid rgba(200,161,101,0.15);">
                    <img src="<?php echo BASE_URL.htmlspecialchars($sl['image_url']); ?>" alt=""
                         style="width:90px;height:56px;object-fit:cover;border-radius:0.4rem;flex-shrink:0;border:1px solid rgba(200,161,101,0.3);">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.82rem;font-weight:600;color:var(--wood-dark);"><?php echo htmlspecialchars($sl['caption'] ?: '—'); ?></div>
                        <div style="font-size:0.7rem;color:var(--wood-medium);">Sort: <?php echo (int)$sl['sort_order']; ?></div>
                    </div>
                    <div style="display:flex;gap:0.35rem;flex-shrink:0;">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="move_slide">
                            <input type="hidden" name="slide_id" value="<?php echo $sl['slide_id']; ?>">
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="btn btn-sm btn-secondary btn-icon" title="Move up"><i class="fas fa-arrow-up"></i></button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="move_slide">
                            <input type="hidden" name="slide_id" value="<?php echo $sl['slide_id']; ?>">
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="btn btn-sm btn-secondary btn-icon" title="Move down"><i class="fas fa-arrow-down"></i></button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this slide?')">
                            <input type="hidden" name="action" value="delete_slide">
                            <input type="hidden" name="slide_id" value="<?php echo $sl['slide_id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="card-body" style="text-align:center;padding:2rem;color:var(--wood-medium);font-style:italic;">
                No slides yet — upload the first one below.
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-upload"></i> Upload New Slide</div></div>
            <form method="POST" enctype="multipart/form-data" class="card-body">
                <input type="hidden" name="action" value="add_slide">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Slide Image * <span style="font-weight:400;color:var(--wood-medium);font-size:0.75rem;">(JPG, PNG, WEBP — max 5 MB, recommended 1920×1080)</span></label>
                        <div id="slideUploadZone" style="border:2px dashed rgba(200,161,101,0.4);border-radius:0.6rem;cursor:pointer;overflow:hidden;background:var(--parchment);" onclick="document.getElementById('slideImageInput').click()">
                            <div id="slideUploadPlaceholder" style="padding:1.5rem;text-align:center;color:var(--wood-medium);">
                                <div style="font-size:2rem;opacity:0.4;margin-bottom:0.4rem;"><i class="fas fa-image"></i></div>
                                <div style="font-size:0.82rem;font-weight:600;">Click to select slide image</div>
                            </div>
                            <img id="slideImagePreview" src="" alt="" style="display:none;width:100%;max-height:200px;object-fit:cover;">
                        </div>
                        <input type="file" id="slideImageInput" name="slide_image" accept="image/*" style="display:none;" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Caption <span style="font-weight:400;color:var(--wood-medium);font-size:0.75rem;">(optional)</span></label>
                        <input type="text" name="slide_caption" class="form-control" placeholder="e.g. Annual Sining Festival 2024">
                        <div class="form-help" style="margin-top:0.5rem;">Slides are ordered by sort position. New slides are added to the end.</div>
                    </div>
                </div>
                <button type="submit" class="btn btn-gold"><i class="fas fa-plus"></i> Add Slide</button>
            </form>
        </div>
    </div>

    <!-- Artistic Specializations -->
    <div class="tab-panel" id="tabSpecializations">
        <div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-paintbrush"></i> Artistic Specializations</div>
                    <span class="badge badge-gold"><?php echo count($specs); ?></span>
                </div>
                <div class="card-body" style="padding:0;">
                    <?php if (!empty($specs)): ?>
                    <?php foreach ($specs as $sp): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:0.6rem 1.25rem;border-bottom:1px solid rgba(200,161,101,0.15);">
                        <span style="font-size:0.87rem;font-weight:600;color:var(--wood-dark);">
                            <?php if ($sp['name'] === 'Others'): ?>
                            <i class="fas fa-ellipsis" style="color:var(--gold-dark);margin-right:0.4rem;"></i>
                            <?php else: ?>
                            <i class="fas fa-paintbrush" style="color:var(--gold-dark);margin-right:0.4rem;font-size:0.75rem;"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($sp['name']); ?>
                        </span>
                        <?php if ($sp['name'] !== 'Others'): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this specialization?')">
                            <input type="hidden" name="action" value="delete_specialization">
                            <input type="hidden" name="spec_id" value="<?php echo $sp['spec_id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon"><i class="fas fa-trash"></i></button>
                        </form>
                        <?php else: ?>
                        <span style="font-size:0.7rem;color:var(--wood-medium);font-style:italic;">always visible</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div style="padding:2rem;text-align:center;color:var(--wood-medium);font-style:italic;">No specializations yet.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><div class="card-title"><i class="fas fa-plus"></i> Add Specialization</div></div>
                <form method="POST" class="card-body">
                    <input type="hidden" name="action" value="add_specialization">
                    <div class="form-group">
                        <label class="form-label">Specialization Name *</label>
                        <input type="text" name="spec_name" class="form-control" placeholder="e.g. Batik Weaving" required>
                    </div>
                    <div class="form-help" style="margin-bottom:0.75rem;">The "Others" option is always included and cannot be deleted. New entries appear alphabetically.</div>
                    <button type="submit" class="btn btn-gold btn-sm"><i class="fas fa-plus"></i> Add Specialization</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Cultural Taxonomy -->
    <div class="tab-panel" id="tabTaxonomy">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-image"></i> Artwork Categories</div>
                    <span class="badge badge-gold"><?php echo count($artCategories); ?></span>
                </div>
                <div class="card-body" style="padding:0.75rem 1.25rem;">
                    <?php foreach ($artCategories as $cat): ?>
                        <div class="flex-between" style="padding:0.5rem 0;border-bottom:1px solid rgba(200,161,101,0.15);">
                            <span class="text-sm text-brown fw-600"><?php echo htmlspecialchars($cat['category_name']); ?></span>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete category?')">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_id" value="<?php echo $cat['category_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger btn-icon"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-book"></i> Archive Categories</div>
                    <span class="badge badge-gold"><?php echo count($archCategories); ?></span>
                </div>
                <div class="card-body" style="padding:0.75rem 1.25rem;">
                    <?php foreach ($archCategories as $cat): ?>
                        <div class="flex-between" style="padding:0.5rem 0;border-bottom:1px solid rgba(200,161,101,0.15);">
                            <span class="text-sm text-brown fw-600"><?php echo htmlspecialchars($cat['category_name']); ?></span>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete category?')">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_id" value="<?php echo $cat['category_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger btn-icon"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <div class="card mt-3">
            <div class="card-header"><div class="card-title"><i class="fas fa-plus"></i> Add New Category</div></div>
            <form method="POST" class="card-body">
                <input type="hidden" name="action" value="add_category">
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label">Category Name *</label>
                        <input type="text" name="category_name" class="form-control" placeholder="e.g. Batik Art" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type *</label>
                        <select name="category_type" class="form-control" required>
                            <option value="Artwork">Artwork Category</option>
                            <option value="Archive">Archive Category</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <input type="text" name="category_desc" class="form-control" placeholder="Brief description…">
                    </div>
                </div>
                <button type="submit" class="btn btn-gold btn-sm"><i class="fas fa-plus"></i> Add Category</button>
            </form>
        </div>
    </div>

</div>

<script>
(function(){
    var inp  = document.getElementById('slideImageInput');
    var zone = document.getElementById('slideUploadZone');
    var prev = document.getElementById('slideImagePreview');
    var ph   = document.getElementById('slideUploadPlaceholder');
    if (!inp) return;
    inp.addEventListener('change', function(){
        if (!this.files[0]) return;
        var r = new FileReader();
        r.onload = function(e){ prev.src=e.target.result; prev.style.display='block'; ph.style.display='none'; zone.style.borderColor='var(--gold)'; };
        r.readAsDataURL(this.files[0]);
    });
    ['dragenter','dragover'].forEach(function(t){ zone.addEventListener(t,function(e){ e.preventDefault(); zone.style.borderColor='var(--gold)'; }); });
    zone.addEventListener('dragleave',function(){ zone.style.borderColor='rgba(200,161,101,0.4)'; });
    zone.addEventListener('drop',function(e){ e.preventDefault(); if(e.dataTransfer.files.length){ inp.files=e.dataTransfer.files; inp.dispatchEvent(new Event('change')); } });
})();

/* ── Logo Upload Preview + Lightbox ── */
(function(){
    var logoInp    = document.getElementById('logoUpload');
    var logoPrev   = document.getElementById('logoPreview');
    var logoThumb  = document.getElementById('logoThumbWrap');
    var logoPlaceh = document.getElementById('logoPlaceholder');
    var logoName   = document.getElementById('logoFileName');
    var logoStatus = document.getElementById('logoStatusText');

    if (!logoInp) return;

    logoInp.addEventListener('change', function(){
        var file = this.files[0];
        if (!file) return;
        var r = new FileReader();
        r.onload = function(e){
            logoPrev.src = e.target.result;
            if (logoThumb)  logoThumb.style.display  = '';
            if (logoPlaceh) logoPlaceh.style.display  = 'none';
        };
        r.readAsDataURL(file);
        if (logoName) {
            logoName.innerHTML = file.name + ' &mdash; ' + (file.size > 1048576 ? (file.size/1048576).toFixed(1)+' MB' : Math.round(file.size/1024)+' KB') + ' <em style="color:var(--gold)">(pending save)</em>';
            logoName.style.display = 'block';
        }
        if (logoStatus) logoStatus.textContent = 'New logo selected';
    });
})();

window.openLogoLightbox = function(){
    var lb  = document.getElementById('logoLightbox');
    var img = document.getElementById('logoLightboxImg');
    var src = document.getElementById('logoPreview').src;
    if (!lb || !src) return;
    img.src = src;
    lb.style.display = 'flex';
    document.body.style.overflow = 'hidden';
};
window.closeLogoLightbox = function(){
    var lb = document.getElementById('logoLightbox');
    if (lb) lb.style.display = 'none';
    document.body.style.overflow = '';
};
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeLogoLightbox(); });

</script>
<?php require_once 'footer.php'; ?>
