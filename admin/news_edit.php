<?php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$id = $_GET['id'] ?? 0;

// Buscar notícia
$stmt = $db->prepare("SELECT n.*, s.name as source_name FROM news n LEFT JOIN sources s ON n.source_id = s.id WHERE n.id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();

if (!$news) {
    header('Location: news.php');
    exit;
}

// Atualizar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'] ?: null;
    $region_id = $_POST['region_id'] ?: null;
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    $stmt = $db->prepare("UPDATE news SET category_id=?, region_id=?, is_published=?, is_featured=? WHERE id=?");
    $stmt->execute([$category_id, $region_id, $is_published, $is_featured, $id]);
    
    header('Location: news.php?filter=pending');
    exit;
}

$categories = $db->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();
$regions = $db->query("SELECT * FROM regions WHERE is_active = 1")->fetchAll();

$pageTitle = 'Editar Notícia';
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-9 col-lg-10 p-4 ms-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-pencil"></i> Revisar Notícia</h2>
                <a href="news.php" class="btn btn-outline-secondary">Voltar</a>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card mb-4">
                        <?php if ($news['image_url']): ?>
                            <img src="<?= $news['image_url'] ?>" class="card-img-top" style="max-height: 300px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <h4><?= htmlspecialchars($news['title']) ?></h4>
                            <p class="text-muted">
                                <i class="bi bi-link"></i> Fonte: <a href="<?= $news['original_url'] ?>" target="_blank"><?= $news['source_name'] ?></a> | 
                                <i class="bi bi-calendar"></i> <?= formatDate($news['published_at']) ?>
                            </p>
                            <hr>
                            <p><?= nl2br(htmlspecialchars($news['summary'])) ?></p>
                            <?php if ($news['content'] && $news['content'] != $news['summary']): ?>
                                <div class="mt-3 p-3 bg-light rounded">
                                    <?= nl2br(htmlspecialchars($news['content'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card sticky-top" style="top: 20px;">
                        <div class="card-header">
                            <h5 class="mb-0">Ações</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Categoria</label>
                                    <select name="category_id" class="form-select">
                                        <option value="">-- Selecionar --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= $news['category_id']==$cat['id']?'selected':'' ?>>
                                                <?= $cat['name'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Região</label>
                                    <select name="region_id" class="form-select">
                                        <option value="">-- Selecionar --</option>
                                        <?php foreach ($regions as $reg): ?>
                                            <option value="<?= $reg['id'] ?>" <?= $news['region_id']==$reg['id']?'selected':'' ?>>
                                                <?= $reg['name'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3 form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_published" id="pub" <?= $news['is_published']?'checked':'' ?>>
                                    <label class="form-check-label" for="pub">Publicar no site</label>
                                </div>
                                
                                <div class="mb-3 form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="feat" <?= $news['is_featured']?'checked':'' ?>>
                                    <label class="form-check-label" for="feat">Destacar notícia</label>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="bi bi-check-circle"></i> Salvar e Publicar
                                    </button>
                                    <a href="news.php" class="btn btn-outline-secondary">Cancelar</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>