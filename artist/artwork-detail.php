<?php
/**
 * Artwork Detail — Artist Portal
 */
$artworkId = (int)($_GET['id'] ?? 0);
if (!$artworkId) { header('Location: portfolio.php'); exit; }

$pageTitle = 'Artwork Detail';
require_once 'header.php';

$artwork = $portal->getArtwork($artworkId, $artistId);
if (!$artwork) { header('Location: portfolio.php?error=not_found'); exit; }

// ── Authenticity record (view-only for artist) ────────────────────────────────
$artAuthRecord = null;
try {
    $db = getDB();
    $arStmt = $db->prepare("SELECT * FROM tbl_artwork_authenticity WHERE artwork_id = ?");
    $arStmt->execute([$artworkId]);
    $artAuthRecord = $arStmt->fetch() ?: null;
} catch (Exception $e) { /* table not yet created */ }

function lsIdArtist(int $id): string {
    return 'LS-SJA-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

$msg = $_GET['msg'] ?? '';
$coaErrMap = [
    'type'   => ['type'=>'danger', 'text'=>'Invalid file type. Allowed: PDF, JPG, PNG.'],
    'size'   => ['type'=>'danger', 'text'=>'File too large. Maximum 5 MB allowed.'],
    'upload' => ['type'=>'danger', 'text'=>'Upload failed. Please check that the COA folder is writable.'],
    'empty'  => ['type'=>'danger', 'text'=>'Please provide at least a COA reference number or upload a file.'],
    'access' => ['type'=>'danger', 'text'=>'You can only submit a COA for your own approved artworks.'],
];
$msgMap = [
    'submitted'    => ['type'=>'success','text'=>'Your artwork has been submitted for review. The administrator will approve it shortly.'],
    'updated'      => ['type'=>'success','text'=>'Artwork updated successfully.'],
    'coa_submitted'=> ['type'=>'success','text'=>'Your Certificate of Authenticity has been submitted and is now pending admin verification.'],
];
$message = $msgMap[$msg] ?? ($coaErrMap[$_GET['coa_err'] ?? ''] ?? null);

$s = $artwork['status'];
$badgeCls = $s==='Approved'||$s==='Featured' ? 'badge-approved' : ($s==='Pending' ? 'badge-pending' : ($s==='Rejected' ? 'badge-rejected' : 'badge-featured'));
$canEdit = in_array($s, ['Pending','Rejected']);
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title"><i class="fas fa-image"></i> Artwork Detail</h1>
        <div class="ap-breadcrumb">
            <a href="dashboard.php">Dashboard</a> <i class="fas fa-chevron-right fa-xs"></i>
            <a href="portfolio.php">My Portfolio</a> <i class="fas fa-chevron-right fa-xs"></i>
            <?php echo htmlspecialchars(mb_strimwidth($artwork['title'],0,30,'…')); ?>
        </div>
    </div>
    <div class="flex gap-1">
        <?php if ($canEdit): ?>
            <a href="upload-artwork.php?edit=<?php echo $artworkId; ?>" class="btn btn-gold"><i class="fas fa-pen"></i> Edit</a>
        <?php endif; ?>
        <a href="portfolio.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<?php if ($message): ?>
    <div class="ap-alert <?php echo $message['type']; ?>" data-auto-dismiss>
        <div class="ap-alert-icon"><i class="fas fa-check"></i></div>
        <div class="ap-alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<div class="col-8-4">
    <!-- LEFT: Image + Info -->
    <div>
        <!-- Main Image -->
        <div class="ap-card mb-2">
            <div style="width:100%;background:var(--parchment);border-radius:var(--radius-lg) var(--radius-lg) 0 0;overflow:hidden;aspect-ratio:16/9;position:relative;">
                <?php if (!empty($artwork['image_url'])): ?>
                    <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($artwork['image_url']),'/'); ?>"
                         alt="<?php echo htmlspecialchars($artwork['title']); ?>"
                         style="width:100%;height:100%;object-fit:contain;background:var(--parchment);">
                <?php else: ?>
                    <div class="flex-center" style="height:100%;font-size:5rem;color:rgba(107,79,58,0.2);">
                        <i class="fas fa-image"></i>
                    </div>
                <?php endif; ?>
                <div style="position:absolute;top:1rem;left:1rem;">
                    <span class="badge <?php echo $badgeCls; ?>"><?php echo htmlspecialchars($s); ?></span>
                    <?php if ($s==='Featured'): ?>
                        <span class="badge badge-gold" style="margin-left:0.3rem;"><i class="fas fa-star"></i> Featured</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Description -->
        <?php if (!empty($artwork['description'])): ?>
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-align-left"></i> Description</div></div>
            <div class="ap-card-body">
                <p class="mb-0" style="white-space:pre-line;color:var(--text-secondary);"><?php echo htmlspecialchars($artwork['description']); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Story Behind -->
        <?php if (!empty($artwork['story_behind'])): ?>
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-book-open"></i> Story Behind the Artwork</div></div>
            <div class="ap-card-body">
                <p class="mb-0" style="white-space:pre-line;color:var(--text-secondary);"><?php echo htmlspecialchars($artwork['story_behind']); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Cultural Significance -->
        <?php if (!empty($artwork['cultural_significance'])): ?>
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-landmark"></i> Cultural Significance</div></div>
            <div class="ap-card-body">
                <p class="mb-0" style="white-space:pre-line;color:var(--text-secondary);"><?php echo htmlspecialchars($artwork['cultural_significance']); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- RIGHT: Metadata -->
    <div>
        <!-- Title + Status -->
        <div class="ap-card">
            <div class="ap-card-body">
                <h2 style="font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--wood-dark);margin-bottom:0.5rem;">
                    <?php echo htmlspecialchars($artwork['title']); ?>
                </h2>
                <span class="badge <?php echo $badgeCls; ?>" style="font-size:0.75rem;margin-bottom:1rem;display:inline-flex;">
                    <?php
                    $sIcon = ['Pending'=>'fa-hourglass-half','Approved'=>'fa-check','Rejected'=>'fa-xmark','Featured'=>'fa-star'];
                    ?><i class="fas <?php echo $sIcon[$s]??'fa-circle'; ?>"></i> <?php echo htmlspecialchars($s); ?>
                </span>

                <?php if ($s==='Rejected'): ?>
                    <div class="ap-alert error" style="margin-top:0.75rem;font-size:0.82rem;">
                        <div class="ap-alert-icon"><i class="fas fa-circle-exclamation"></i></div>
                        <div class="ap-alert-body">
                            This artwork was rejected. You can edit and resubmit it.
                            <?php if (!empty($artwork['rejection_reason'])): ?>
                                <div style="margin-top:0.4rem;"><strong>Reason:</strong></div>
                                <div style="white-space:pre-line;"><?php echo htmlspecialchars($artwork['rejection_reason']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($s==='Pending'): ?>
                    <div class="ap-alert warning" style="margin-top:0.75rem;font-size:0.82rem;">
                        <div class="ap-alert-icon"><i class="fas fa-clock"></i></div>
                        <div class="ap-alert-body">Awaiting admin review. You'll be notified once reviewed.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Details -->
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-list"></i> Details</div></div>
            <div class="ap-card-body p-0">
                <?php
                $details = [
                    ['label'=>'Category',    'value'=>$artwork['category_name']??'—',              'icon'=>'fa-tag'],
                    ['label'=>'Medium',      'value'=>$artwork['medium']??'—',                    'icon'=>'fa-paintbrush'],
                    ['label'=>'Dimensions',  'value'=>$artwork['dimensions']??'—',                'icon'=>'fa-ruler-combined'],
                    ['label'=>'Date Created','value'=>!empty($artwork['date_created']) ? date('F j, Y', strtotime($artwork['date_created'])) : '—', 'icon'=>'fa-calendar'],
                    ['label'=>'Location',    'value'=>$artwork['location']??'—',                  'icon'=>'fa-location-dot'],
                    ['label'=>'Uploaded',    'value'=>date('F j, Y', strtotime($artwork['created_at'])), 'icon'=>'fa-clock'],
                ];
                foreach ($details as $d):
                ?>
                <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.75rem 1.25rem;border-bottom:1px solid var(--border);">
                    <i class="fas <?php echo $d['icon']; ?>" style="color:var(--gold-dark);width:14px;flex-shrink:0;margin-top:3px;font-size:0.82rem;"></i>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:0.1rem;"><?php echo $d['label']; ?></div>
                        <div class="text-sm fw-600 text-brown"><?php echo htmlspecialchars($d['value']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Tags -->
        <?php if (!empty($artwork['tags'])): ?>
        <div class="ap-card">
            <div class="ap-card-header"><div class="ap-card-title"><i class="fas fa-hashtag"></i> Tags</div></div>
            <div class="ap-card-body">
                <div class="ap-tags">
                    <?php foreach (explode(',', $artwork['tags']) as $tag): ?>
                        <?php $tag = trim($tag); if ($tag): ?>
                            <span class="ap-tag">#<?php echo htmlspecialchars($tag); ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Authenticity Record -->
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="ap-card-title">
                    <i class="fas fa-file-shield"></i> Authenticity Record
                </div>
            </div>
            <div class="ap-card-body p-0">

                <!-- Always show Artwork ID -->
                <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.75rem 1.25rem;border-bottom:1px solid var(--border);">
                    <i class="fas fa-fingerprint" style="color:var(--gold-dark);width:14px;flex-shrink:0;margin-top:3px;font-size:0.82rem;"></i>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:0.1rem;">Artwork ID</div>
                        <div class="text-sm fw-600" style="color:var(--gold-dark);font-family:'Cinzel',serif;letter-spacing:0.5px;">
                            <?php echo lsIdArtist($artworkId); ?>
                        </div>
                    </div>
                </div>

                <?php if ($artAuthRecord):
                    $arSt    = $artAuthRecord['authentication_status'] ?? 'Not Authenticated';
                    $vrSt    = $artAuthRecord['verification_status']   ?? 'Unverified';
                    $arColor = match($arSt) {
                        'Artist-Authenticated','Third-Party Authenticated' => '#2d8a4e',
                        'Pending Verification' => '#b07d0a',
                        default => 'var(--text-muted)',
                    };
                    $vrColor = $vrSt === 'Verified' ? '#2d8a4e' : ($vrSt === 'Pending' ? '#b07d0a' : 'var(--text-muted)');
                    $vrIcon  = $vrSt === 'Verified' ? 'fa-shield-check' : ($vrSt === 'Pending' ? 'fa-hourglass-half' : 'fa-shield-halved');
                ?>
                <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.75rem 1.25rem;border-bottom:1px solid var(--border);">
                    <i class="fas fa-circle-check" style="color:<?php echo $arColor; ?>;width:14px;flex-shrink:0;margin-top:3px;font-size:0.82rem;"></i>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:0.1rem;">Authentication</div>
                        <div class="text-sm fw-600" style="color:<?php echo $arColor; ?>;"><?php echo htmlspecialchars($arSt); ?></div>
                    </div>
                </div>
                <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.75rem 1.25rem;border-bottom:1px solid var(--border);">
                    <i class="fas <?php echo $vrIcon; ?>" style="color:<?php echo $vrColor; ?>;width:14px;flex-shrink:0;margin-top:3px;font-size:0.82rem;"></i>
                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:0.1rem;">Admin Verification</div>
                        <div class="text-sm fw-600" style="color:<?php echo $vrColor; ?>;">
                            <?php echo htmlspecialchars($vrSt); ?>
                            <?php if ($vrSt === 'Pending'): ?>
                                <span style="font-size:0.68rem;font-weight:400;display:block;color:var(--text-muted);">Awaiting admin review</span>
                            <?php elseif ($vrSt === 'Verified'): ?>
                                <span style="font-size:0.68rem;font-weight:400;display:block;color:var(--text-muted);">
                                    <?php echo $artAuthRecord['verified_at'] ? date('M j, Y', strtotime($artAuthRecord['verified_at'])) : ''; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($artAuthRecord['coa_file_path'])): ?>
                <!-- COA file on file — show download link -->
                <div style="display:flex;align-items:center;gap:0.75rem;padding:0.65rem 1.25rem;border-bottom:1px solid var(--border);background:rgba(200,161,101,0.07);">
                    <i class="fas fa-certificate" style="color:var(--gold-dark);font-size:0.9rem;flex-shrink:0;"></i>
                    <div style="flex:1;min-width:0;">
                        <div class="text-xs text-muted">COA Document</div>
                        <div class="text-sm fw-600 text-brown">On file</div>
                    </div>
                    <a href="coa-download.php?artwork_id=<?php echo $artworkId; ?>"
                       class="btn btn-sm btn-gold" target="_blank" style="flex-shrink:0;font-size:0.72rem;padding:0.3rem 0.65rem;">
                        <i class="fas fa-eye"></i> View
                    </a>
                </div>
                <?php endif; ?>
                <?php if (!empty($artAuthRecord['coa_reference_number'])): ?>
                <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.6rem 1.25rem;border-bottom:1px solid var(--border);">
                    <i class="fas fa-hashtag" style="color:var(--gold-dark);width:14px;flex-shrink:0;margin-top:3px;font-size:0.82rem;"></i>
                    <div>
                        <div class="text-xs text-muted">COA Reference</div>
                        <div class="text-sm fw-600 text-brown"><?php echo htmlspecialchars($artAuthRecord['coa_reference_number']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; /* end if $artAuthRecord */ ?>

                <?php
                // ── COA Review Status (visible to artist) ─────────────────
                $coaStatus   = $artAuthRecord['coa_status']        ?? 'Pending';
                $coaRevNotes = $artAuthRecord['coa_revision_notes'] ?? '';
                if ($artAuthRecord && !empty($artAuthRecord['coa_file_path'])):
                    $csCfg = [
                        'Pending'            => ['color'=>'#b07d0a','bg'=>'rgba(230,126,34,0.08)','icon'=>'fa-hourglass-half','label'=>'Pending Review',   'desc'=>'Your COA is waiting for admin review.'],
                        'Accepted'           => ['color'=>'#2d8a4e','bg'=>'rgba(39,174,96,0.08)', 'icon'=>'fa-circle-check', 'label'=>'Accepted ✅',         'desc'=>'Your COA has been accepted and is publicly visible.'],
                        'Rejected'           => ['color'=>'#c0392b','bg'=>'rgba(192,57,43,0.08)', 'icon'=>'fa-circle-xmark', 'label'=>'Rejected',           'desc'=>'Your COA was not accepted. Please contact the Cultural Art Hub.'],
                        'Revision_Requested' => ['color'=>'#1a6fb0','bg'=>'rgba(41,128,185,0.08)','icon'=>'fa-rotate-left',  'label'=>'Revision Needed 🔄', 'desc'=>'The admin has requested changes before your COA can be approved.'],
                    ];
                    $cs = $csCfg[$coaStatus] ?? $csCfg['Pending'];
                ?>
                <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.75rem 1.25rem;border-bottom:1px solid var(--border);border-top:1px solid var(--border);background:<?php echo $cs['bg']; ?>;">
                    <i class="fas <?php echo $cs['icon']; ?>" style="color:<?php echo $cs['color']; ?>;width:16px;flex-shrink:0;margin-top:2px;font-size:0.9rem;"></i>
                    <div style="flex:1;">
                        <div class="text-xs text-muted" style="margin-bottom:.1rem;">COA Review Status</div>
                        <div class="text-sm fw-600" style="color:<?php echo $cs['color']; ?>;"><?php echo $cs['label']; ?></div>
                        <div style="font-size:0.7rem;color:var(--text-muted);margin-top:0.1rem;"><?php echo $cs['desc']; ?></div>
                        <?php if ($coaStatus === 'Revision_Requested' && $coaRevNotes): ?>
                        <div style="margin-top:0.55rem;padding:0.5rem 0.7rem;background:rgba(26,111,176,0.12);border-left:3px solid #1a6fb0;border-radius:0 6px 6px 0;font-size:0.78rem;color:#154f85;line-height:1.5;">
                            <strong>Admin notes:</strong> <?php echo htmlspecialchars($coaRevNotes); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array($s, ['Approved','Featured'])): ?>
                <!-- ── COA Upload Form ──────────────────────────────────── -->
                <div style="padding:1rem 1.25rem;background:var(--parchment);border-top:<?php echo $artAuthRecord ? '2px' : '0'; ?> solid rgba(200,161,101,0.3);">
                    <div style="font-size:0.72rem;font-family:'Cinzel',serif;letter-spacing:1px;color:var(--wood-dark);font-weight:700;margin-bottom:0.75rem;">
                        <i class="fas fa-upload" style="color:var(--gold-dark);margin-right:0.35rem;"></i>
                        <?php echo ($artAuthRecord && !empty($artAuthRecord['coa_available'])) ? 'REPLACE YOUR COA' : 'PROVIDE YOUR COA'; ?>
                    </div>
                    <form method="POST" action="save-coa.php" enctype="multipart/form-data">
                        <input type="hidden" name="artwork_id" value="<?php echo $artworkId; ?>">

                        <div style="margin-bottom:0.65rem;">
                            <label style="display:block;font-size:0.72rem;font-weight:600;color:var(--wood-dark);margin-bottom:0.3rem;">
                                COA Reference Number
                            </label>
                            <input type="text" name="coa_reference_number" class="form-input"
                                   placeholder="e.g. COA-2025-001"
                                   value="<?php echo htmlspecialchars($artAuthRecord['coa_reference_number'] ?? ''); ?>"
                                   style="width:100%;padding:0.45rem 0.65rem;border:1px solid var(--border);border-radius:var(--radius);font-size:0.8rem;background:#fff;box-sizing:border-box;">
                        </div>

                        <div style="margin-bottom:0.65rem;">
                            <label style="display:block;font-size:0.72rem;font-weight:600;color:var(--wood-dark);margin-bottom:0.3rem;">
                                COA Date Issued
                            </label>
                            <input type="date" name="coa_date"
                                   value="<?php echo htmlspecialchars($artAuthRecord['coa_date'] ?? ''); ?>"
                                   style="width:100%;padding:0.45rem 0.65rem;border:1px solid var(--border);border-radius:var(--radius);font-size:0.8rem;background:#fff;box-sizing:border-box;">
                        </div>

                        <div style="margin-bottom:0.85rem;">
                            <label style="display:block;font-size:0.72rem;font-weight:600;color:var(--wood-dark);margin-bottom:0.3rem;">
                                COA Document
                                <span style="font-weight:400;color:var(--text-muted);">(PDF, JPG, PNG — max 5 MB)</span>
                            </label>
                            <input type="file" name="coa_file" accept=".pdf,.jpg,.jpeg,.png"
                                   style="width:100%;padding:0.35rem;border:1px solid var(--border);border-radius:var(--radius);font-size:0.78rem;background:#fff;box-sizing:border-box;">
                        </div>

                        <button type="submit" class="btn btn-gold btn-block" style="font-size:0.82rem;">
                            <i class="fas fa-paper-plane"></i>
                            <?php echo ($artAuthRecord && !empty($artAuthRecord['coa_available'])) ? 'Update COA' : 'Submit COA'; ?>
                        </button>
                    </form>
                    <p style="font-size:0.68rem;color:var(--text-muted);margin-top:0.6rem;line-height:1.5;margin-bottom:0;">
                        <i class="fas fa-circle-info" style="margin-right:0.25rem;"></i>
                        After submission, the Cultural Art Hub will review and verify your COA.
                        Submitting a new COA resets the verification status.
                    </p>
                </div>
                <?php else: ?>
                <!-- Artwork not yet approved — can't submit COA -->
                <div style="padding:0.85rem 1.25rem;background:var(--parchment);text-align:center;font-size:0.75rem;color:var(--text-muted);">
                    <i class="fas fa-lock" style="margin-right:0.3rem;"></i>
                    COA submission available once your artwork is approved.
                </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- Actions -->
        <?php if ($canEdit): ?>
        <div class="ap-card">
            <div class="ap-card-body">
                <a href="upload-artwork.php?edit=<?php echo $artworkId; ?>" class="btn btn-gold btn-block mb-1">
                    <i class="fas fa-pen"></i> Edit Artwork
                </a>
                <form method="POST" action="portfolio.php" onsubmit="return confirm('Delete this artwork? This cannot be undone.')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="artwork_id" value="<?php echo $artworkId; ?>">
                    <button type="submit" class="btn btn-danger btn-block">
                        <i class="fas fa-trash"></i> Delete Artwork
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>
