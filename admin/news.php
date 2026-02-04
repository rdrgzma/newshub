<?php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// Ações em massa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['bulk_action'] ?? '';
    $ids = $_POST['selected'] ?? [];
    
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        switch ($action) {
            case 'publish':
                $db->prepare("UPDATE news SET is_published = 1 WHERE id IN ($placeholders)")->execute($ids);
                break;
            case 'unpublish':
                $db->prepare("UPDATE news SET is_published = 0 WHERE id IN ($placeholders)")->execute($ids);
                break;
            case 'feature':
                $db->prepare("UPDATE news SET is_featured = 1 WHERE id IN ($placeholders)")->execute($ids);
                break;
            case 'delete':
                $db->prepare("DELETE FROM news WHERE id IN ($placeholders)")->execute($ids);
                break;
        }
    }
}

// Filtros
$filter = $_GET['filter'] ?? 'all';
$category_filter = $_GET['category'] ?? '';
$region_filter = $_GET['region'] ?? '';

$sql = "SELECT n.*, c.name as category_name, c.color as category_color, 
               r.name as region_name, s.name as source_name
        FROM news n
        LEFT JOIN categories c ON n.category_id = c.id
        LEFT JOIN regions r ON n.region_id = r.id
        LEFT JOIN sources s ON n.source_id = s.id
        WHERE 1=1";
$params = [];

if ($filter === 'pending') {
    $sql .= " AND n.is_published = 0";
} elseif ($filter === 'published') {
    $sql .= " AND n.is_published = 1";
} elseif ($filter === 'featured') {
    $sql .= " AND n.is_featured = 1";
}

if ($category_filter) {
    $sql .= " AND n.category_id = ?";
    $params[] = $category_filter;
}
if ($region_filter) {
    $sql .= " AND n.region_id = ?";
    $params[] = $region_filter;
}

$sql .= " ORDER BY n.fetched_at DESC LIMIT 50";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$news = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();
$regions = $db->query("SELECT * FROM regions WHERE is_active = 1")->fetchAll();

$pageTitle = 'Gerenciar Notícias';
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; // Incluir sidebar similar ao dashboard ?>
        <div class="col-md-9 col-lg-10 p-4 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-file-text"></i> Notícias</h2>
                <div class="d-flex gap-2">
                    <a href="?filter=all" class="btn btn-<?= $filter=='all' ? 'primary' : 'outline-primary' ?>">Todas</a>
                    <a href="?filter=pending" class="btn btn-<?= $filter=='pending' ? 'warning' : 'outline-warning' ?>">
                        Pendentes <?php $pending = $db->query("SELECT COUNT(*) FROM news WHERE is_published=0")->fetchColumn(); if($pending): ?><span class="badge bg-danger"><?=$pending?></span><?php endif; ?>
                    </a>
                    <a href="?filter=published" class="btn btn-<?= $filter=='published' ? 'success' : 'outline-success' ?>">Publicadas</a>
                </div>
            </div>

            <form method="POST" id="bulkForm">
                <div class="card mb-3">
                    <div class="card-body d-flex gap-2 align-items-center">
                        <select name="bulk_action" class="form-select w-auto" required>
                            <option value="">Ações em massa...</option>
                            <option value="publish">Publicar Selecionadas</option>
                            <option value="unpublish">Despublicar Selecionadas</option>
                            <option value="feature">Destacar Selecionadas</option>
                            <option value="delete" class="text-danger">Excluir Selecionadas</option>
                        </select>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Confirmar ação em massa?')">Aplicar</button>
                        
                        <div class="ms-auto d-flex gap-2">
                            <select name="category" class="form-select" onchange="this.form.submit()">
                                <option value="">Todas Categorias</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $category_filter==$cat['id']?'selected':'' ?>><?= $cat['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="region" class="form-select" onchange="this.form.submit()">
                                <option value="">Todas Regiões</option>
                                <?php foreach ($regions as $reg): ?>
                                    <option value="<?= $reg['id'] ?>" <?= $region_filter==$reg['id']?'selected':'' ?>><?= $reg['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" class="form-check-input" id="selectAll"></th>
                                    <th>Notícia</th>
                                    <th>Categoria</th>
                                    <th>Região</th>
                                    <th>Fonte</th>
                                    <th>Status</th>
                                    <th>Data</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($news as $item): ?>
                                    <tr class="<?= $item['is_featured'] ? 'table-warning' : '' ?>">
                                        <td><input type="checkbox" name="selected[]" value="<?= $item['id'] ?>" class="form-check-input row-check"></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($item['image_url']): ?>
                                                    <img src="<?= $item['image_url'] ?>" class="rounded me-2" width="60" height="40" style="object-fit:cover">
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?= truncate($item['title'], 50) ?></strong>
                                                    <?php if ($item['is_featured']): ?>
                                                        <span class="badge bg-warning text-dark ms-1"><i class="bi bi-star-fill"></i></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($item['category_name']): ?>
                                                <span class="badge" style="background: <?= $item['category_color'] ?>"><?= $item['category_name'] ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Sem categoria</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $item['region_name'] ?? '-' ?></td>
                                        <td><?= $item['source_name'] ?></td>
                                        <td>
                                            <?php if ($item['is_published']): ?>
                                                <span class="badge bg-success">Publicada</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pendente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDate($item['fetched_at']) ?></td>
                                        <td>
                                            <a href="news_edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="<?= $item['original_url'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});
</script>

<?php require_once '../includes/footer.php'; ?>