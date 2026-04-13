<?php
require_once __DIR__ . '/../includes/config.php';
requireClientLogin();
$db = getDB();
$lang = getCurrentLang();

$clientId = $_SESSION['client_id'] ?? null;
$client = null;
if ($clientId) {
    $stmt = $db->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
}

$uploadDir = __DIR__ . '/../uploads/product_certificates/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$allowedExtensions = ['pdf','jpg','jpeg','png','gif','bmp','tiff','tif','webp','xlsx','xls','doc','docx','zip'];
$maxFileSize = 20 * 1024 * 1024; // 20 MB per file

// Handle AJAX single-file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_upload'])) {
    header('Content-Type: application/json');

    if (!isset($_FILES['cert_file']) || $_FILES['cert_file']['error'] !== UPLOAD_ERR_OK) {
        $errCode = $_FILES['cert_file']['error'] ?? -1;
        $errMsg = [
            UPLOAD_ERR_INI_SIZE   => 'File too large (server limit)',
            UPLOAD_ERR_FORM_SIZE  => 'File too large (form limit)',
            UPLOAD_ERR_PARTIAL    => 'File only partially uploaded',
            UPLOAD_ERR_NO_FILE    => 'No file uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION  => 'File upload stopped by extension',
        ];
        echo json_encode(['success' => false, 'error' => $errMsg[$errCode] ?? 'Upload error code ' . $errCode]);
        exit;
    }

    $origName = $_FILES['cert_file']['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $fileSize = $_FILES['cert_file']['size'];
    $batchId = $_POST['batch_id'] ?? ('B' . time());

    if (!in_array($ext, $allowedExtensions)) {
        echo json_encode(['success' => false, 'error' => 'File type .' . $ext . ' is not allowed.']);
        exit;
    }
    if ($fileSize > $maxFileSize) {
        echo json_encode(['success' => false, 'error' => 'File exceeds 20 MB limit.']);
        exit;
    }

    $storedName = 'cert_' . $clientId . '_' . uniqid() . '.' . $ext;
    $destPath = $uploadDir . $storedName;

    if (!move_uploaded_file($_FILES['cert_file']['tmp_name'], $destPath)) {
        echo json_encode(['success' => false, 'error' => 'Failed to save file. Please try again.']);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO product_certificate_uploads (client_id, uploaded_by, batch_id, original_name, stored_name, file_path, file_size) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$clientId, $_SESSION['user_id'], $batchId, $origName, $storedName, 'uploads/product_certificates/' . $storedName, $fileSize]);
    $fileId = $db->lastInsertId();

    echo json_encode(['success' => true, 'file_id' => $fileId, 'name' => $origName, 'size' => $fileSize]);
    exit;
}

// Handle final submission (send notification)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalize_upload'])) {
    $batchId = $_POST['batch_id'] ?? '';
    $notes = trim($_POST['upload_notes'] ?? '');

    // Count files in this batch
    $stmt = $db->prepare("SELECT COUNT(*) FROM product_certificate_uploads WHERE client_id=? AND batch_id=?");
    $stmt->execute([$clientId, $batchId]);
    $fileCount = $stmt->fetchColumn();

    if ($fileCount > 0) {
        // Update notes on all files in batch
        if ($notes) {
            $stmt2 = $db->prepare("UPDATE product_certificate_uploads SET notes=? WHERE client_id=? AND batch_id=?");
            $stmt2->execute([$notes, $clientId, $batchId]);
        }

        $companyName = htmlspecialchars($client['company_name'] ?? 'Unknown');

        // Notify admin
        createNotification(
            'product_certificates_uploaded',
            'Product Certificates Uploaded',
            'Client ' . $companyName . ' has uploaded ' . $fileCount . ' product certificate(s) (Batch: ' . $batchId . '). Please review them.' . ($notes ? ' Notes: ' . $notes : ''),
            $clientId, 'client', 'admin'
        );
        // Notify auditor
        createNotification(
            'product_certificates_uploaded',
            'Product Certificates Uploaded',
            'Client ' . $companyName . ' has uploaded ' . $fileCount . ' product certificate(s) (Batch: ' . $batchId . '). Please review them.' . ($notes ? ' Notes: ' . $notes : ''),
            $clientId, 'client', 'auditor'
        );

        $successMsg = $lang==='nl'
            ? $fileCount . ' certificaat/certificaten geüpload en verzonden! HQC zal ze binnenkort beoordelen.'
            : ($lang==='ar'
                ? 'تم رفع ' . $fileCount . ' شهادة/شهادات وإرسالها بنجاح! سيراجعها HQC قريبًا.'
                : $fileCount . ' certificate(s) uploaded and sent successfully! HQC will review them shortly.');
        setFlash('success', $successMsg);
    } else {
        $errMsg2 = $lang==='nl'
            ? 'Er zijn geen bestanden geüpload. Selecteer minimaal één bestand.'
            : ($lang==='ar'
                ? 'لم يتم رفع أي ملفات. يرجى اختيار ملف واحد على الأقل.'
                : 'No files were uploaded. Please select at least one file.');
        setFlash('error', $errMsg2);
    }
    header('Location: ' . $B . '/portal/upload-certificates.php');
    exit;
}

// Fetch previous uploads
$previousBatches = [];
$stmt = $db->prepare("SELECT batch_id, COUNT(*) as file_count, MIN(created_at) as uploaded_at, MAX(status) as status FROM product_certificate_uploads WHERE client_id=? GROUP BY batch_id ORDER BY uploaded_at DESC LIMIT 20");
$stmt->execute([$clientId]);
$previousBatches = $stmt->fetchAll();

$pageTitle = $lang==='nl'?'Productcertificaten Uploaden':($lang==='ar'?'رفع شهادات المنتج':'Upload Product Certificates');
require_once __DIR__ . '/includes/header.php';

// Translations for JS
$jsHowItWorks = $lang==='nl'
    ? 'Hoe het werkt: Selecteer hieronder een of meer certificaatbestanden. U kunt tot <strong>200+ bestanden</strong> tegelijk uploaden. Zodra u klaar bent, klik op <strong>"Certificaten naar HQC Sturen"</strong> en wij worden op de hoogte gesteld om ze te beoordelen.'
    : ($lang==='ar'
        ? 'كيف يعمل: حدد ملف شهادة واحد أو أكثر أدناه. يمكنك رفع ما يصل إلى <strong>200+ ملف</strong> في وقت واحد. بمجرد الانتهاء، انقر على <strong>"إرسال الشهادات إلى HQC"</strong> وسيتم إخطارنا لمراجعتها.'
        : 'How it works: Select one or more certificate files below. You can upload up to <strong>200+ files</strong> at once. Once you are done selecting files, click <strong>"Send Certificates to HQC"</strong> and we will be notified to review them.');
?>

<div class="portal-page-header">
    <div class="portal-page-title"><i class="fas fa-upload" style="color:#1a6b3c;margin-right:10px;"></i><?= $lang==='nl'?'Productcertificaten Uploaden':($lang==='ar'?'رفع شهادات المنتج':'Upload Product Certificates') ?></div>
    <div class="portal-page-subtitle"><?= $lang==='nl'?'Upload uw bestaande productcertificaten voor beoordeling door HQC':($lang==='ar'?'قم برفع شهادات منتجاتك الحالية لمراجعتها من قبل HQC':'Upload your existing product Halal certificates for review by HQC') ?></div>
</div>

<!-- Info Banner -->
<div class="alert-portal alert-portal-info" style="margin-bottom:20px;">
    <i class="fas fa-info-circle"></i>
    <div><?= $jsHowItWorks ?></div>
</div>

<!-- Upload Card -->
<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-cloud-upload-alt"></i> <?= $lang==='nl'?'Certificaten Uploaden':($lang==='ar'?'رفع الشهادات':'Upload Certificates') ?></div>
        <span id="uploadCounter" style="font-size:13px;color:#6b7280;"><?= $lang==='nl'?'0 bestanden geselecteerd':($lang==='ar'?'0 ملفات محددة':'0 files selected') ?></span>
    </div>

    <!-- Drop Zone -->
    <div id="dropZone" style="border:2px dashed #2d9e5f;border-radius:16px;padding:48px 24px;text-align:center;background:#f0f7f3;cursor:pointer;transition:all 0.2s;margin-bottom:20px;" onclick="document.getElementById('certFiles').click()">
        <i class="fas fa-cloud-upload-alt" style="font-size:56px;color:#1a6b3c;margin-bottom:16px;display:block;"></i>
        <div style="font-size:18px;font-weight:700;color:#1f2937;margin-bottom:8px;"><?= $lang==='nl'?'Sleep uw certificaten hier naartoe':($lang==='ar'?'اسحب وأفلت شهاداتك هنا':'Drag &amp; Drop your certificates here') ?></div>
        <div style="font-size:14px;color:#6b7280;margin-bottom:16px;"><?= $lang==='nl'?'of klik om bestanden te bladeren':($lang==='ar'?'أو انقر لاستعراض الملفات':'or click to browse files') ?></div>
        <div style="font-size:12px;color:#9ca3af;">
            <?= $lang==='nl'?'Toegestaan: PDF, JPG, PNG, TIFF, DOCX, XLSX, ZIP &nbsp;|&nbsp; Max 20 MB per bestand &nbsp;|&nbsp; Tot 200+ bestanden':($lang==='ar'?'المقبول: PDF، JPG، PNG، TIFF، DOCX، XLSX، ZIP &nbsp;|&nbsp; الحد الأقصى 20 ميجابايت لكل ملف &nbsp;|&nbsp; حتى 200+ ملف':'Accepted: PDF, JPG, PNG, TIFF, DOCX, XLSX, ZIP &nbsp;|&nbsp; Max 20 MB per file &nbsp;|&nbsp; Up to 200+ files') ?>
        </div>
    </div>
    <input type="file" id="certFiles" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.tiff,.tif,.webp,.xlsx,.xls,.doc,.docx,.zip" style="display:none;" onchange="handleFileSelection(this.files)">

    <!-- File List -->
    <div id="fileList" style="display:none;margin-bottom:20px;">
        <div style="font-size:14px;font-weight:700;color:#1f2937;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;">
            <span><i class="fas fa-list" style="color:#1a6b3c;margin-right:8px;"></i><?= $lang==='nl'?'Geselecteerde Bestanden':($lang==='ar'?'الملفات المحددة':'Selected Files') ?></span>
            <button type="button" onclick="clearAllFiles()" style="font-size:12px;color:#dc2626;background:none;border:none;cursor:pointer;"><i class="fas fa-trash"></i> <?= $lang==='nl'?'Alles Wissen':($lang==='ar'?'مسح الكل':'Clear All') ?></button>
        </div>
        <div id="fileItems" style="max-height:400px;overflow-y:auto;border:1px solid #e5e7eb;border-radius:10px;"></div>
    </div>

    <!-- Progress Bar -->
    <div id="progressSection" style="display:none;margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
            <span style="font-size:13px;font-weight:600;color:#374151;"><?= $lang==='nl'?'Uploaden...':($lang==='ar'?'جارٍ الرفع...':'Uploading...') ?></span>
            <span id="progressText" style="font-size:13px;color:#6b7280;">0%</span>
        </div>
        <div style="background:#e5e7eb;border-radius:999px;height:10px;overflow:hidden;">
            <div id="progressBar" style="background:linear-gradient(90deg,#1a6b3c,#2d9e5f);height:100%;width:0%;transition:width 0.3s;border-radius:999px;"></div>
        </div>
        <div id="progressDetail" style="font-size:12px;color:#6b7280;margin-top:6px;"></div>
    </div>

    <!-- Notes -->
    <div style="margin-bottom:20px;">
        <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:6px;"><i class="fas fa-sticky-note" style="color:#1a6b3c;margin-right:6px;"></i><?= $lang==='nl'?'Aanvullende Opmerkingen (optioneel)':($lang==='ar'?'ملاحظات إضافية (اختياري)':'Additional Notes (optional)') ?></label>
        <textarea id="uploadNotes" rows="3" placeholder="<?= $lang==='nl'?'bijv. Dit zijn certificaten voor onze zuivelproductlijn, geldig tot 2026...':($lang==='ar'?'مثال: هذه شهادات لخط منتجات الألبان لدينا، صالحة حتى 2026...':'e.g. These are certificates for our dairy product line, valid until 2026...') ?>" style="width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:13px;resize:vertical;"></textarea>
    </div>

    <!-- Action Buttons -->
    <div style="display:flex;gap:12px;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
        <a href="<?= $B ?>/portal/checklist.php" class="btn-portal btn-portal-outline">
            <i class="fas fa-arrow-left"></i> <?= $lang==='nl'?'Terug naar Checklist':($lang==='ar'?'العودة إلى قائمة التحقق':'Back to Checklist') ?>
        </a>
        <button type="button" id="uploadBtn" onclick="startUpload()" class="btn-portal btn-portal-gold" disabled>
            <i class="fas fa-upload"></i> <?= $lang==='nl'?'Bestanden Uploaden':($lang==='ar'?'رفع الملفات':'Upload Files') ?>
        </button>
        <button type="button" id="sendBtn" onclick="sendToHQC()" class="btn-portal btn-portal-primary" disabled>
            <i class="fas fa-paper-plane"></i> <?= $lang==='nl'?'Certificaten naar HQC Sturen':($lang==='ar'?'إرسال الشهادات إلى HQC':'Send Certificates to HQC') ?>
        </button>
    </div>
</div>

<!-- Previous Uploads -->
<?php if (!empty($previousBatches)): ?>
<div class="portal-card">
    <div class="portal-card-header">
        <div class="portal-card-title"><i class="fas fa-history"></i> <?= $lang==='nl'?'Eerdere Certificaat Uploads':($lang==='ar'?'رفعات الشهادات السابقة':'Previous Certificate Uploads') ?></div>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="background:#f9fafb;border-bottom:2px solid #e5e7eb;">
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;"><?= $lang==='nl'?'Batch ID':($lang==='ar'?'معرف الدفعة':'Batch ID') ?></th>
                    <th style="padding:10px 14px;text-align:center;font-weight:700;color:#374151;"><?= $lang==='nl'?'Bestanden':($lang==='ar'?'الملفات':'Files') ?></th>
                    <th style="padding:10px 14px;text-align:left;font-weight:700;color:#374151;"><?= $lang==='nl'?'Geüpload Op':($lang==='ar'?'تاريخ الرفع':'Uploaded At') ?></th>
                    <th style="padding:10px 14px;text-align:center;font-weight:700;color:#374151;"><?= t('status') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($previousBatches as $batch): ?>
                <tr style="border-bottom:1px solid #f3f4f6;">
                    <td style="padding:10px 14px;font-family:monospace;color:#1a6b3c;"><?= htmlspecialchars($batch['batch_id']) ?></td>
                    <td style="padding:10px 14px;text-align:center;font-weight:600;"><?= $batch['file_count'] ?></td>
                    <td style="padding:10px 14px;color:#6b7280;"><?= date('d M Y H:i', strtotime($batch['uploaded_at'])) ?></td>
                    <td style="padding:10px 14px;text-align:center;">
                        <?php
                        $statusColors = ['pending'=>'#fef3c7;color:#92400e', 'reviewed'=>'#dbeafe;color:#1e40af', 'approved'=>'#d1fae5;color:#065f46', 'rejected'=>'#fee2e2;color:#991b1b'];
                        $sc = $statusColors[$batch['status']] ?? '#f3f4f6;color:#6b7280';
                        $statusLabels = [
                            'pending'  => $lang==='nl'?'In Behandeling':($lang==='ar'?'قيد الانتظار':'Pending'),
                            'reviewed' => $lang==='nl'?'Beoordeeld':($lang==='ar'?'تمت المراجعة':'Reviewed'),
                            'approved' => $lang==='nl'?'Goedgekeurd':($lang==='ar'?'موافق عليه':'Approved'),
                            'rejected' => $lang==='nl'?'Afgewezen':($lang==='ar'?'مرفوض':'Rejected'),
                        ];
                        $statusLabel = $statusLabels[$batch['status']] ?? ucfirst($batch['status']);
                        ?>
                        <span style="padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:<?= $sc ?>"><?= $statusLabel ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Hidden form for finalization -->
<form id="finalizeForm" method="POST" style="display:none;">
    <input type="hidden" name="finalize_upload" value="1">
    <input type="hidden" name="batch_id" id="finalBatchId">
    <input type="hidden" name="upload_notes" id="finalNotes">
</form>

<script>
const BASE_URL = '<?= $B ?>';
const batchId = 'B' + Date.now();
let selectedFiles = [];
let uploadedFileIds = [];
let uploadedCount = 0;

// Language strings
const lang = '<?= $lang ?>';
const str = {
    filesSelected: lang==='nl' ? ' bestand(en) geselecteerd' : (lang==='ar' ? ' ملفات محددة' : ' file(s) selected'),
    filesUploaded: lang==='nl' ? ' bestand(en) geüpload ✓' : (lang==='ar' ? ' ملفات تم رفعها ✓' : ' file(s) uploaded ✓'),
    uploading: lang==='nl' ? 'Uploaden...' : (lang==='ar' ? 'جارٍ الرفع...' : 'Uploading...'),
    processed: lang==='nl' ? ' / {total} bestanden verwerkt' : (lang==='ar' ? ' / {total} ملفات تمت معالجتها' : ' / {total} files processed'),
    failed: lang==='nl' ? ' ({n} mislukt)' : (lang==='ar' ? ' ({n} فشل)' : ' ({n} failed)'),
    uploadedSuccess: lang==='nl' ? ' succesvol geüpload' : (lang==='ar' ? ' تم الرفع بنجاح' : ' uploaded successfully'),
    pending: lang==='nl' ? 'In behandeling' : (lang==='ar' ? 'قيد الانتظار' : 'Pending'),
    uploadFirst: lang==='nl' ? 'Upload eerst bestanden voordat u verzendt.' : (lang==='ar' ? 'يرجى رفع الملفات أولاً قبل الإرسال.' : 'Please upload files first before sending.'),
    confirmSend: lang==='nl' ? ' certificaat/certificaten naar HQC sturen ter beoordeling? Ze worden onmiddellijk op de hoogte gesteld.' : (lang==='ar' ? ' شهادة/شهادات إلى HQC للمراجعة؟ سيتم إخطارهم فوراً.' : ' certificate(s) to HQC for review? They will be notified immediately.'),
    networkError: lang==='nl' ? 'Netwerkfout' : (lang==='ar' ? 'خطأ في الشبكة' : 'Network error'),
};

function handleFileSelection(files) {
    const newFiles = Array.from(files);
    selectedFiles = selectedFiles.concat(newFiles);
    renderFileList();
    document.getElementById('uploadBtn').disabled = selectedFiles.length === 0;
    document.getElementById('certFiles').value = '';
}

function renderFileList() {
    const container = document.getElementById('fileItems');
    const listDiv = document.getElementById('fileList');
    const counter = document.getElementById('uploadCounter');

    counter.textContent = selectedFiles.length + str.filesSelected;

    if (selectedFiles.length === 0) {
        listDiv.style.display = 'none';
        return;
    }
    listDiv.style.display = 'block';

    container.innerHTML = selectedFiles.map((f, i) => {
        const size = (f.size / 1024 / 1024).toFixed(2);
        const ext = f.name.split('.').pop().toLowerCase();
        const icon = ['pdf'].includes(ext) ? 'fa-file-pdf' : ['jpg','jpeg','png','gif','bmp','tiff','tif','webp'].includes(ext) ? 'fa-file-image' : ['xlsx','xls'].includes(ext) ? 'fa-file-excel' : ['doc','docx'].includes(ext) ? 'fa-file-word' : ['zip'].includes(ext) ? 'fa-file-archive' : 'fa-file';
        const color = ['pdf'].includes(ext) ? '#dc2626' : ['jpg','jpeg','png','gif','bmp','tiff','tif','webp'].includes(ext) ? '#2563eb' : ['xlsx','xls'].includes(ext) ? '#16a34a' : '#6b7280';
        return `<div id="fileItem_${i}" style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-bottom:1px solid #f3f4f6;">
            <i class="fas ${icon}" style="color:${color};font-size:20px;width:24px;text-align:center;"></i>
            <div style="flex:1;min-width:0;">
                <div style="font-size:13px;font-weight:600;color:#1f2937;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escHtml(f.name)}</div>
                <div style="font-size:11px;color:#9ca3af;">${size} MB</div>
            </div>
            <div id="fileStatus_${i}" style="font-size:11px;color:#9ca3af;">${str.pending}</div>
            <button type="button" onclick="removeFile(${i})" style="background:none;border:none;color:#9ca3af;cursor:pointer;padding:4px;"><i class="fas fa-times"></i></button>
        </div>`;
    }).join('');
}

function removeFile(idx) {
    selectedFiles.splice(idx, 1);
    renderFileList();
    document.getElementById('uploadBtn').disabled = selectedFiles.length === 0;
}

function clearAllFiles() {
    selectedFiles = [];
    renderFileList();
    document.getElementById('uploadBtn').disabled = true;
    document.getElementById('sendBtn').disabled = true;
}

function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

async function startUpload() {
    if (selectedFiles.length === 0) return;

    document.getElementById('uploadBtn').disabled = true;
    document.getElementById('progressSection').style.display = 'block';

    const total = selectedFiles.length;
    let done = 0;
    let failed = 0;

    for (let i = 0; i < selectedFiles.length; i++) {
        const file = selectedFiles[i];
        const statusEl = document.getElementById('fileStatus_' + i);
        if (statusEl) statusEl.innerHTML = '<span style="color:#f59e0b;">' + str.uploading + '</span>';

        const formData = new FormData();
        formData.append('ajax_upload', '1');
        formData.append('batch_id', batchId);
        formData.append('cert_file', file);

        try {
            const resp = await fetch(BASE_URL + '/portal/upload-certificates.php', { method: 'POST', body: formData, credentials: 'same-origin' });
            const data = await resp.json();

            if (data.success) {
                done++;
                uploadedFileIds.push(data.file_id);
                if (statusEl) statusEl.innerHTML = '<span style="color:#1a6b3c;"><i class="fas fa-check-circle"></i> ' + (lang==='nl'?'Geüpload':(lang==='ar'?'تم الرفع':'Uploaded')) + '</span>';
            } else {
                failed++;
                if (statusEl) statusEl.innerHTML = '<span style="color:#dc2626;"><i class="fas fa-times-circle"></i> ' + escHtml(data.error || 'Error') + '</span>';
            }
        } catch (e) {
            failed++;
            if (statusEl) statusEl.innerHTML = '<span style="color:#dc2626;"><i class="fas fa-times-circle"></i> ' + str.networkError + '</span>';
        }

        const pct = Math.round(((i + 1) / total) * 100);
        document.getElementById('progressBar').style.width = pct + '%';
        document.getElementById('progressText').textContent = pct + '%';
        document.getElementById('progressDetail').textContent = (i + 1) + str.processed.replace('{total}', total) + (failed > 0 ? str.failed.replace('{n}', failed) : '');
    }

    uploadedCount = done;
    document.getElementById('progressDetail').textContent = done + str.uploadedSuccess + (failed > 0 ? ', ' + failed + (lang==='nl'?' mislukt':(lang==='ar'?' فشل':' failed')) : '') + '.';

    if (done > 0) {
        document.getElementById('sendBtn').disabled = false;
        document.getElementById('uploadCounter').textContent = done + str.filesUploaded;
    }
    if (failed === 0) {
        document.getElementById('progressBar').style.background = 'linear-gradient(90deg,#1a6b3c,#2d9e5f)';
    }
}

async function sendToHQC() {
    // If user clicked send but files haven't been uploaded yet, upload them first
    if (uploadedCount === 0 && selectedFiles.length > 0) {
        await startUpload();
    }

    if (uploadedCount === 0) {
        alert(str.uploadFirst);
        return;
    }

    if (!confirm((lang==='nl'?'Weet u zeker dat u ':(lang==='ar'?'هل أنت متأكد من إرسال ':'Send ')) + uploadedCount + str.confirmSend)) return;

    document.getElementById('finalBatchId').value = batchId;
    document.getElementById('finalNotes').value = document.getElementById('uploadNotes').value;
    document.getElementById('finalizeForm').submit();
}

// Drag and drop
const dropZone = document.getElementById('dropZone');
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.style.background = '#e8f5ee'; dropZone.style.borderColor = '#1a6b3c'; });
dropZone.addEventListener('dragleave', () => { dropZone.style.background = '#f0f7f3'; dropZone.style.borderColor = '#2d9e5f'; });
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.style.background = '#f0f7f3';
    dropZone.style.borderColor = '#2d9e5f';
    handleFileSelection(e.dataTransfer.files);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
