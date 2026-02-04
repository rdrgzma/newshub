<?php 
$pageTitle = 'Últimas Notícias';
require_once '../includes/header.php'; 

$db = Database::getInstance()->getConnection();

// Filtros
$category = $_GET['categoria'] ?? null;
$region = $_GET['regiao'] ?? null;
$search = $_GET['busca'] ?? null;

// Query base
$sql = "SELECT n.*, c.name as category_name, c.color as category_color, 
               c.slug as category_slug, r.name as region_name, s.name as source_name, s.logo_url
        FROM news n
        LEFT JOIN categories c ON n.category_id = c.id
        LEFT JOIN regions r ON n.region_id = r.id
        LEFT JOIN sources s ON n.source_id = s.id
        WHERE n.is_published = 1";
$params = [];

if ($category) {
    $sql .= " AND c.slug = ?";
    $params[] = $category;
}
if ($region) {
    $sql .= " AND r.id = ?";
    $params[] = $region;
}
if ($search) {
    $sql .= " AND (n.title LIKE ? OR n.summary LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY n.published_at DESC LIMIT 20";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$news = $stmt->fetchAll();

// Buscar categorias e regiões para filtros
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();
$regions = $db->query("SELECT * FROM regions WHERE is_active = 1")->fetchAll();
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>public/">
            <i class="bi bi-newspaper"></i> NewsHub
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/admin/">Área Restrita</a>
                </li>
            </ul>
            <form class="d-flex ms-auto" method="GET">
                <input class="form-control me-2" type="search" name="busca" 
                       placeholder="Buscar notícias..." value="<?= htmlspecialchars($search ?? '') ?>">
                <button class="btn btn-outline-light" type="submit"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="row">
        <!-- Conteúdo Principal -->
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <?php if($category): ?>
                        <span class="badge" style="background: <?= $news[0]['category_color'] ?? '#666' ?>">
                            <?= $news[0]['category_name'] ?? 'Categoria' ?>
                        </span>
                    <?php elseif($region): ?>
                        <i class="bi bi-geo-alt"></i> <?= $regions[array_search($region, array_column($regions, 'id'))]['name'] ?? 'Região' ?>
                    <?php else: ?>
                        Últimas Notícias
                    <?php endif; ?>
                </h2>
                <span class="text-muted"><?= count($news) ?> resultados</span>
            </div>

            <?php if (empty($news)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Nenhuma notícia encontrada.
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($news as $item): ?>
                        <div class="col-md-6">
                            <article class="card news-card h-100">
                                <?php if ($item['image_url']): ?>
                                    <div class="position-relative">
                                        <img src="<?= $item['image_url'] ?>" class="card-img-top news-image" alt="">
                                        <?php if ($item['category_name']): ?>
                                            <span class="badge category-badge" style="background: <?= $item['category_color'] ?>">
                                                <?= $item['category_name'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <small class="text-muted">
                                            <i class="bi bi-calendar"></i> <?= formatDate($item['published_at']) ?>
                                        </small>
                                        <?php if ($item['logo_url']): ?>
                                            <img src="<?= $item['logo_url'] ?>" class="source-logo" alt="">
                                        <?php else: ?>
                                            <small class="text-muted"><?= $item['source_name'] ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <h5 class="card-title"><?= htmlspecialchars($item['title']) ?></h5>
                                    <p class="card-text text-muted"><?= truncate($item['summary'] ?? $item['content'], 120) ?></p>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <?php if ($item['region_name']): ?>
                                            <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= $item['region_name'] ?></small>
                                        <?php endif; ?>
                                        <a href="<?= $item['original_url'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            Ler mais <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="sidebar-sticky">
                <!-- Categorias -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-grid"></i> Categorias</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($categories as $cat): ?>
                            <a href="?categoria=<?= $cat['slug'] ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span>
                                    <span class="badge rounded-pill me-2" style="background: <?= $cat['color'] ?>">&nbsp;</span>
                                    <?= $cat['name'] ?>
                                </span>
                                <i class="bi bi-chevron-right small"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Regiões -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-geo-alt"></i> Regiões</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($regions as $reg): ?>
                            <a href="?regiao=<?= $reg['id'] ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <?= $reg['name'] ?>
                                <small class="text-muted"><?= $reg['state_code'] ?? '' ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Fontes -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-rss"></i> Fontes</h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        $sources = $db->query("SELECT name, logo_url FROM sources WHERE is_active = 1 LIMIT 5")->fetchAll();
                        foreach ($sources as $src): 
                        ?>
                            <div class="d-flex align-items-center mb-2">
                                <?php if ($src['logo_url']): ?>
                                    <img src="<?= $src['logo_url'] ?>" height="20" class="me-2" alt="">
                                <?php endif; ?>
                                <small><?= $src['name'] ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>