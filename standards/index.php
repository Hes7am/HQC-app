<?php
$pageTitle = 'Halal Standards';
require_once '../includes/header.php';
$db = getDB();
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM halal_standards WHERE is_active = 1";
$params = [];
if ($category) { $query .= " AND category = ?"; $params[] = $category; }
if ($search) { $query .= " AND (code LIKE ? OR name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$query .= " ORDER BY category, code";
$stmt = $db->prepare($query);
$stmt->execute($params);
$standards = $stmt->fetchAll();
$categories = $db->query("SELECT DISTINCT category FROM halal_standards WHERE is_active=1 ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$catClass = ['UAE Standards'=>'cat-uae','GSO Standards'=>'cat-gso','OIC/SMIIC Standards'=>'cat-oic','ISO Standards'=>'cat-iso','National Standards'=>'cat-national'];
?>
<div class="page-header">
  <div class="page-header-inner">
    <div class="page-title-group">
      <div class="page-icon"><i class="fas fa-book"></i></div>
      <div>
        <h1 class="page-title"><?= t('standards') ?></h1>
        <p class="page-subtitle">All applicable Halal certification standards and references</p>
      </div>
    </div>
  </div>
</div>
<!-- Filter Bar -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-body" style="padding:16px 20px;">
    <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
      <input data-live-search type="text" name="search" value="<?= sanitize($search) ?>" placeholder="Search standards..." class="form-control" style="max-width:280px;">
      <select name="category" class="form-control" style="max-width:220px;">
        <option value="">All Categories</option>
        <?php foreach($categories as $cat): ?>
        <option value="<?= sanitize($cat) ?>" <?= $category===$cat?'selected':'' ?>><?= sanitize($cat) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
      <a href="<?= $B ?>/standards/index.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Reset</a>
      <span class="badge badge-green" style="margin-left:auto;"><?= count($standards) ?> standards</span>
    </form>
  </div>
</div>
<!-- Standards Grid -->
<?php
$grouped = [];
foreach ($standards as $s) { $grouped[$s['category']][] = $s; }
echo '<div class="searchable-list">';
foreach ($grouped as $cat => $items):
?>
<div style="margin-bottom:28px;">
  <h3 style="font-size:15px;font-weight:700;color:var(--primary-dark);margin-bottom:14px;display:flex;align-items:center;gap:8px;">
    <span class="standard-category-badge <?= $catClass[$cat] ?? 'cat-iso' ?>"><?= sanitize($cat) ?></span>
    <span style="color:var(--gray-400);font-weight:400;font-size:13px;">(<?= count($items) ?> standards)</span>
  </h3>
  <div class="standards-grid">
    <?php foreach($items as $s): ?>
    <div class="standard-card">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
        <span class="standard-code"><?= sanitize($s['code']) ?></span>
        <span class="standard-category-badge <?= $catClass[$s['category']] ?? 'cat-iso' ?>"><?= sanitize($s['category']) ?></span>
      </div>
      <div class="standard-name"><?= sanitize($s['name']) ?></div>
      <?php if ($s['description']): ?>
      <div class="standard-desc"><?= sanitize($s['description']) ?></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; echo '</div>'; ?>
<?php require_once '../includes/footer.php'; ?>
