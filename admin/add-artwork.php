<?php
/**
 * Add Artwork — Super Admin
 * Allows the admin to upload artwork on behalf of:
 *   (a) an existing registered artist, or
 *   (b) a community contributor who is NOT in the system
 *       (e.g. BJMP inmates, unserved-community members)
 */

// Buffer all output so PHP header() / Location redirect works even after
// header.php has output HTML. Without this, the redirect is silently ignored
// (headers already sent) and the user sees a blank page after submit.
ob_start();

$pageTitle = 'Add Artwork';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$db       = getDB();
$auditLog = new AuditLog();

/* ── Ensure community-contributor columns exist ──────────────────── */
// ADD COLUMN only — no MODIFY. MODIFY acquires a metadata lock and can
// time out on shared hosting. We use artist_id = 0 for community artworks
// instead of NULL, which satisfies the NOT NULL constraint without touching
// the column definition.
try { $db->exec("ALTER TABLE tbl_artworks ADD COLUMN contributor_name  VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $db->exec("ALTER TABLE tbl_artworks ADD COLUMN contributor_group VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $db->exec("ALTER TABLE tbl_artworks ADD COLUMN added_by_admin    TINYINT(1) NOT NULL DEFAULT 0"); } catch(Exception $e){}

/* ── Fetch categories ────────────────────────────────────────────── */
try {
    $r = $db->query("SELECT category_id, category_name FROM tbl_categories ORDER BY category_name");
    $categories = $r ? $r->fetchAll() : [];
} catch (Exception $e) { $categories = []; }

/* ── Fetch approved artists for dropdown ─────────────────────────── */
try {
    $r = $db->query("
        SELECT ar.artist_id, u.full_name
        FROM tbl_artists ar
        JOIN tbl_users u ON ar.user_id = u.user_id
        WHERE ar.verification_status = 'Verified'
        ORDER BY u.full_name ASC
    ");
    $artists = $r ? $r->fetchAll() : [];
} catch (Exception $e) { $artists = []; }

$message = null;

/* ══ POST handler ═════════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $contribType  = $_POST['contributor_type'] ?? 'artist';   // 'artist' | 'community'
    $artistId     = ($contribType === 'artist') ? (int)($_POST['artist_id'] ?? 0) : null;
    $contribName  = trim($_POST['contributor_name']  ?? '');
    $contribGroup = trim($_POST['contributor_group'] ?? '');

    $title       = trim($_POST['title']        ?? '');
    $description = trim($_POST['description']  ?? '');
    $catId       = (int)($_POST['category_id'] ?? 0);
    $medium      = trim($_POST['medium']       ?? '');
    $location    = trim($_POST['location']     ?? '');
    $story       = trim($_POST['story_behind'] ?? '');
    $cultural    = trim($_POST['cultural_significance'] ?? '');
    $tags        = trim($_POST['tags']         ?? '');
    $dateCr      = !empty($_POST['date_created']) ? $_POST['date_created'] : null;

    /* Dimensions */
    $shape  = trim($_POST['artwork_shape'] ?? '');
    $dimW   = (isset($_POST['dim_width'])    && is_numeric($_POST['dim_width']))    ? (float)$_POST['dim_width']    : null;
    $dimH   = (isset($_POST['dim_height'])   && is_numeric($_POST['dim_height']))   ? (float)$_POST['dim_height']   : null;
    $dimD   = (isset($_POST['dim_diameter']) && is_numeric($_POST['dim_diameter'])) ? (float)$_POST['dim_diameter'] : null;

    function buildDims($shape, $w, $h, $d) {
        if (in_array($shape, ['Rectangle','Square']) && $w > 0 && $h > 0) return "$w × $h in";
        if ($shape === 'Circle' && $d > 0) return "Diameter: {$d} in";
        return '';
    }
    $dimensions = buildDims($shape, $dimW, $dimH, $dimD);

    /* Validation */
    $errors = [];
    if ($contribType === 'artist' && $artistId <= 0)  $errors[] = 'Please select a registered artist.';
    if ($contribType === 'community' && $contribName === '') $errors[] = 'Contributor name is required.';
    if ($title  === '')  $errors[] = 'Artwork title is required.';
    if ($catId  <= 0)   $errors[] = 'Please select a category.';

    /* Image upload */
    $imageUrl = null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../assets/uploads/artworks/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $errors[] = 'Only JPG, PNG, GIF, WEBP images are allowed.';
        } elseif ($_FILES['image']['size'] > 10485760) {
            $errors[] = 'Image must be smaller than 10 MB.';
        } else {
            $filename = uniqid('adm_art_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                $imageUrl = 'assets/uploads/artworks/' . $filename;
            } else {
                $errors[] = 'Image upload failed — check folder permissions.';
            }
        }
    } else {
        $errors[] = 'Please upload an artwork image.';
    }

    if (empty($errors)) {
        /*
         * Phase 1 — Minimal INSERT using only columns confirmed to exist
         * on every deployment (same set used by Artwork.php SELECT).
         *
         * Community contributor artworks use artist_id = 0 instead of NULL.
         * This satisfies the NOT NULL constraint without any schema change.
         * artist_id = 0 has no matching row in tbl_artists, so LEFT JOINs
         * return NULL for all artist columns — identical behaviour to NULL.
         * PHP's empty(0) = true, so all community-detection checks still work.
         * FK checks are disabled for that one INSERT so MySQL accepts id = 0.
         */
        $insertArtistId = ($contribType === 'community') ? 0 : $artistId;
        try {
            if ($contribType === 'community') {
                $db->exec("SET FOREIGN_KEY_CHECKS=0");
            }
            $stmt = $db->prepare("
                INSERT INTO tbl_artworks
                    (artist_id, title, description, category_id, image_url,
                     status, approved_by, approval_date,
                     added_by_admin, contributor_name, contributor_group, created_at)
                VALUES
                    (?, ?, ?, ?, ?,
                     'Approved', ?, NOW(),
                     1, ?, ?, NOW())
            ");
            $stmt->execute([
                $insertArtistId, $title, $description, $catId, $imageUrl,
                $_SESSION['user_id'] ?? null,
                ($contribType === 'community' ? $contribName  : null),
                ($contribType === 'community' ? $contribGroup : null),
            ]);
            if ($contribType === 'community') {
                $db->exec("SET FOREIGN_KEY_CHECKS=1");
            }
        } catch (Exception $e) {
            try { $db->exec("SET FOREIGN_KEY_CHECKS=1"); } catch(Exception $e2){}
            $message = ['type' => 'danger', 'text' => 'Database error while saving: ' . $e->getMessage()];
            goto render_page;
        }
        $newId = (int)$db->lastInsertId();

        /*
         * Phase 2 — Try to fill optional columns that may or may not exist
         * on this DB. Each runs in its own try-catch so a missing column
         * silently skips rather than crashing.
         */
        $optFields = [
            'medium'                => $medium,
            'artwork_shape'         => $shape ?: null,
            'dim_width'             => ($shape !== 'Circle' ? $dimW : null),
            'dim_height'            => ($shape !== 'Circle' ? $dimH : null),
            'dim_diameter'          => ($shape === 'Circle'  ? $dimD : null),
            'dimensions'            => $dimensions ?: null,
            'date_created'          => $dateCr,
            'location'              => $location ?: null,
            'story_behind'          => $story ?: null,
            'cultural_significance' => $cultural ?: null,
            'tags'                  => $tags ?: null,
        ];
        foreach ($optFields as $col => $val) {
            if ($val === null || $val === '') continue;
            try {
                $db->prepare("UPDATE tbl_artworks SET `{$col}` = ? WHERE artwork_id = ?")
                   ->execute([$val, $newId]);
            } catch (Exception $e) { /* column doesn't exist on this DB — skip */ }
        }

        /* Notify artist if assigned */
        if ($artistId) {
            try {
                $row = $db->prepare("SELECT user_id FROM tbl_artists WHERE artist_id = ?");
                $row->execute([$artistId]);
                $uid = $row->fetchColumn();
                if ($uid) {
                    ArtistPortal::createNotification(
                        $uid,
                        'Artwork Added by Admin',
                        'The administrator added and published an artwork on your behalf: "' . htmlspecialchars($title) . '".',
                        'artwork_approved',
                        $newId
                    );
                }
            } catch (Exception $e) {}
        }

        $displayName = $artistId
            ? 'Registered Artist'
            : ($contribName . ($contribGroup ? ' (' . $contribGroup . ')' : ''));

        $auditLog->logAction(
            'Admin Added Artwork',
            'Manage Artworks',
            'Artwork ID: ' . $newId . ' — Contributor: ' . $displayName
        );

        header('Location: artworks.php?added=' . urlencode('"' . $title . '" has been published.'));
        exit;
    }

    $message = ['type' => 'danger', 'text' => implode(' ', $errors)];
}

/* Current form values (re-display on error) */
render_page:
$fContribType  = $_POST['contributor_type']  ?? 'artist';
$fShape        = $_POST['artwork_shape']     ?? '';
$fDimW         = $_POST['dim_width']         ?? '';
$fDimH         = $_POST['dim_height']        ?? '';
$fDimD         = $_POST['dim_diameter']      ?? '';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-plus-circle"></i> Add Artwork</h1>
        <p class="page-subtitle">Publish an artwork on behalf of a registered artist or a community contributor</p>
    </div>
    <a href="artworks.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Artworks</a>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $message['type']; ?>">
    <div class="alert-icon"><i class="fas fa-triangle-exclamation"></i></div>
    <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
</div>
<?php endif; ?>

<style>
/* Contributor toggle */
.contrib-toggle { display:flex; gap:.75rem; margin-bottom:1.25rem; }
.contrib-option { flex:1; }
.contrib-option input[type=radio] { display:none; }
.contrib-option label {
    display:flex; align-items:center; gap:.75rem;
    padding:1rem 1.2rem; border:2px solid #E0D4C0; border-radius:10px;
    cursor:pointer; transition:all .18s; background:#FDFAF5;
    font-size:.88rem; font-weight:600; color:#5C4033;
}
.contrib-option label .co-icon {
    width:38px; height:38px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    background:#EDE0CC; color:#8B6914; font-size:1rem; flex-shrink:0;
    transition:all .18s;
}
.contrib-option input:checked + label {
    border-color:#C8A165; background:#FDF8EE;
    box-shadow:0 0 0 3px rgba(200,161,101,.2);
}
.contrib-option input:checked + label .co-icon {
    background:#C8A165; color:#fff;
}
.contrib-option label .co-text strong { display:block; font-size:.88rem; }
.contrib-option label .co-text span { font-size:.72rem; color:#8B7B6A; font-weight:400; }

/* Community badge */
.community-tag {
    display:inline-flex;align-items:center;gap:.35rem;
    background:rgba(200,161,101,.15);border:1px solid rgba(200,161,101,.4);
    color:#7A5010;font-size:.72rem;font-weight:700;
    padding:.25rem .7rem;border-radius:20px;letter-spacing:.04em;
}

/* Dimension widget (same as artist portal) */
.dim-input-group { display:flex;align-items:center;gap:.5rem; }
.dim-input-group .form-control { flex:1;min-width:0; }
.dim-unit { font-size:.8rem;color:var(--text-muted);white-space:nowrap;font-style:italic; }
.dim-fields { overflow:hidden;transition:max-height .3s ease,opacity .25s ease; }
.dim-fields.hidden { max-height:0!important;opacity:0;pointer-events:none; }
.dim-fields.visible { max-height:200px;opacity:1; }
.dim-preview-box {
    display:flex;align-items:center;gap:.5rem;
    background:rgba(200,161,101,.1);border:1px solid rgba(200,161,101,.35);
    border-radius:.5rem;padding:.55rem .85rem;
    font-size:.83rem;color:var(--wood-dark);margin-top:.6rem;
}
.dim-preview-box i { color:var(--gold-dark); }
.dim-preview-box strong { font-weight:700;letter-spacing:.02em; }
.dim-err { font-size:.75rem;color:#B91C1C;margin-top:.3rem;display:none; }
.dim-err.show { display:block; }
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance:none;margin:0; }
input[type="number"] { -moz-appearance:textfield; }

/* Upload zone */
.upload-zone {
    border:3px dashed rgba(200,161,101,.5); border-radius:12px;
    padding:2rem 1rem; text-align:center; cursor:pointer;
    background:#FDFAF5; transition:all .2s; position:relative;
}
.upload-zone:hover, .upload-zone.dragover { border-color:#C8A165; background:#FDF0DC; }
.upload-zone input[type=file] {
    position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;
}
.upload-zone-icon { font-size:2.2rem;color:rgba(200,161,101,.6);margin-bottom:.5rem; }
.upload-preview { margin-top:1rem;border-radius:10px;overflow:hidden;display:none; }
.upload-preview img { width:100%;height:220px;object-fit:cover;display:block; }

/* Note box */
.note-box {
    background:rgba(200,161,101,.08);border:1.5px solid rgba(200,161,101,.3);
    border-radius:10px;padding:1rem 1.1rem;font-size:.8rem;color:#6A4E2A;line-height:1.75;
}
.note-box strong { color:#5C3A1E; }
</style>

<form method="POST" enctype="multipart/form-data" id="addArtForm">
<div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start;">

<!-- ════ LEFT COLUMN ════════════════════════════════════════════ -->
<div style="display:flex;flex-direction:column;gap:1.25rem;">

    <!-- Contributor -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-user-circle"></i> Who is the Artwork Creator?</div>
        </div>
        <div class="card-body">

            <div class="contrib-toggle">
                <div class="contrib-option">
                    <input type="radio" name="contributor_type" id="ct_artist" value="artist"
                           <?php echo $fContribType !== 'community' ? 'checked' : ''; ?>
                           onchange="toggleContrib(this.value)">
                    <label for="ct_artist">
                        <div class="co-icon"><i class="fas fa-palette"></i></div>
                        <div class="co-text">
                            <strong>Registered Artist</strong>
                            <span>Already has an account on Lakbay Sining</span>
                        </div>
                    </label>
                </div>
                <div class="contrib-option">
                    <input type="radio" name="contributor_type" id="ct_community" value="community"
                           <?php echo $fContribType === 'community' ? 'checked' : ''; ?>
                           onchange="toggleContrib(this.value)">
                    <label for="ct_community">
                        <div class="co-icon"><i class="fas fa-people-group"></i></div>
                        <div class="co-text">
                            <strong>Community Contributor</strong>
                            <span>Not registered — BJMP, community group, etc.</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Registered artist dropdown -->
            <div id="artistSelect" style="display:<?php echo $fContribType !== 'community' ? 'block' : 'none'; ?>;">
                <label class="form-label">Select Artist <span style="color:#c0392b;">*</span></label>
                <select name="artist_id" class="form-control">
                    <option value="">— Choose a registered artist —</option>
                    <?php foreach ($artists as $a): ?>
                    <option value="<?php echo $a['artist_id']; ?>"
                        <?php echo (($_POST['artist_id'] ?? 0) == $a['artist_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($a['full_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Community contributor fields -->
            <div id="communityFields" style="display:<?php echo $fContribType === 'community' ? 'block' : 'none'; ?>;">
                <div class="note-box" style="margin-bottom:.9rem;">
                    <strong>🤝 Community Bridge</strong><br>
                    This artwork will be published on behalf of a contributor who is not part of the organization.
                    Their name and community will be credited on the gallery.
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;">
                    <div>
                        <label class="form-label">Contributor Name <span style="color:#c0392b;">*</span></label>
                        <input type="text" name="contributor_name" class="form-control"
                               placeholder="e.g. Juan dela Cruz"
                               value="<?php echo htmlspecialchars($_POST['contributor_name'] ?? ''); ?>">
                        <div class="form-help">Individual's name or alias</div>
                    </div>
                    <div>
                        <label class="form-label">Community / Group</label>
                        <input type="text" name="contributor_group" class="form-control"
                               placeholder="e.g. BJMP San Juan"
                               value="<?php echo htmlspecialchars($_POST['contributor_group'] ?? ''); ?>">
                        <div class="form-help">Organization, facility, or community</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Artwork Info -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-info-circle"></i> Artwork Information</div>
        </div>
        <div class="card-body">

            <div class="form-group">
                <label class="form-label">Artwork Title <span style="color:#c0392b;">*</span></label>
                <input type="text" name="title" class="form-control" required maxlength="255"
                       placeholder="Enter the title of the artwork"
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;">
                <div class="form-group">
                    <label class="form-label">Category <span style="color:#c0392b;">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">— Select Category —</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['category_id']; ?>"
                            <?php echo (($_POST['category_id'] ?? 0) == $c['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['category_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Medium / Material</label>
                    <input type="text" name="medium" class="form-control"
                           placeholder="e.g. Oil on canvas, Watercolor…"
                           value="<?php echo htmlspecialchars($_POST['medium'] ?? ''); ?>">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;">
                <div class="form-group">
                    <label class="form-label">Date Created</label>
                    <input type="date" name="date_created" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['date_created'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Location / Origin</label>
                    <input type="text" name="location" class="form-control"
                           placeholder="Where was this created?"
                           value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                </div>
            </div>

            <!-- Dimensions -->
            <div class="card" style="border:1px solid rgba(200,161,101,.25);box-shadow:none;margin-bottom:1rem;">
                <div class="card-header" style="background:rgba(200,161,101,.07);padding:.65rem 1rem;">
                    <div class="card-title" style="font-size:.82rem;"><i class="fas fa-ruler-combined"></i> Artwork Dimensions</div>
                </div>
                <div class="card-body" style="padding:1rem;">
                    <div class="form-group" style="margin-bottom:.85rem;">
                        <label class="form-label">Artwork Shape</label>
                        <select id="artworkShape" name="artwork_shape" class="form-control">
                            <option value="">— Select Shape —</option>
                            <option value="Rectangle" <?php echo $fShape==='Rectangle'?'selected':''; ?>>Rectangle</option>
                            <option value="Square"    <?php echo $fShape==='Square'   ?'selected':''; ?>>Square</option>
                            <option value="Circle"    <?php echo $fShape==='Circle'   ?'selected':''; ?>>Circle</option>
                        </select>
                    </div>
                    <div id="dimRectFields" class="dim-fields <?php echo in_array($fShape,['Rectangle','Square'])?'visible':'hidden'; ?>">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                            <div class="form-group mb-0">
                                <label class="form-label" id="lblWidth">Width</label>
                                <div class="dim-input-group">
                                    <input type="number" id="dimWidth" name="dim_width" class="form-control" min="0.01" step="0.01" placeholder="e.g. 24" value="<?php echo htmlspecialchars($fDimW); ?>">
                                    <span class="dim-unit">inches</span>
                                </div>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label" id="lblHeight">Height</label>
                                <div class="dim-input-group">
                                    <input type="number" id="dimHeight" name="dim_height" class="form-control" min="0.01" step="0.01" placeholder="e.g. 36" value="<?php echo htmlspecialchars($fDimH); ?>">
                                    <span class="dim-unit">inches</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="dimCircleFields" class="dim-fields <?php echo $fShape==='Circle'?'visible':'hidden'; ?>">
                        <div class="form-group mb-0">
                            <label class="form-label">Diameter</label>
                            <div class="dim-input-group" style="max-width:240px;">
                                <input type="number" id="dimDiameter" name="dim_diameter" class="form-control" min="0.01" step="0.01" placeholder="e.g. 20" value="<?php echo htmlspecialchars($fDimD); ?>">
                                <span class="dim-unit">inches</span>
                            </div>
                        </div>
                    </div>
                    <div id="dimPreview" class="dim-preview-box" style="display:none;">
                        <i class="fas fa-ruler-combined"></i> <strong id="dimPreviewText"></strong>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4"
                          placeholder="Describe the artwork…"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group mb-0">
                <label class="form-label">Tags</label>
                <input type="text" name="tags" class="form-control"
                       placeholder="e.g. traditional, batangas, community (comma separated)"
                       value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <!-- Cultural Context -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-landmark"></i> Cultural Context</div>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Story Behind the Artwork</label>
                <textarea name="story_behind" class="form-control" rows="4"
                          placeholder="Share the story, inspiration, or context of this piece…"><?php echo htmlspecialchars($_POST['story_behind'] ?? ''); ?></textarea>
            </div>
            <div class="form-group mb-0">
                <label class="form-label">Cultural Significance</label>
                <textarea name="cultural_significance" class="form-control" rows="4"
                          placeholder="Explain the cultural meaning or connection to San Juan, Batangas…"><?php echo htmlspecialchars($_POST['cultural_significance'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

</div>
<!-- ════ END LEFT COLUMN ════════════════════════════════════════ -->

<!-- ════ RIGHT COLUMN ═══════════════════════════════════════════ -->
<div style="display:flex;flex-direction:column;gap:1.25rem;position:sticky;top:1.5rem;">

    <!-- Image Upload -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-image"></i> Artwork Image <span style="color:#c0392b;">*</span></div>
        </div>
        <div class="card-body">
            <div class="upload-zone" id="uploadZone">
                <input type="file" name="image" id="imageInput" accept="image/*">
                <div class="upload-zone-icon"><i class="fas fa-cloud-arrow-up"></i></div>
                <div style="font-weight:600;font-size:.88rem;color:#5C4033;margin-bottom:.25rem;">Click or drag & drop</div>
                <div style="font-size:.75rem;color:#8B7B6A;">JPG, PNG, WEBP · Max 10 MB</div>
            </div>
            <div class="upload-preview" id="previewWrap">
                <img id="previewImg" src="" alt="">
            </div>
        </div>
    </div>

    <!-- Publish note -->
    <div class="card">
        <div class="card-body">
            <div class="note-box">
                <strong>⚡ Published Immediately</strong><br>
                Artworks added by the admin skip the review queue and are published directly to the gallery.
                <?php if (count($artists) === 0): ?>
                <br><br><strong>Note:</strong> No approved artists found. You can still add community contributor artworks.
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Submit -->
    <div class="card">
        <div class="card-body" style="display:flex;flex-direction:column;gap:.6rem;">
            <button type="submit" class="btn btn-primary" style="width:100%;padding:.75rem;font-size:.95rem;">
                <i class="fas fa-cloud-arrow-up"></i> Publish Artwork
            </button>
            <a href="artworks.php" class="btn btn-secondary" style="width:100%;text-align:center;">
                <i class="fas fa-xmark"></i> Cancel
            </a>
        </div>
    </div>

</div>
<!-- ════ END RIGHT COLUMN ═══════════════════════════════════════ -->

</div>
</form>

<script>
function toggleContrib(val) {
    document.getElementById('artistSelect').style.display    = val === 'artist'    ? 'block' : 'none';
    document.getElementById('communityFields').style.display = val === 'community' ? 'block' : 'none';
}

/* ── Dimension widget ──────────────────────────────────────────── */
(function(){
    var shapeEl    = document.getElementById('artworkShape');
    var rectFields = document.getElementById('dimRectFields');
    var circFields = document.getElementById('dimCircleFields');
    var wInp       = document.getElementById('dimWidth');
    var hInp       = document.getElementById('dimHeight');
    var dInp       = document.getElementById('dimDiameter');
    var lblW       = document.getElementById('lblWidth');
    var lblH       = document.getElementById('lblHeight');
    var preview    = document.getElementById('dimPreview');
    var prevTxt    = document.getElementById('dimPreviewText');

    function fmt(v){ v=parseFloat(v); return isNaN(v)||v<=0?'': v%1===0?v.toString():parseFloat(v.toFixed(2)).toString(); }

    function showFields(s){
        var isR=s==='Rectangle', isSq=s==='Square', isCi=s==='Circle';
        if(isR||isSq){ rectFields.className='dim-fields visible'; circFields.className='dim-fields hidden';
            lblW.firstChild.textContent=isSq?'Width (side) ':'Width ';
            lblH.firstChild.textContent=isSq?'Height (side) ':'Height ';
        } else if(isCi){ circFields.className='dim-fields visible'; rectFields.className='dim-fields hidden';
        } else { rectFields.className='dim-fields hidden'; circFields.className='dim-fields hidden'; }
        updatePrev();
    }
    function updatePrev(){
        var s=shapeEl.value, txt='';
        if(s==='Rectangle'||s==='Square'){ var w=fmt(wInp.value),h=fmt(hInp.value); if(w&&h) txt=w+' × '+h+' in'; }
        else if(s==='Circle'){ var d=fmt(dInp.value); if(d) txt='Diameter: '+d+' in'; }
        if(txt){ preview.style.display='flex'; prevTxt.textContent=txt; }
        else    { preview.style.display='none'; }
    }
    shapeEl.addEventListener('change', function(){ showFields(this.value); });
    wInp.addEventListener('input', function(){ if(shapeEl.value==='Square') hInp.value=this.value; updatePrev(); });
    hInp.addEventListener('input', updatePrev);
    dInp.addEventListener('input', updatePrev);
    showFields(shapeEl.value);
})();

/* ── Image preview ─────────────────────────────────────────────── */
document.getElementById('imageInput').addEventListener('change', function(){
    var file=this.files[0]; if(!file) return;
    var reader=new FileReader();
    reader.onload=function(e){
        document.getElementById('previewImg').src=e.target.result;
        document.getElementById('previewWrap').style.display='block';
    };
    reader.readAsDataURL(file);
});
var zone=document.getElementById('uploadZone');
['dragenter','dragover'].forEach(function(ev){ zone.addEventListener(ev,function(e){ e.preventDefault(); zone.classList.add('dragover'); }); });
['dragleave','drop'].forEach(function(ev){ zone.addEventListener(ev,function(){ zone.classList.remove('dragover'); }); });
zone.addEventListener('drop',function(e){
    e.preventDefault();
    var f=document.getElementById('imageInput');
    f.files=e.dataTransfer.files;
    f.dispatchEvent(new Event('change'));
});
</script>

<?php require_once 'footer.php'; ?>
