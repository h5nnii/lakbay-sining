<?php
/**
 * Gallery Companion Manager — Super Admin
 * Manage walking characters for the Virtual Gallery / Art Walk.
 */
ob_start(); /* buffer output so header() redirects work after HTML has started */
@ini_set('display_errors', 0);
@ini_set('upload_max_filesize', '10M');
@ini_set('post_max_size',       '12M');

$pageTitle = 'Gallery Companions';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$auditLog = new AuditLog();
$db       = getDB();

/* ── Auto-create table ─────────────────────────────────────── */
$db->exec("CREATE TABLE IF NOT EXISTS tbl_gallery_companions (
    companion_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL DEFAULT 'Character',
    gender        ENUM('girl','boy','other') NOT NULL DEFAULT 'girl',
    image_path    VARCHAR(500)  NOT NULL,
    filename      VARCHAR(255)  NOT NULL,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    sort_order    INT           NOT NULL DEFAULT 0,
    uploaded_by   INT UNSIGNED  DEFAULT NULL,
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* Upload directory */
$uploadDir = __DIR__ . '/../assets/images/companions/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$message = null;
$msgType = 'success';
$maxSize = 5 * 1024 * 1024; /* 5 MB */

/* ══ POST Handlers (PRG — Post / Redirect / Get) ════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ── Upload new companion ── */
    if ($action === 'upload') {
        $name   = trim($_POST['name']   ?? 'Character');
        $gender = $_POST['gender'] ?? 'girl';
        if (!in_array($gender, ['girl','boy','other'])) $gender = 'girl';
        if ($name === '') $name = 'Character';

        if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Please select an image to upload.';
            $msgType = 'error';
        } else {
            $origName = $_FILES['image']['name'];
            $tmpPath  = $_FILES['image']['tmp_name'];
            $fileSize = $_FILES['image']['size'];
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $mime     = mime_content_type($tmpPath);

            $allowedMime = ['image/png','image/jpeg','image/jpg','image/webp'];
            $allowedExt  = ['png','jpg','jpeg','webp'];

            if ($fileSize > $maxSize) {
                $message = 'File too large. Maximum is 5 MB.';
                $msgType = 'error';
            } elseif (!in_array($mime, $allowedMime) || !in_array($ext, $allowedExt)) {
                $message = 'Only PNG, JPG, or WEBP images are allowed.';
                $msgType = 'error';
            } else {
                $safeGender = preg_replace('/[^a-z]/', '', $gender);
                $slug       = preg_replace('/[^a-z0-9]+/', '-', strtolower($name));
                $filename   = $safeGender . '-' . $slug . '-' . uniqid() . '.' . $ext;
                $destPath   = $uploadDir . $filename;
                $dbPath     = 'assets/images/companions/' . $filename;

                if (move_uploaded_file($tmpPath, $destPath)) {
                    $maxOrd = $db->query("SELECT COALESCE(MAX(sort_order),0) FROM tbl_gallery_companions")->fetchColumn();
                    $stmt   = $db->prepare("INSERT INTO tbl_gallery_companions
                                (name, gender, image_path, filename, is_active, sort_order, uploaded_by)
                                VALUES (?,?,?,?,1,?,?)");
                    $stmt->execute([$name, $gender, $dbPath, $filename, $maxOrd + 1,
                                    $_SESSION['user_id'] ?? null]);
                    try { $auditLog->logAction('upload', 'companions', "Uploaded: $name ($gender)"); } catch(Exception $e){}
                    /* PRG: redirect so refresh won't re-upload */
                    header('Location: companions.php?success=' . urlencode('Companion "' . $name . '" added successfully!'));
                    exit;
                } else {
                    $message = 'Upload failed — check folder permissions on assets/images/companions/';
                    $msgType = 'error';
                }
            }
        }
    }

    /* ── Toggle active ── */
    if ($action === 'toggle') {
        $id = (int)($_POST['companion_id'] ?? 0);
        if ($id > 0) {
            $db->prepare("UPDATE tbl_gallery_companions SET is_active = 1 - is_active WHERE companion_id = ?")->execute([$id]);
            try { $auditLog->logAction('toggle', 'companions', "Toggled companion ID $id"); } catch(Exception $e){}
        }
        header('Location: companions.php');
        exit;
    }

    /* ── Delete ── */
    if ($action === 'delete') {
        $id = (int)($_POST['companion_id'] ?? 0);
        if ($id > 0) {
            $row = $db->prepare("SELECT filename, name FROM tbl_gallery_companions WHERE companion_id = ?");
            $row->execute([$id]);
            $c = $row->fetch();
            if ($c) {
                $filePath = $uploadDir . $c['filename'];
                if (file_exists($filePath)) @unlink($filePath);
                $db->prepare("DELETE FROM tbl_gallery_companions WHERE companion_id = ?")->execute([$id]);
                try { $auditLog->logAction('delete', 'companions', "Deleted: {$c['name']} (ID $id)"); } catch(Exception $e){}
                header('Location: companions.php?success=' . urlencode('"' . $c['name'] . '" deleted.'));
                exit;
            }
        }
        header('Location: companions.php');
        exit;
    }

    /* ── Reorder ── */
    if ($action === 'reorder') {
        $ids = $_POST['ids'] ?? [];
        if (is_array($ids)) {
            $stmt = $db->prepare("UPDATE tbl_gallery_companions SET sort_order = ? WHERE companion_id = ?");
            foreach ($ids as $i => $id) {
                $stmt->execute([$i + 1, (int)$id]);
            }
        }
        header('Location: companions.php');
        exit;
    }
}

/* ── Read flash message from redirect ── */
if (!isset($message) && isset($_GET['success'])) {
    $message = $_GET['success'];
    $msgType = 'success';
}

/* ── Fetch all companions ── */
$companions = $db->query("SELECT * FROM tbl_gallery_companions ORDER BY sort_order ASC, created_at ASC")->fetchAll();
$girlCount  = 0; $boyCount = 0; $otherCount = 0;
foreach ($companions as $_cp) {
    if ($_cp['gender'] === 'girl')  $girlCount++;
    elseif ($_cp['gender'] === 'boy') $boyCount++;
    else $otherCount++;
}
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-person-walking"></i> Gallery Companions</h1>
        <p class="page-subtitle">Manage walking characters for the Virtual Gallery Art Walk</p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $msgType === 'error' ? 'danger' : 'success'; ?>">
    <div class="alert-icon">
        <i class="fas fa-<?php echo $msgType === 'error' ? 'triangle-exclamation' : 'check'; ?>"></i>
    </div>
    <div class="alert-body"><?php echo htmlspecialchars($message); ?></div>
</div>
<?php endif; ?>

<!-- ══ TWO-PANEL LAYOUT: left panel = form, right panel = companions grid ══ -->
<div style="display:grid;grid-template-columns:360px 1fr;gap:1.5rem;align-items:start;">

    <!-- ════ LEFT PANEL ════ -->
    <div style="display:flex;flex-direction:column;gap:1rem;position:sticky;top:1.5rem;">

        <!-- Stats 2x2 -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
            <div class="card" style="margin:0;">
                <div class="card-body" style="text-align:center;padding:1rem .75rem;">
                    <div style="font-size:1.8rem;font-weight:800;color:#C8A165;line-height:1;"><?php echo $girlCount; ?></div>
                    <div style="font-size:.68rem;color:#7A5C4A;text-transform:uppercase;letter-spacing:.08em;margin-top:.25rem;">Her</div>
                </div>
            </div>
            <div class="card" style="margin:0;">
                <div class="card-body" style="text-align:center;padding:1rem .75rem;">
                    <div style="font-size:1.8rem;font-weight:800;color:#C8A165;line-height:1;"><?php echo $boyCount; ?></div>
                    <div style="font-size:.68rem;color:#7A5C4A;text-transform:uppercase;letter-spacing:.08em;margin-top:.25rem;">Him</div>
                </div>
            </div>
            <div class="card" style="margin:0;">
                <div class="card-body" style="text-align:center;padding:1rem .75rem;">
                    <div style="font-size:1.8rem;font-weight:800;color:#C8A165;line-height:1;"><?php echo $otherCount; ?></div>
                    <div style="font-size:.68rem;color:#7A5C4A;text-transform:uppercase;letter-spacing:.08em;margin-top:.25rem;">Other</div>
                </div>
            </div>
            <div class="card" style="margin:0;">
                <div class="card-body" style="text-align:center;padding:1rem .75rem;">
                    <div style="font-size:1.8rem;font-weight:800;color:#C8A165;line-height:1;"><?php echo count($companions); ?></div>
                    <div style="font-size:.68rem;color:#7A5C4A;text-transform:uppercase;letter-spacing:.08em;margin-top:.25rem;">Total</div>
                </div>
            </div>
        </div>

        <!-- Upload Form -->
        <div class="card" style="margin:0;">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-upload"></i> Add New Companion</div>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="action" value="upload">

                    <div style="margin-bottom:.85rem;">
                        <label style="display:block;font-size:.75rem;font-weight:700;color:#5C4033;margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.04em;">
                            Character Name <span style="color:#c0392b;">*</span>
                        </label>
                        <input type="text" name="name" placeholder="e.g. Maria, Juan, Diwata…"
                               required maxlength="100"
                               style="width:100%;padding:.6rem .8rem;border:1.5px solid rgba(200,161,101,.35);border-radius:.6rem;font-size:.88rem;background:#fdfaf5;color:#3D2B1F;outline:none;box-sizing:border-box;">
                    </div>

                    <div style="margin-bottom:.85rem;">
                        <label style="display:block;font-size:.75rem;font-weight:700;color:#5C4033;margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.04em;">
                            Category (Tab)
                        </label>
                        <select name="gender"
                                style="width:100%;padding:.6rem .8rem;border:1.5px solid rgba(200,161,101,.35);border-radius:.6rem;font-size:.88rem;background:#fdfaf5;color:#3D2B1F;outline:none;box-sizing:border-box;">
                            <option value="girl">Her — Female Characters</option>
                            <option value="boy">Him — Male Characters</option>
                            <option value="other">Other / Custom</option>
                        </select>
                    </div>

                    <div style="margin-bottom:1rem;">
                        <label style="display:block;font-size:.75rem;font-weight:700;color:#5C4033;margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.04em;">
                            Character Image <span style="color:#c0392b;">*</span>
                        </label>

                        <!-- Drop zone -->
                        <div id="dropZone" style="border:2px dashed rgba(200,161,101,.5);border-radius:.75rem;padding:1.1rem .75rem;text-align:center;background:#fdf8f0;cursor:pointer;position:relative;transition:all .2s;">
                            <input type="file" name="image" id="imageInput" accept=".png,.jpg,.jpeg,.webp"
                                   required onchange="previewImg(this)"
                                   style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;z-index:2;">
                            <div id="dropMsg">
                                <i class="fas fa-cloud-arrow-up" style="font-size:1.6rem;color:rgba(200,161,101,.65);display:block;margin-bottom:.3rem;"></i>
                                <div style="font-size:.8rem;color:#7A5C4A;font-weight:600;">Click or drag image here</div>
                                <div style="font-size:.68rem;color:#9A7E6B;margin-top:.15rem;">PNG transparent &middot; Max 5 MB</div>
                            </div>
                            <div id="dropSelected" style="display:none;align-items:center;justify-content:center;gap:.5rem;">
                                <i class="fas fa-check-circle" style="color:#27ae60;font-size:.9rem;"></i>
                                <span id="dropSelectedName" style="font-size:.78rem;color:#5C4033;font-weight:600;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                                <span style="font-size:.68rem;color:#9A7E6B;">&mdash; click to change</span>
                            </div>
                        </div>

                        <!-- ── Preview panel (hidden until image chosen) ── -->
                        <div id="imgPreviewPanel" style="display:none;margin-top:.75rem;border:1.5px solid rgba(200,161,101,.3);border-radius:.85rem;overflow:hidden;background:#fff;">
                            <!-- Preview header -->
                            <div style="background:linear-gradient(135deg,rgba(200,161,101,.12),rgba(200,161,101,.06));padding:.55rem 1rem;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(200,161,101,.2);">
                                <span style="font-size:.72rem;font-weight:700;color:#5C4033;text-transform:uppercase;letter-spacing:.06em;"><i class="fas fa-eye"></i> Preview</span>
                                <span style="font-size:.67rem;color:#9A7E6B;">This is how it will look in the gallery</span>
                            </div>
                            <!-- Character preview -->
                            <div style="display:flex;align-items:flex-end;justify-content:center;min-height:180px;padding:1rem;background:repeating-conic-gradient(#e0e0e0 0% 25%,#f8f8f8 0% 50%) 0 0/16px 16px;position:relative;">
                                <img id="prevCharImg" src="" alt="Preview"
                                     style="max-height:170px;max-width:100%;object-fit:contain;filter:drop-shadow(0 4px 16px rgba(0,0,0,.3));transition:opacity .25s;">
                                <!-- "Floor" line -->
                                <div style="position:absolute;bottom:0;left:0;right:0;height:3px;background:linear-gradient(90deg,transparent,rgba(200,161,101,.4),transparent);"></div>
                            </div>
                            <!-- File info -->
                            <div style="padding:.55rem 1rem;display:flex;align-items:center;justify-content:space-between;background:#fdfaf5;border-top:1px solid rgba(200,161,101,.15);">
                                <div>
                                    <div id="prevFileName" style="font-size:.75rem;font-weight:700;color:#3D2B1F;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></div>
                                    <div id="prevFileSize" style="font-size:.67rem;color:#9A7E6B;margin-top:.1rem;"></div>
                                </div>
                                <div style="display:flex;align-items:center;gap:.35rem;background:rgba(39,174,96,.1);border:1px solid rgba(39,174,96,.25);border-radius:20px;padding:.25rem .65rem;">
                                    <i class="fas fa-circle-check" style="color:#27ae60;font-size:.7rem;"></i>
                                    <span style="font-size:.7rem;font-weight:700;color:#1a5c35;">Ready to add</span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <button type="submit" id="submitBtn"
                            style="width:100%;padding:.75rem;background:linear-gradient(135deg,#C8A165,#A07842);color:#fff;border:none;border-radius:.6rem;font-size:.88rem;font-weight:700;cursor:pointer;letter-spacing:.04em;display:flex;align-items:center;justify-content:center;gap:.5rem;">
                        <i class="fas fa-plus"></i> Add Companion
                    </button>
                </form>
            </div>
        </div>

        <!-- Tip + How it works -->
        <div class="card" style="margin:0;">
            <div class="card-body" style="padding:1rem 1.1rem;">
                <div style="font-size:.78rem;font-weight:700;color:#5C4033;margin-bottom:.5rem;"><i class="fas fa-lightbulb" style="color:#C8A165;"></i> Tips for best results</div>
                <ul style="margin:0;padding-left:1.1rem;font-size:.78rem;color:#7A5C4A;line-height:1.8;">
                    <li>Use <strong>PNG with transparent background</strong></li>
                    <li>Full-body figure facing left or right</li>
                    <li>Recommended height: <strong>400–800 px</strong></li>
                    <li>No background? Try <a href="https://www.remove.bg" target="_blank" style="color:#C8A165;">remove.bg</a></li>
                    <li>Inactive companions are hidden from visitors</li>
                    <li><strong>Her / Him</strong> tab = selector in Art Walk</li>
                </ul>
            </div>
        </div>

    </div><!-- /left panel -->

    <!-- ════ RIGHT PANEL — Companions Grid ════ -->
    <div class="card" style="margin:0;">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;">
            <div class="card-title"><i class="fas fa-grid"></i> All Companions (<?php echo count($companions); ?>)</div>
            <div style="font-size:.75rem;color:#9A7E6B;">
                <i class="fas fa-circle" style="color:#22c55e;font-size:.5rem;"></i> Active &nbsp;
                <i class="fas fa-circle" style="color:#ccc;font-size:.5rem;"></i> Inactive
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($companions)): ?>
            <div style="text-align:center;padding:4rem 2rem;color:#9A7E6B;">
                <i class="fas fa-person-walking" style="font-size:3.5rem;opacity:.25;display:block;margin-bottom:1rem;"></i>
                <div style="font-weight:600;font-size:.95rem;">No companions yet</div>
                <div style="font-size:.82rem;margin-top:.4rem;">Use the form on the left to upload your first character.</div>
            </div>
            <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(155px,1fr));gap:1rem;">
                <?php foreach ($companions as $c): ?>
                <?php $imgUrl = BASE_URL . htmlspecialchars($c['image_path']); ?>
                <div style="border:1.5px solid <?php echo $c['is_active'] ? 'rgba(200,161,101,.35)' : 'rgba(0,0,0,.1)'; ?>;border-radius:.85rem;overflow:hidden;background:<?php echo $c['is_active'] ? '#fdf8f0' : '#f5f5f5'; ?>;opacity:<?php echo $c['is_active'] ? '1' : '.55'; ?>;transition:all .2s;position:relative;">
                    <!-- Gender badge -->
                    <div style="position:absolute;top:.4rem;left:.4rem;background:<?php echo $c['gender']==='girl'?'rgba(233,76,112,.15)':($c['gender']==='boy'?'rgba(59,130,246,.15)':'rgba(200,161,101,.15)'); ?>;color:<?php echo $c['gender']==='girl'?'#e94c70':($c['gender']==='boy'?'#3b82f6':'#C8A165'); ?>;font-size:.52rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:.12rem .4rem;border-radius:20px;">
                        <?php echo $c['gender'] === 'girl' ? 'Her' : ($c['gender'] === 'boy' ? 'Him' : 'Other'); ?>
                    </div>
                    <!-- Active dot -->
                    <div style="position:absolute;top:.5rem;right:.5rem;width:8px;height:8px;border-radius:50%;background:<?php echo $c['is_active'] ? '#22c55e' : '#ccc'; ?>;box-shadow:0 0 0 2px #fff;"></div>

                    <!-- Image -->
                    <div style="height:140px;display:flex;align-items:flex-end;justify-content:center;padding:.5rem;background:repeating-conic-gradient(#e8e8e8 0% 25%,#fff 0% 50%) 0 0/12px 12px;">
                        <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($c['name']); ?>"
                             style="max-height:135px;max-width:100%;object-fit:contain;filter:drop-shadow(0 2px 8px rgba(0,0,0,.3));"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <div style="display:none;align-items:flex-end;justify-content:center;height:135px;color:#ccc;font-size:2rem;"><i class="fas fa-image"></i></div>
                    </div>

                    <!-- Name + Actions -->
                    <div style="padding:.55rem .65rem;border-top:1px solid rgba(200,161,101,.15);">
                        <div style="font-size:.8rem;font-weight:700;color:#3D2B1F;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:.4rem;" title="<?php echo htmlspecialchars($c['name']); ?>">
                            <?php echo htmlspecialchars($c['name']); ?>
                        </div>
                        <div style="display:flex;gap:.3rem;">
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="companion_id" value="<?php echo $c['companion_id']; ?>">
                                <button type="submit"
                                        style="width:100%;padding:.3rem;border:1px solid <?php echo $c['is_active'] ? 'rgba(220,53,69,.3)' : 'rgba(25,135,84,.3)'; ?>;border-radius:.4rem;background:transparent;font-size:.62rem;color:<?php echo $c['is_active'] ? '#c0392b' : '#155724'; ?>;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.2rem;">
                                    <i class="fas fa-<?php echo $c['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                    <?php echo $c['is_active'] ? 'Hide' : 'Show'; ?>
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Delete this companion permanently?');" style="flex:1;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="companion_id" value="<?php echo $c['companion_id']; ?>">
                                <button type="submit"
                                        style="width:100%;padding:.3rem;border:1px solid rgba(220,53,69,.3);border-radius:.4rem;background:transparent;font-size:.62rem;color:#c0392b;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.2rem;">
                                    <i class="fas fa-trash"></i> Del
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div><!-- /right panel -->

</div><!-- /two-panel -->

<script>
function previewImg(input) {
    var file = input.files[0];
    if (!file) return;

    /* Update drop zone — show filename instead of placeholder */
    document.getElementById('dropMsg').style.display      = 'none';
    document.getElementById('dropSelected').style.display = 'flex';
    document.getElementById('dropSelectedName').textContent = file.name;

    /* Format size */
    var kb = file.size / 1024;
    var sizeStr = kb >= 1024 ? (kb/1024).toFixed(1) + ' MB' : kb.toFixed(0) + ' KB';

    /* Show preview panel */
    var reader = new FileReader();
    reader.onload = function(e) {
        var panel = document.getElementById('imgPreviewPanel');
        var img   = document.getElementById('prevCharImg');
        img.style.opacity = '0';
        img.src = e.target.result;
        img.onload = function() {
            img.style.opacity = '1';
        };
        document.getElementById('prevFileName').textContent = file.name;
        document.getElementById('prevFileSize').textContent = sizeStr + ' · ' + img.naturalWidth + '×' + img.naturalHeight + ' px';
        panel.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

/* Drag-and-drop highlight */
var dz = document.getElementById('dropZone');
if (dz) {
    dz.addEventListener('dragover', function(e){
        e.preventDefault();
        dz.style.borderColor = '#C8A165';
        dz.style.background  = '#faf0dc';
    });
    dz.addEventListener('dragleave', function(){
        dz.style.borderColor = 'rgba(200,161,101,.5)';
        dz.style.background  = '#fdf8f0';
    });
    dz.addEventListener('drop', function(e){
        e.preventDefault();
        dz.style.borderColor = 'rgba(200,161,101,.5)';
        dz.style.background  = '#fdf8f0';
        var fi = document.getElementById('imageInput');
        fi.files = e.dataTransfer.files;
        previewImg(fi);
    });
}
</script>

<?php require_once 'footer.php'; ob_end_flush(); ?>
