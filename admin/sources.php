<?php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$message = '';

// Adicionar/Editar fonte
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $name = $_POST['name'];
    $rss_url = $_POST['rss_url'];
    $website_url = $_POST['website_url'];
    $logo_url = $_POST['logo_url'];
    $category_id = $_POST['default_category_id'] ?: null;
    $region_id = $_POST['default_region_id'] ?: null;
    
    if ($id) {
        $stmt = $db->prepare("UPDATE sources SET name=?, rss_url=?, website_url=?, logo_url=?, 
                              default_category_id=?, default_region_id=? WHERE id=?");
        $stmt->execute([$name, $rss_url, $website_url, $logo_url, $category_id, $region_id, $id]);
        $message = 'Fonte atualizada com sucesso!';
    } else {
        $stmt = $db->prepare("INSERT INTO sources (name, rss_url, website_url, logo_url, default_category_id, default_region_id) 
                              VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $rss_url, $website_url, $logo_url, $category_id, $region_id]);
        $message = 'Fonte adicionada com sucesso!';
    }
}

// Deletar
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM sources WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: sources.php');
    exit;
}

// Toggle status
if (isset($_GET['toggle'])) {
    $db->prepare("UPDATE sources SET is_active = NOT is_active WHERE id = ?")->execute([$_GET['toggle']]);
    header('Location: sources.php');
    exit;
}

$sources = $db->query("
    SELECT s.*, c.name as category_name, r.name as region_name,
           (SELECT COUNT(*) FROM news WHERE source_id = s.id) as news_count
    FROM sources s
    LEFT JOIN categories c ON s.default_category_id = c.id
    LEFT JOIN regions r ON s.default_region_id = r.id
    ORDER BY s.created_at DESC
")->fetchAll();

$categories = $db->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();
$regions = $db->query("SELECT * FROM regions WHERE is_active = 1")->fetchAll();

$pageTitle = 'Fontes RSS';
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; // Incluir sidebar similar ao dashboard ?>
        
        <div class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-rss"></i> Fontes de Notícias</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sourceModal">
                    <i class="bi bi-plus"></i> Nova Fonte
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Fonte</th>
                                <th>Categoria Padrão</th>
                                <th>Região Padrão</th>
                                <th>Notícias</th>
                                <th>Última Busca</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sources as $src): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($src['logo_url']): ?>
                                                <img src="<?= $src['logo_url'] ?>" height="30" class="me-2">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= $src['name'] ?></strong>
                                                <br><small class="text-muted"><?= truncate($src['rss_url'], 40) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= $src['category_name'] ?? '-' ?></td>
                                    <td><?= $src['region_name'] ?? '-' ?></td>
                                    <td><span class="badge bg-secondary"><?= $src['news_count'] ?></span></td>
                                    <td><?= $src['last_fetch'] ? formatDate($src['last_fetch']) : 'Nunca' ?></td>
                                    <td>
                                        <a href="?toggle=<?= $src['id'] ?>" class="badge bg-<?= $src['is_active'] ? 'success' : 'danger' ?>">
                                            <?= $src['is_active'] ? 'Ativo' : 'Inativo' ?>
                                        </a>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="editSource(<?= htmlspecialchars(json_encode($src)) ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="?delete=<?= $src['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Confirmar exclusão?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="sourceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="id" id="sourceId">
                <div class="modal-header">
                    <h5 class="modal-title">Fonte RSS</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome da Fonte</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL do Feed RSS</label>
                        <input type="url" name="rss_url" class="form-control" required placeholder="https://...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Website</label>
                        <input type="url" name="website_url" class="form-control" placeholder="https://...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Logo URL</label>
                        <input type="url" name="logo_url" class="form-control" placeholder="https://...">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Categoria Padrão</label>
                            <select name="default_category_id" class="form-select">
                                <option value="">-- Selecionar --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Região Padrão</label>
                            <select name="default_region_id" class="form-select">
                                <option value="">-- Selecionar --</option>
                                <?php foreach ($regions as $reg): ?>
                                    <option value="<?= $reg['id'] ?>"><?= $reg['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editSource(data) {
    document.querySelector('[name="id"]').value = data.id;
    document.querySelector('[name="name"]').value = data.name;
    document.querySelector('[name="rss_url"]').value = data.rss_url;
    document.querySelector('[name="website_url"]').value = data.website_url || '';
    document.querySelector('[name="logo_url"]').value = data.logo_url || '';
    document.querySelector('[name="default_category_id"]').value = data.default_category_id || '';
    document.querySelector('[name="default_region_id"]').value = data.default_region_id || '';
    
    new bootstrap.Modal(document.getElementById('sourceModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>