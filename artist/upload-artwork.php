<?php
/**
 * Upload / Edit Artwork — Artist Portal
 */
ob_start();

$editId = (int)($_GET['edit'] ?? 0);
$isEdit = $editId > 0;
$pageTitle = $isEdit ? 'Edit Artwork' : 'Upload Artwork';
require_once 'header.php';

$categories = $portal->getArtworkCategories();
$artwork    = null;
$message    = null;

if ($isEdit) {
    $artwork = $portal->getArtwork($editId, $artistId);
    if (!$artwork) {
        ob_end_clean();
        header('Location: portfolio.php?error=not_found'); exit;
    }
    // Only allow editing pending artworks, or rejected ones (saving resubmits them as Pending)
    if (!in_array($artwork['status'] ?? '', ['Pending', 'Rejected'], true)) {
        ob_end_clean();
        header('Location: portfolio.php?error=locked'); exit;
    }
}

// ── Helper: format dimension number for display ───────────────────────────────
function fmtDimVal($v) {
    if ($v === null || $v === '') return '';
    $v = (float)$v;
    return ($v == floor($v)) ? (string)(int)$v : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
}

// ── Helper: build formatted dimensions string ────────────────────────────────
function buildDimensions($shape, $w, $h, $d) {
    if ($shape === 'Rectangle' || $shape === 'Square') {
        $wf = fmtDimVal($w);
        $hf = fmtDimVal($h);
        if ($wf !== '' && $hf !== '') return $wf . ' × ' . $hf . ' in';
    } elseif ($shape === 'Circle') {
        $df = fmtDimVal($d);
        if ($df !== '') return 'Diameter: ' . $df . ' in';
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── Core fields ──────────────────────────────────────────────────────────
    $postTitle    = trim($_POST['title'] ?? '');
    $postDesc     = trim($_POST['description'] ?? '');
    $postCatId    = (int)($_POST['category_id'] ?? 0);
    $postMedium   = trim($_POST['medium'] ?? '');
    $postLocation = trim($_POST['location'] ?? '');
    $postStory    = trim($_POST['story_behind'] ?? '');
    $postCultural = trim($_POST['cultural_significance'] ?? '');
    $postTags     = trim($_POST['tags'] ?? '');
    $postDateCr   = $_POST['date_created'] ?? null;

    // ── Dimension fields ──────────────────────────────────────────────────────
    $postShape    = trim($_POST['artwork_shape'] ?? '');
    $postDimW     = (isset($_POST['dim_width'])    && is_numeric($_POST['dim_width']))    ? (float)$_POST['dim_width']    : null;
    $postDimH     = (isset($_POST['dim_height'])   && is_numeric($_POST['dim_height']))   ? (float)$_POST['dim_height']   : null;
    $postDimD     = (isset($_POST['dim_diameter']) && is_numeric($_POST['dim_diameter'])) ? (float)$_POST['dim_diameter'] : null;

    $errors = [];

    // ── Required field validation ─────────────────────────────────────────────
    if (empty($postTitle))          $errors[] = 'Artwork title is required.';
    if (strlen($postTitle) > 255)   $errors[] = 'Title is too long (max 255 characters).';
    if ($postCatId <= 0)            $errors[] = 'Please select a category.';

    // ── Dimension validation ──────────────────────────────────────────────────
    $validShapes = ['Rectangle', 'Square', 'Circle'];
    if (!in_array($postShape, $validShapes)) {
        $errors[] = 'Please select an artwork shape.';
    } elseif ($postShape === 'Rectangle') {
        if ($postDimW === null || $postDimW <= 0)  $errors[] = 'Width must be a positive number.';
        if ($postDimH === null || $postDimH <= 0)  $errors[] = 'Height must be a positive number.';
    } elseif ($postShape === 'Square') {
        if ($postDimW === null || $postDimW <= 0)  $errors[] = 'Width (side length) must be a positive number.';
        if ($postDimH === null || $postDimH <= 0)  $errors[] = 'Height (side length) must be a positive number.';
        if ($postDimW > 0 && $postDimH > 0 && round($postDimW, 2) !== round($postDimH, 2)) {
            $errors[] = 'For a square artwork, width and height must be equal.';
        }
    } elseif ($postShape === 'Circle') {
        if ($postDimD === null || $postDimD <= 0)  $errors[] = 'Diameter must be a positive number.';
    }

    $postDimensions = buildDimensions($postShape, $postDimW, $postDimH, $postDimD);

    // ── Image upload ──────────────────────────────────────────────────────────
    $uploadDir   = __DIR__ . '/../assets/uploads/artworks/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $newImageUrl = $artwork['image_url'] ?? null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $errors[] = 'Only JPG, PNG, GIF, WEBP images are allowed.';
        } elseif ($_FILES['image']['size'] > 10485760) {
            $errors[] = 'Image must be smaller than 10 MB.';
        } else {
            $filename    = uniqid('art_') . '.' . $ext;
            $destination = $uploadDir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                $newImageUrl = 'assets/uploads/artworks/' . $filename;
            } else {
                $errors[] = 'Failed to upload image. Check folder permissions.';
            }
        }
    } elseif (!$isEdit && empty($newImageUrl)) {
        $errors[] = 'Please upload an artwork image.';
    }

    if (empty($errors)) {
        $data = [
            'title'                  => $postTitle,
            'description'            => $postDesc,
            'category_id'            => $postCatId,
            'medium'                 => $postMedium,
            'artwork_shape'          => $postShape,
            'dim_width'              => ($postShape !== 'Circle') ? $postDimW : null,
            'dim_height'             => ($postShape !== 'Circle') ? $postDimH : null,
            'dim_diameter'           => ($postShape === 'Circle') ? $postDimD : null,
            'dimensions'             => $postDimensions,
            'date_created'           => ($postDateCr ?: null),
            'location'               => $postLocation,
            'story_behind'           => $postStory,
            'cultural_significance'  => $postCultural,
            'tags'                   => $postTags,
            'status'                 => 'Pending',
            'is_draft'               => 0,
            'image_url'              => $newImageUrl,
        ];

        if ($isEdit) {
            // Fixing a rejected artwork = resubmission; admins see it flagged
            if (($artwork['status'] ?? '') === 'Rejected') {
                $data['resubmitted_at'] = date('Y-m-d H:i:s');
            }
            $result = $portal->updateArtwork($editId, $artistId, $data);
        } else {
            $result = $portal->submitArtwork($artistId, $data);
        }

        if ($result['success']) {
            $newId = $isEdit ? $editId : ($result['artwork_id'] ?? 0);
            ob_end_clean();
            header('Location: artwork-detail.php?id=' . $newId . '&msg=' . ($isEdit ? 'updated' : 'submitted'));
            exit;
        } else {
            $message = ['type'=>'error','text'=>'Failed to save artwork: ' . ($result['message'] ?? 'Unknown error.')];
        }
    } else {
        $message = ['type'=>'error','text'=>implode(' ', $errors)];
    }
}

// ── Pre-populate dimension fields (edit mode or POST re-display) ──────────────
$curShape = $_POST['artwork_shape'] ?? $artwork['artwork_shape'] ?? '';
$curDimW  = $_POST['dim_width']     ?? fmtDimVal($artwork['dim_width'] ?? '');
$curDimH  = $_POST['dim_height']    ?? fmtDimVal($artwork['dim_height'] ?? '');
$curDimD  = $_POST['dim_diameter']  ?? fmtDimVal($artwork['dim_diameter'] ?? '');
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title">
            <i class="fas <?php echo $isEdit ? 'fa-pen' : 'fa-cloud-arrow-up'; ?>"></i>
            <?php echo $isEdit ? 'Edit Artwork' : 'Upload Artwork'; ?>
        </h1>
        <div class="ap-breadcrumb">
            <a href="dashboard.php">Dashboard</a> <i class="fas fa-chevron-right fa-xs"></i>
            <a href="portfolio.php">My Portfolio</a> <i class="fas fa-chevron-right fa-xs"></i>
            <?php echo $isEdit ? 'Edit' : 'Upload'; ?>
        </div>
    </div>
    <a href="portfolio.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if ($message): ?>
    <div class="ap-alert <?php echo $message['type']; ?>">
        <div class="ap-alert-icon"><i class="fas <?php echo $message['type']==='success' ? 'fa-check' : 'fa-triangle-exclamation'; ?>"></i></div>
        <div class="ap-alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<?php if ($isEdit && ($artwork['status'] ?? '') === 'Rejected'): ?>
    <div class="ap-alert error">
        <div class="ap-alert-icon"><i class="fas fa-circle-exclamation"></i></div>
        <div class="ap-alert-body">
            <strong>This artwork was not approved.</strong> Fix the items below, then save to resubmit it for review.
            <?php if (!empty($artwork['rejection_reason'])): ?>
                <div style="margin-top:0.4rem;white-space:pre-line;"><strong>Reason:</strong>
<?php echo htmlspecialchars($artwork['rejection_reason']); ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<style>
/* ── Dimension input widget ─────────────────────────────────────── */
.dim-input-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.dim-input-group .form-control {
    flex: 1;
    min-width: 0;
}
.dim-unit {
    font-size: 0.8rem;
    color: var(--text-muted);
    white-space: nowrap;
    font-style: italic;
    padding-right: 0.25rem;
}
.dim-fields {
    overflow: hidden;
    transition: max-height 0.3s ease, opacity 0.25s ease;
}
.dim-fields.hidden {
    max-height: 0 !important;
    opacity: 0;
    pointer-events: none;
}
.dim-fields.visible {
    max-height: 200px;
    opacity: 1;
}
.dim-preview-box {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: rgba(200,161,101,0.1);
    border: 1px solid rgba(200,161,101,0.35);
    border-radius: 0.5rem;
    padding: 0.55rem 0.85rem;
    font-size: 0.83rem;
    color: var(--wood-dark);
    margin-top: 0.6rem;
}
.dim-preview-box i { color: var(--gold-dark); }
.dim-preview-box strong { font-weight: 700; letter-spacing: 0.02em; }
.dim-err {
    font-size: 0.75rem;
    color: #B91C1C;
    margin-top: 0.3rem;
    display: none;
}
.dim-err.show { display: block; }
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type="number"] { -moz-appearance: textfield; }
.form-control.is-invalid { border-color: #EF4444 !important; box-shadow: 0 0 0 3px rgba(239,68,68,0.15) !important; }
</style>

<form method="POST" enctype="multipart/form-data" id="artworkForm">
<div class="col-8-4">

    <!-- LEFT: Main Form -->
    <div>
        <!-- Basic Info -->
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="ap-card-title"><i class="fas fa-info-circle"></i> Artwork Information</div>
            </div>
            <div class="ap-card-body">
                <div class="form-group">
                    <label class="form-label">Artwork Title <span class="req">*</span></label>
                    <input type="text" name="title" class="form-control" required
                           placeholder="Enter the name of your artwork"
                           value="<?php echo htmlspecialchars($artwork['title'] ?? $_POST['title'] ?? ''); ?>">
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Category <span class="req">*</span></label>
                        <select name="category_id" class="form-control" required>
                            <option value="">— Select Category —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?php echo $c['category_id']; ?>"
                                    <?php echo (($artwork['category_id']??$_POST['category_id']??0)==$c['category_id'])?'selected':''; ?>>
                                    <?php echo htmlspecialchars($c['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Medium / Material</label>
                        <input type="text" name="medium" class="form-control"
                               placeholder="e.g. Oil on canvas, Watercolor…"
                               value="<?php echo htmlspecialchars($artwork['medium'] ?? $_POST['medium'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Date Created</label>
                        <input type="date" name="date_created" class="form-control"
                               value="<?php echo htmlspecialchars($artwork['date_created'] ?? $_POST['date_created'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Location / Origin</label>
                        <input type="text" name="location" class="form-control"
                               placeholder="Where was this artwork created?"
                               value="<?php echo htmlspecialchars($artwork['location'] ?? $_POST['location'] ?? ''); ?>">
                    </div>
                </div>

                <!-- ── Dimensions ──────────────────────────────────────────── -->
                <div class="ap-card" style="border:1px solid rgba(200,161,101,0.25);box-shadow:none;margin-bottom:1rem;">
                    <div class="ap-card-header" style="background:rgba(200,161,101,0.07);padding:0.65rem 1rem;">
                        <div class="ap-card-title" style="font-size:0.82rem;">
                            <i class="fas fa-ruler-combined"></i> Artwork Dimensions
                        </div>
                    </div>
                    <div class="ap-card-body" style="padding:1rem;">

                        <!-- Shape selector -->
                        <div class="form-group" style="margin-bottom:0.85rem;">
                            <label class="form-label">Artwork Shape <span class="req">*</span></label>
                            <select id="artworkShape" name="artwork_shape" class="form-control" required>
                                <option value="">— Select Shape —</option>
                                <option value="Rectangle" <?php echo $curShape==='Rectangle'?'selected':''; ?>>Rectangle</option>
                                <option value="Square"    <?php echo $curShape==='Square'   ?'selected':''; ?>>Square</option>
                                <option value="Circle"    <?php echo $curShape==='Circle'   ?'selected':''; ?>>Circle</option>
                            </select>
                            <div class="form-help">Choose the shape that best describes your artwork.</div>
                        </div>

                        <!-- Rectangle / Square: Width + Height -->
                        <div id="dimRectFields" class="dim-fields <?php echo in_array($curShape,['Rectangle','Square']) ? 'visible' : 'hidden'; ?>">
                            <div class="form-grid">
                                <div class="form-group mb-0">
                                    <label class="form-label" id="lblWidth">Width <span class="req">*</span></label>
                                    <div class="dim-input-group">
                                        <input type="number" id="dimWidth" name="dim_width"
                                               class="form-control" min="0.01" step="0.01"
                                               placeholder="e.g. 24"
                                               value="<?php echo htmlspecialchars($curDimW); ?>">
                                        <span class="dim-unit">inches</span>
                                    </div>
                                    <div class="dim-err" id="errWidth">Enter a positive number.</div>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="form-label" id="lblHeight">Height <span class="req">*</span></label>
                                    <div class="dim-input-group">
                                        <input type="number" id="dimHeight" name="dim_height"
                                               class="form-control" min="0.01" step="0.01"
                                               placeholder="e.g. 36"
                                               value="<?php echo htmlspecialchars($curDimH); ?>">
                                        <span class="dim-unit">inches</span>
                                    </div>
                                    <div class="dim-err" id="errHeight">Enter a positive number.</div>
                                </div>
                            </div>
                            <div class="dim-err" id="errSquareMatch" style="margin-top:0.4rem;">For a square, width and height must be equal.</div>
                        </div>

                        <!-- Circle: Diameter only -->
                        <div id="dimCircleFields" class="dim-fields <?php echo $curShape==='Circle' ? 'visible' : 'hidden'; ?>">
                            <div class="form-group mb-0">
                                <label class="form-label">Diameter <span class="req">*</span></label>
                                <div class="dim-input-group" style="max-width:240px;">
                                    <input type="number" id="dimDiameter" name="dim_diameter"
                                           class="form-control" min="0.01" step="0.01"
                                           placeholder="e.g. 20"
                                           value="<?php echo htmlspecialchars($curDimD); ?>">
                                    <span class="dim-unit">inches</span>
                                </div>
                                <div class="dim-err" id="errDiameter">Enter a positive number.</div>
                            </div>
                        </div>

                        <!-- Live preview -->
                        <div id="dimPreview" style="display:<?php echo $curShape ? 'flex' : 'none'; ?>;" class="dim-preview-box">
                            <i class="fas fa-ruler-combined"></i>
                            Display format: <strong id="dimPreviewText"><?php
                                echo htmlspecialchars(buildDimensions($curShape, $curDimW, $curDimH, $curDimD));
                            ?></strong>
                        </div>
                    </div>
                </div>
                <!-- ── End Dimensions ───────────────────────────────────────── -->

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4"
                              placeholder="Describe your artwork…"><?php echo htmlspecialchars($artwork['description'] ?? $_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Tags</label>
                    <input type="text" name="tags" class="form-control"
                           placeholder="e.g. traditional, batangas, festival (comma separated)"
                           value="<?php echo htmlspecialchars($artwork['tags'] ?? $_POST['tags'] ?? ''); ?>">
                    <div class="form-help">Add tags to help people discover your artwork.</div>
                </div>
            </div>
        </div>

        <!-- Cultural Context -->
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="ap-card-title"><i class="fas fa-landmark"></i> Cultural Context</div>
            </div>
            <div class="ap-card-body">
                <div class="form-group">
                    <label class="form-label">Story Behind the Artwork</label>
                    <textarea name="story_behind" class="form-control" rows="4"
                              placeholder="Share the story, inspiration, or process behind this piece…"><?php echo htmlspecialchars($artwork['story_behind'] ?? $_POST['story_behind'] ?? ''); ?></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Cultural Significance</label>
                    <textarea name="cultural_significance" class="form-control" rows="4"
                              placeholder="Explain the cultural meaning or significance to San Juan, Batangas…"><?php echo htmlspecialchars($artwork['cultural_significance'] ?? $_POST['cultural_significance'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: Image Upload + Summary -->
    <div>
        <!-- Image Upload -->
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="ap-card-title"><i class="fas fa-image"></i> Artwork Image</div>
            </div>
            <div class="ap-card-body">
                <?php $hasImage = !empty($artwork['image_url']); ?>
                <div class="ap-upload-zone" id="uploadZone">
                    <input type="file" name="image" id="imageInput" accept="image/*">
                    <div class="ap-upload-icon"><i class="fas fa-cloud-arrow-up"></i></div>
                    <div class="ap-upload-text">
                        <?php echo $hasImage ? 'Click to replace image' : 'Drag &amp; drop or click to upload'; ?>
                    </div>
                    <div class="ap-upload-hint">JPG, PNG, WEBP &bull; Max 10 MB</div>
                </div>

                <?php if ($hasImage): ?>
                <div class="ap-upload-preview" id="previewWrap">
                    <img id="previewImg" src="<?php echo BASE_URL . ltrim(htmlspecialchars($artwork['image_url']),'/'); ?>" alt="Current image">
                </div>
                <?php else: ?>
                <div class="ap-upload-preview" id="previewWrap" style="display:none;">
                    <img id="previewImg" src="" alt="">
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Submission Info -->
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="ap-card-title"><i class="fas fa-circle-info"></i> Submission Notes</div>
            </div>
            <div class="ap-card-body">
                <ul class="text-sm" style="padding-left:1.25rem;color:var(--text-secondary);line-height:2;">
                    <li>Your artwork will be reviewed by an administrator.</li>
                    <li>Approved artworks appear in the public gallery.</li>
                    <li>You can edit artworks that are still pending review, or rejected ones — saving sends them back for review.</li>
                    <li>Approved or Featured artworks cannot be edited.</li>
                </ul>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="ap-card">
            <div class="ap-card-body">
                <button type="submit" name="publish" class="btn btn-gold btn-block mb-1">
                    <i class="fas fa-paper-plane"></i>
                    <?php echo $isEdit ? 'Update Artwork' : 'Submit for Review'; ?>
                </button>
                <a href="portfolio.php" class="btn btn-secondary btn-block">
                    <i class="fas fa-xmark"></i> Cancel
                </a>
            </div>
        </div>
    </div>

</div>
</form>

<script>
(function () {
    var shapeEl     = document.getElementById('artworkShape');
    var rectFields  = document.getElementById('dimRectFields');
    var circFields  = document.getElementById('dimCircleFields');
    var wInp        = document.getElementById('dimWidth');
    var hInp        = document.getElementById('dimHeight');
    var dInp        = document.getElementById('dimDiameter');
    var lblWidth    = document.getElementById('lblWidth');
    var lblHeight   = document.getElementById('lblHeight');
    var preview     = document.getElementById('dimPreview');
    var previewText = document.getElementById('dimPreviewText');
    var errW        = document.getElementById('errWidth');
    var errH        = document.getElementById('errHeight');
    var errD        = document.getElementById('errDiameter');
    var errSq       = document.getElementById('errSquareMatch');

    function fmtNum(v) {
        v = parseFloat(v);
        if (isNaN(v) || v <= 0) return '';
        return v % 1 === 0 ? v.toString() : parseFloat(v.toFixed(2)).toString();
    }

    function showFields(shape) {
        var isRect   = shape === 'Rectangle';
        var isSquare = shape === 'Square';
        var isCircle = shape === 'Circle';

        if (isRect || isSquare) {
            rectFields.classList.remove('hidden');
            rectFields.classList.add('visible');
            circFields.classList.remove('visible');
            circFields.classList.add('hidden');
            lblWidth.childNodes[0].textContent  = isSquare ? 'Width (side) ' : 'Width ';
            lblHeight.childNodes[0].textContent = isSquare ? 'Height (side) ' : 'Height ';
        } else if (isCircle) {
            circFields.classList.remove('hidden');
            circFields.classList.add('visible');
            rectFields.classList.remove('visible');
            rectFields.classList.add('hidden');
        } else {
            rectFields.classList.remove('visible');
            rectFields.classList.add('hidden');
            circFields.classList.remove('visible');
            circFields.classList.add('hidden');
        }
        updatePreview();
    }

    function updatePreview() {
        var shape = shapeEl.value;
        var text  = '';

        if (shape === 'Rectangle' || shape === 'Square') {
            var w = fmtNum(wInp.value);
            var h = fmtNum(hInp.value);
            if (w && h) text = w + ' × ' + h + ' in';
        } else if (shape === 'Circle') {
            var d = fmtNum(dInp.value);
            if (d) text = 'Diameter: ' + d + ' in';
        }

        if (text) {
            preview.style.display = 'flex';
            previewText.textContent = text;
        } else {
            preview.style.display = 'none';
        }
    }

    // Auto-sync Square height = width
    wInp.addEventListener('input', function () {
        if (shapeEl.value === 'Square') {
            hInp.value = this.value;
        }
        clearErr(errW); clearErr(errSq);
        updatePreview();
    });
    hInp.addEventListener('input', function () {
        clearErr(errH); clearErr(errSq);
        updatePreview();
    });
    dInp.addEventListener('input', function () {
        clearErr(errD);
        updatePreview();
    });

    function clearErr(el) { if (el) { el.classList.remove('show'); } }
    function showErr(el, msg)  {
        if (el) { if (msg) el.textContent = msg; el.classList.add('show'); }
    }

    shapeEl.addEventListener('change', function () { showFields(this.value); });

    // ── Form validation before submit ───────────────────────────────────────
    document.getElementById('artworkForm').addEventListener('submit', function (e) {
        var shape  = shapeEl.value;
        var valid  = true;

        // Clear previous errors
        [errW, errH, errD, errSq].forEach(function(el) { if(el) el.classList.remove('show'); });
        [wInp, hInp, dInp].forEach(function(el) { el.classList.remove('is-invalid'); });

        if (!shape) {
            shapeEl.classList.add('is-invalid');
            valid = false;
        } else if (shape === 'Rectangle') {
            var w = parseFloat(wInp.value);
            var h = parseFloat(hInp.value);
            if (isNaN(w) || w <= 0) { wInp.classList.add('is-invalid'); showErr(errW); valid = false; }
            if (isNaN(h) || h <= 0) { hInp.classList.add('is-invalid'); showErr(errH); valid = false; }
        } else if (shape === 'Square') {
            var ws = parseFloat(wInp.value);
            var hs = parseFloat(hInp.value);
            if (isNaN(ws) || ws <= 0) { wInp.classList.add('is-invalid'); showErr(errW); valid = false; }
            if (isNaN(hs) || hs <= 0) { hInp.classList.add('is-invalid'); showErr(errH); valid = false; }
            if (!isNaN(ws) && !isNaN(hs) && ws > 0 && hs > 0 && Math.round(ws*100) !== Math.round(hs*100)) {
                showErr(errSq, 'For a square, width and height must be equal.');
                valid = false;
            }
        } else if (shape === 'Circle') {
            var d = parseFloat(dInp.value);
            if (isNaN(d) || d <= 0) { dInp.classList.add('is-invalid'); showErr(errD); valid = false; }
        }

        if (!valid) {
            e.preventDefault();
            var dimCard = document.getElementById('dimRectFields').closest('.ap-card');
            if (dimCard) dimCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // Image preview
    document.getElementById('imageInput').addEventListener('change', function () {
        var file = this.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            var img  = document.getElementById('previewImg');
            var wrap = document.getElementById('previewWrap');
            img.src = e.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });

    // Drag and drop
    var zone = document.getElementById('uploadZone');
    ['dragenter','dragover'].forEach(function (evt) {
        zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
    });
    ['dragleave','drop'].forEach(function (evt) {
        zone.addEventListener(evt, function () { zone.classList.remove('dragover'); });
    });
    zone.addEventListener('drop', function (e) {
        e.preventDefault();
        var files = e.dataTransfer.files;
        if (files.length > 0) {
            document.getElementById('imageInput').files = files;
            document.getElementById('imageInput').dispatchEvent(new Event('change'));
        }
    });

    // Init on page load (edit mode pre-populate)
    showFields(shapeEl.value);
})();
</script>

<?php require_once 'footer.php'; ob_end_flush(); ?>
