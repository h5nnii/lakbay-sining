<?php
/**
 * My Profile — Artist Portal
 */
$pageTitle = 'My Profile';
require_once 'header.php';

$message = null;
$uploadDir = __DIR__ . '/../assets/uploads/profiles/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'full_name'           => trim($_POST['full_name'] ?? ''),
        'biography'           => trim($_POST['biography'] ?? ''),
        'contact_information' => trim($_POST['contact_information'] ?? ''),
        'phone'               => trim($_POST['phone'] ?? ''),
        'portfolio_url'       => trim($_POST['portfolio_url'] ?? ''),
        'specialization'      => trim($_POST['specialization'] ?? ''),
        'facebook_url'        => trim($_POST['facebook_url'] ?? ''),
        'instagram_url'       => trim($_POST['instagram_url'] ?? ''),
        'messenger_url'       => trim($_POST['messenger_url'] ?? ''),
        'years_experience'    => (int)($_POST['years_experience'] ?? 0) ?: null,
        'birthday'            => !empty($_POST['birthday']) ? $_POST['birthday'] : null,
        'awards'              => trim($_POST['awards'] ?? ''),
        'exhibitions'         => trim($_POST['exhibitions'] ?? ''),
    ];

    $errors = [];
    if (empty($data['full_name'])) $errors[] = 'Name is required.';

    // Profile image upload
    if (!empty($_FILES['profile_image']['name']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) {
            $errors[] = 'Profile image must be JPG, PNG, or WEBP.';
        } elseif ($_FILES['profile_image']['size'] > 3145728) {
            $errors[] = 'Profile image must be smaller than 3 MB.';
        } else {
            $fn = 'profile_' . $artistId . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadDir . $fn)) {
                $data['profile_image'] = 'assets/uploads/profiles/' . $fn;
            }
        }
    }

    // Cover photo upload
    if (!empty($_FILES['cover_photo']['name']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['cover_photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) {
            $errors[] = 'Cover photo must be JPG, PNG, or WEBP.';
        } elseif ($_FILES['cover_photo']['size'] > 5242880) {
            $errors[] = 'Cover photo must be smaller than 5 MB.';
        } else {
            $fn = 'cover_' . $artistId . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $uploadDir . $fn)) {
                $data['cover_photo'] = 'assets/uploads/profiles/' . $fn;
            }
        }
    }

    if (empty($errors)) {
        $result = $portal->updateProfile($artistId, $_SESSION['user_id'], $data);
        if ($result['success']) {
            $_SESSION['full_name'] = $data['full_name'];
            $message = ['type'=>'success','text'=>'Profile updated successfully!'];
            // Refresh artist data
            $artist = $portal->getArtistByUserId($_SESSION['user_id']);
        } else {
            $message = ['type'=>'error','text'=>'Failed to update profile: ' . ($result['message']??'')];
        }
    } else {
        $message = ['type'=>'error','text'=>implode(' ', $errors)];
    }
}

// Refresh after save
$artist = $portal->getArtistByUserId($_SESSION['user_id']);
$stats  = $portal->getArtistStats($artistId);
$av     = $artist['profile_image'] ?? '';
$cover  = $artist['cover_photo']   ?? '';
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title"><i class="fas fa-user-circle"></i> My Profile</h1>
        <div class="ap-breadcrumb"><a href="dashboard.php">Dashboard</a> <i class="fas fa-chevron-right fa-xs"></i> My Profile</div>
    </div>
</div>

<?php if ($message): ?>
    <div class="ap-alert <?php echo $message['type']; ?>" data-auto-dismiss>
        <div class="ap-alert-icon"><i class="fas <?php echo $message['type']==='success'?'fa-check':'fa-triangle-exclamation'; ?>"></i></div>
        <div class="ap-alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<!-- Profile Card Header -->
<div class="ap-profile-card" style="background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(92,64,51,0.12);overflow:visible;margin-bottom:2rem;">

    <!-- Cover photo (220px, rounded top corners) -->
    <div class="ap-prof-cover" style="width:100%;height:220px;background:linear-gradient(135deg,#3D2B1F 0%,#5C4033 50%,#9B7653 100%);border-radius:16px 16px 0 0;overflow:hidden;">
        <?php if ($cover && file_exists(__DIR__.'/../'.ltrim($cover,'/'))): ?>
            <img src="<?php echo BASE_URL.ltrim(htmlspecialchars($cover),'/'); ?>" alt="Cover" style="width:100%;height:100%;object-fit:cover;">
        <?php endif; ?>
    </div>

    <!--
      Single flex row: [avatar] [name/info flex:1] [stats]
      margin-top:-60px  → the whole row lifts 60px into the cover.
      Avatar (120px tall) is thus 60px inside cover + 60px below = straddles the edge.
      name div & stats div use padding-top:68px to push their TEXT below the cover line,
      while still being in the same flex row (so they're beside the avatar, not under it).
    -->
    <div class="ap-prof-row" style="
        display:flex;
        align-items:flex-start;
        gap:0;
        padding:0 1.75rem 1.5rem;
        margin-top:-60px;
        position:relative;
        z-index:3;
    ">
        <!-- Avatar circle -->
        <div class="ap-profile-av" style="
            width:120px;height:120px;border-radius:50%;
            border:4px solid #fff;overflow:hidden;
            background:#EDE5D0;
            display:flex;align-items:center;justify-content:center;
            font-size:2.8rem;color:#9B7653;
            box-shadow:0 4px 20px rgba(61,43,31,0.3);
            flex-shrink:0;
        ">
            <?php if ($av && file_exists(__DIR__.'/../'.ltrim($av,'/'))): ?>
                <img src="<?php echo BASE_URL.ltrim(htmlspecialchars($av),'/'); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <span style="font-family:'Playfair Display',serif;font-weight:700;"><?php echo $artistInit; ?></span>
            <?php endif; ?>
        </div>

        <!-- Name / info — flex:1 takes remaining width; padding-top clears below the cover -->
        <div class="ap-prof-info" style="flex:1;padding-top:68px;padding-left:1rem;min-width:0;">
            <h2 style="font-size:1.25rem;font-weight:700;color:#5C4033;margin:0 0 .2rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?php echo htmlspecialchars($artist['full_name']??''); ?>
            </h2>
            <div class="ap-prof-email" style="font-size:.82rem;color:#9A7E6B;margin-top:.18rem;">
                <i class="fas fa-envelope" style="color:#9B7653;margin-right:.3rem;"></i><?php echo htmlspecialchars($artist['email']??''); ?>
            </div>
            <?php if (!empty($artist['specialization'])): ?>
                <div style="font-size:.82rem;color:#6B4F3A;margin-top:.15rem;">
                    <i class="fas fa-paintbrush" style="color:#C8A165;margin-right:.3rem;"></i><?php echo htmlspecialchars($artist['specialization']); ?>
                </div>
            <?php endif; ?>
            <div style="margin-top:.55rem;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                <span class="badge badge-verified"><i class="fas fa-check"></i> Verified Artist</span>
                <span style="font-size:.72rem;color:#9A7E6B;">Member since <?php echo date('F Y', strtotime($artist['joined_at']??'now')); ?></span>
            </div>
        </div>

        <!-- Stats: flex-shrink:0 keeps them on the right; padding-top aligns with name -->
        <div class="ap-prof-stats" style="display:flex;gap:2rem;flex-shrink:0;padding-top:72px;padding-left:1rem;">
            <div style="text-align:center;">
                <div style="font-size:1.55rem;font-weight:700;color:#5C4033;line-height:1.1;"><?php echo $stats['total']; ?></div>
                <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;color:#9A7E6B;margin-top:.15rem;">Artworks</div>
            </div>
            <div style="text-align:center;">
                <div style="font-size:1.55rem;font-weight:700;color:#27AE60;line-height:1.1;"><?php echo $stats['approved']; ?></div>
                <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;color:#9A7E6B;margin-top:.15rem;">Approved</div>
            </div>
            <div style="text-align:center;">
                <div style="font-size:1.55rem;font-weight:700;color:#9B7653;line-height:1.1;"><?php echo $stats['featured']; ?></div>
                <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;color:#9A7E6B;margin-top:.15rem;">Featured</div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Form -->
<form method="POST" enctype="multipart/form-data">
<div class="two-col">
    <!-- LEFT -->
    <div>
        <!-- Basic Info -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-user"></i> Basic Information</div></div>
            <div class="ap-card-body">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="req">*</span></label>
                    <input type="text" name="full_name" class="form-control" required
                           value="<?php echo htmlspecialchars($artist['full_name']??''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Artistic Specialization</label>
                    <input type="text" name="specialization" class="form-control"
                           placeholder="e.g. Oil Painting, Sculpture, Traditional Craft"
                           value="<?php echo htmlspecialchars($artist['specialization']??''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Years of Experience</label>
                    <input type="number" name="years_experience" class="form-control" min="0" max="99"
                           placeholder="e.g. 5"
                           value="<?php echo htmlspecialchars($artist['years_experience']??''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-birthday-cake" style="color:var(--gold);margin-right:0.4rem;"></i>Birthday</label>
                    <input type="date" name="birthday" class="form-control"
                           value="<?php echo htmlspecialchars($artist['birthday']??''); ?>">
                    <small class="text-muted" style="font-size:0.75rem;opacity:0.65;">Shown on your public profile. A little surprise awaits on your special day! 🎂</small>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Biography</label>
                    <textarea name="biography" class="form-control" rows="5"
                              placeholder="Tell the world about yourself and your art…"><?php echo htmlspecialchars($artist['biography']??''); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Contact Info -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-address-card"></i> Contact Information</div></div>
            <div class="ap-card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <div class="input-icon-wrap">
                            <i class="fas fa-phone input-icon"></i>
                            <input type="text" name="phone" class="form-control"
                                   placeholder="+63 9xx xxx xxxx"
                                   value="<?php echo htmlspecialchars($artist['phone']??''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Address / Location</label>
                        <div class="input-icon-wrap">
                            <i class="fas fa-location-dot input-icon"></i>
                            <input type="text" name="contact_information" class="form-control"
                                   placeholder="San Juan, Batangas"
                                   value="<?php echo htmlspecialchars($artist['contact_information']??''); ?>">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Website / Portfolio URL</label>
                    <div class="input-icon-wrap">
                        <i class="fas fa-globe input-icon"></i>
                        <input type="url" name="portfolio_url" class="form-control"
                               placeholder="https://yourportfolio.com"
                               value="<?php echo htmlspecialchars($artist['portfolio_url']??''); ?>">
                    </div>
                </div>
                <div class="form-grid mb-0">
                    <div class="form-group mb-0">
                        <label class="form-label">Facebook</label>
                        <div class="input-icon-wrap">
                            <i class="fab fa-facebook input-icon"></i>
                            <input type="url" name="facebook_url" class="form-control"
                                   placeholder="https://facebook.com/yourpage"
                                   value="<?php echo htmlspecialchars($artist['facebook_url']??''); ?>">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Instagram</label>
                        <div class="input-icon-wrap">
                            <i class="fab fa-instagram input-icon"></i>
                            <input type="url" name="instagram_url" class="form-control"
                                   placeholder="https://instagram.com/yourhandle"
                                   value="<?php echo htmlspecialchars($artist['instagram_url']??''); ?>">
                        </div>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Messenger</label>
                    <div class="input-icon-wrap">
                        <i class="fab fa-facebook-messenger input-icon"></i>
                        <input type="url" name="messenger_url" class="form-control"
                               placeholder="https://m.me/yourname"
                               value="<?php echo htmlspecialchars($artist['messenger_url']??''); ?>">
                    </div>
                    <div class="form-help">Enter your Messenger link (e.g. m.me/yourpage)</div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT -->
    <div>
        <!-- Photos -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-camera"></i> Photos</div></div>
            <div class="ap-card-body">
                <div class="form-group">
                    <label class="form-label">Profile Picture</label>
                    <?php if ($av && file_exists(__DIR__.'/../'.ltrim($av,'/'))): ?>
                        <div style="width:80px;height:80px;border-radius:50%;overflow:hidden;border:2px solid var(--gold);margin-bottom:0.65rem;">
                            <img src="<?php echo BASE_URL.ltrim(htmlspecialchars($av),'/'); ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="profile_image" class="form-control" accept="image/*" style="font-size:0.82rem;">
                    <div class="form-help">JPG/PNG/WEBP, max 3 MB. Square images work best.</div>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Cover Photo</label>
                    <?php if ($cover && file_exists(__DIR__.'/../'.ltrim($cover,'/'))): ?>
                        <div style="width:100%;height:80px;border-radius:var(--radius-md);overflow:hidden;border:1px solid var(--border);margin-bottom:0.65rem;">
                            <img src="<?php echo BASE_URL.ltrim(htmlspecialchars($cover),'/'); ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="cover_photo" class="form-control" accept="image/*" style="font-size:0.82rem;">
                    <div class="form-help">Recommended 1200×400px, max 5 MB.</div>
                </div>
            </div>
        </div>

        <!-- Awards & Exhibitions -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-trophy"></i> Awards &amp; Exhibitions</div></div>
            <div class="ap-card-body">
                <div class="form-group">
                    <label class="form-label">Awards &amp; Recognition</label>
                    <!-- Hidden textarea — JS populates this from the bullet list before submit -->
                    <textarea name="awards" class="bullet-hidden-ta" style="display:none;"
                              placeholder="List your awards and recognitions…"><?php echo htmlspecialchars($artist['awards']??''); ?></textarea>
                    <div class="bullet-list-ui" data-placeholder="e.g. Best Artist Award 2025"></div>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Exhibitions &amp; Shows</label>
                    <textarea name="exhibitions" class="bullet-hidden-ta" style="display:none;"
                              placeholder="List exhibitions you have participated in…"><?php echo htmlspecialchars($artist['exhibitions']??''); ?></textarea>
                    <div class="bullet-list-ui" data-placeholder="e.g. Anihan sa San Juan 2025"></div>
                </div>
            </div>
        </div>

        <!-- Save -->
        <div class="ap-card">
            <div class="ap-card-body">
                <button type="submit" class="btn btn-gold btn-block">
                    <i class="fas fa-floppy-disk"></i> Save Profile
                </button>
            </div>
        </div>
    </div>
</div>
</form>

<style>
.bullet-list-ui { margin-top:.15rem; }
.bullet-row {
    display:flex; align-items:center; gap:.45rem; margin-bottom:.4rem;
}
.bullet-dot {
    color:#C8A165; font-size:1.1rem; flex-shrink:0; line-height:1;
    user-select:none;
}
.bullet-row input[type=text] {
    flex:1; border:1px solid rgba(200,161,101,0.35);
    border-radius:8px; padding:.42rem .7rem;
    font-size:.88rem; color:#2C1810;
    background:#fff; transition:border-color .2s;
    font-family:'Lato',sans-serif;
}
.bullet-row input[type=text]:focus {
    outline:none; border-color:#C8A165;
    box-shadow:0 0 0 3px rgba(200,161,101,0.12);
}
.bullet-remove {
    background:none; border:none; cursor:pointer;
    color:#c0a080; font-size:1rem; padding:0 .2rem;
    line-height:1; flex-shrink:0; border-radius:50%;
    width:22px; height:22px; display:flex; align-items:center; justify-content:center;
    transition:background .15s,color .15s;
}
.bullet-remove:hover { background:rgba(192,57,43,.08); color:#c0392b; }
.bullet-add-btn {
    margin-top:.25rem;
    background:none;
    border:1px dashed rgba(200,161,101,0.55);
    color:#9B7653; border-radius:8px;
    padding:.3rem .85rem; font-size:.78rem;
    cursor:pointer; transition:all .2s;
}
.bullet-add-btn:hover { background:rgba(200,161,101,0.08); border-color:#C8A165; }

/* ── Profile header: stack photo, info and stats on narrow screens ── */
.ap-prof-email { overflow-wrap:break-word; word-break:break-all; }
@media (max-width: 900px) {
    .ap-prof-row   { flex-wrap:wrap; }
    .ap-prof-stats { width:100%; padding-top:1rem !important; padding-left:0 !important; justify-content:flex-start; }
}
@media (max-width: 600px) {
    .ap-prof-cover { height:150px !important; }
    .ap-prof-row   { flex-direction:column; align-items:center !important; text-align:center; padding:0 1rem 1.25rem !important; margin-top:-55px !important; }
    .ap-prof-row .ap-profile-av { width:110px !important; height:110px !important; }
    .ap-prof-info  { width:100%; padding:0.75rem 0 0 !important; }
    .ap-prof-info h2 { white-space:normal !important; }
    .ap-prof-info > div:last-child { justify-content:center; }
    .ap-prof-stats { justify-content:center; gap:0 !important; border-top:1px solid rgba(200,161,101,0.2); margin-top:1rem; padding-top:0.9rem !important; }
    .ap-prof-stats > div { flex:1; }
}
</style>

<script>
(function(){
    function initBulletUI(taEl, uiEl) {
        var placeholder = uiEl.dataset.placeholder || 'Add an item…';
        var raw   = (taEl.value || '').trim();
        var items = raw ? raw.split('\n').filter(function(s){ return s.trim(); }) : [];

        var listDiv = document.createElement('div');

        function syncHidden() {
            var inputs = listDiv.querySelectorAll('input[type=text]');
            taEl.value = Array.from(inputs)
                .map(function(i){ return i.value.trim(); })
                .filter(Boolean)
                .join('\n');
        }

        function createRow(val) {
            var row = document.createElement('div');
            row.className = 'bullet-row';

            var dot = document.createElement('span');
            dot.className = 'bullet-dot';
            dot.textContent = '•';

            var inp = document.createElement('input');
            inp.type = 'text';
            inp.value = val || '';
            inp.placeholder = placeholder;

            var rm = document.createElement('button');
            rm.type = 'button';
            rm.className = 'bullet-remove';
            rm.title = 'Remove';
            rm.innerHTML = '&times;';
            rm.addEventListener('click', function(){
                row.remove();
                // keep at least one empty row
                if (!listDiv.querySelector('.bullet-row')) {
                    listDiv.appendChild(createRow(''));
                }
                syncHidden();
            });

            inp.addEventListener('input', syncHidden);
            inp.addEventListener('keydown', function(e){
                if (e.key === 'Enter') {
                    e.preventDefault();
                    var next = createRow('');
                    row.insertAdjacentElement('afterend', next);
                    next.querySelector('input').focus();
                    syncHidden();
                }
                // Backspace on empty row removes it
                if (e.key === 'Backspace' && inp.value === '') {
                    var prev = row.previousElementSibling;
                    if (prev && prev.classList.contains('bullet-row')) {
                        e.preventDefault();
                        row.remove();
                        prev.querySelector('input').focus();
                        syncHidden();
                    }
                }
            });

            row.appendChild(dot);
            row.appendChild(inp);
            row.appendChild(rm);
            return row;
        }

        // Populate existing items (or one blank row)
        (items.length ? items : ['']).forEach(function(item){
            listDiv.appendChild(createRow(item));
        });

        // "+ Add another" button
        var addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.className = 'bullet-add-btn';
        addBtn.innerHTML = '<i class="fas fa-plus" style="font-size:.7rem;margin-right:.3rem;"></i>Add another';
        addBtn.addEventListener('click', function(){
            var row = createRow('');
            listDiv.appendChild(row);
            row.querySelector('input').focus();
        });

        uiEl.appendChild(listDiv);
        uiEl.appendChild(addBtn);

        // Sync before form submit
        var form = taEl.closest('form');
        if (form) {
            form.addEventListener('submit', syncHidden);
        }
    }

    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.bullet-hidden-ta').forEach(function(ta){
            var ui = ta.nextElementSibling;
            if (ui && ui.classList.contains('bullet-list-ui')) {
                initBulletUI(ta, ui);
            }
        });
    });
})();
</script>

<?php require_once 'footer.php'; ?>
