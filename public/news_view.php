<?php 
$pageTitle = 'Ler Notícia';
require_once '../includes/header.php'; 

$db = Database::getInstance()->getConnection();
$slug = $_GET['slug'] ?? '';

// Procura a notícia pelo slug e verifica se está publicada
$stmt = $db->prepare("
    SELECT n.*, s.name as source_name, s.logo_url, c.name as category_name, c.color as category_color
    FROM news n 
    LEFT JOIN sources s ON n.source_id = s.id 
    LEFT JOIN categories c ON n.category_id = c.id
    WHERE n.slug = ? AND n.is_published = 1
");
$stmt->execute([$slug]);
$item = $stmt->fetch();

if (!$item) {
    echo "<div class='container py-5'><div class='alert alert-warning'>Notícia não encontrada ou ainda não publicada.</div></div>";
    require_once '../includes/footer.php';
    exit;
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <header class="mb-4">
                <?php if ($item['category_name']): ?>
                    <span class="badge mb-2" style="background: <?= $item['category_color'] ?>">
                        <?= $item['category_name'] ?>
                    </span>
                <?php endif; ?>
                <h1 class="display-5 fw-bold"><?= htmlspecialchars($item['title']) ?></h1>
                <div class="text-muted d-flex align-items-center gap-3 mt-3">
                    <span><i class="bi bi-calendar3"></i> <?= formatDate($item['published_at']) ?></span>
                    <span><i class="bi bi-person"></i> <?= $item['author'] ?? 'Redação' ?></span>
                    <span><i class="bi bi-newspaper"></i> <?= $item['source_name'] ?></span>
                </div>
            </header>

            <?php if ($item['image_url']): ?>
                <figure class="mb-4">
                    <img src="<?= $item['image_url'] ?>" class="img-fluid rounded-4 w-100" style="max-height: 500px; object-fit: cover;" alt="<?= htmlspecialchars($item['title']) ?>">
                </figure>
            <?php endif; ?>

            <div class="news-body fs-5" style="line-height: 1.8;">
                <p class="lead fw-normal text-secondary mb-4">
                    <?= nl2br(htmlspecialchars($item['summary'])) ?>
                </p>
                <div class="full-content">
                    <?= $item['content'] // Exibe o conteúdo completo vindo do RSS ?>
                </div>
            </div>

            <hr class="my-5">

            <div class="bg-light p-4 rounded-3 d-flex justify-content-between align-items-center">
                <div>
                    <p class="mb-0 text-muted">Fonte original:</p>
                    <h6 class="mb-0"><?= $item['source_name'] ?></h6>
                </div>
                <a href="<?= $item['original_url'] ?>" target="_blank" class="btn btn-primary">
                    Ler no site original <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </div>
            
            <div class="mt-4">
                <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar às notícias</a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>