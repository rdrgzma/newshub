<?php 
$pageTitle = 'Últimas Notícias';
require_once '../includes/header.php'; 

$db = Database::getInstance()->getConnection();

// Filtros
$category = $_GET['categoria'] ?? null;
$region = $_GET['regiao'] ?? null;
$search = $_GET['busca'] ?? null;

$sql = "SELECT n.*, c.name as category_name, c.color as category_color, 
               c.slug as category_slug, r.name as region_name, s.name as source_name, s.logo_url
        FROM news n
        LEFT JOIN categories c ON n.category_id = c.id
        LEFT JOIN regions r ON n.region_id = r.id
        LEFT JOIN sources s ON n.source_id = s.id
        WHERE n.is_published = 1";
$params = [];

if ($category) { $sql .= " AND c.slug = ?"; $params[] = $category; }
if ($region) { $sql .= " AND r.id = ?"; $params[] = $region; }
if ($search) { $sql .= " AND (n.title LIKE ? OR n.summary LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql .= " ORDER BY n.published_at DESC LIMIT 20";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$news = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();
$regions = $db->query("SELECT * FROM regions WHERE is_active = 1")->fetchAll();
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8">
            <h2 class="mb-4">Últimas Notícias</h2>
            
            <?php if (empty($news)): ?>
                <div class="alert alert-info">Nenhuma notícia encontrada.</div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($news as $item): ?>
                        <div class="col-md-6">
                            <article class="card news-card h-100 border-0 shadow-sm">
                                <div class="position-relative overflow-hidden" style="height: 200px;">
                                    <img src="<?= $item['image_url'] ?? 'https://via.placeholder.com/400x200' ?>" 
                                         class="card-img-top h-100 w-100" style="object-fit: cover;" alt="">
                                    <?php if ($item['category_name']): ?>
                                        <span class="badge position-absolute top-0 start-0 m-3" style="background: <?= $item['category_color'] ?>">
                                            <?= $item['category_name'] ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <small class="text-muted"><i class="bi bi-clock"></i> <?= formatDate($item['published_at']) ?></small>
                                        <small class="fw-bold"><?= $item['source_name'] ?></small>
                                    </div>
                                    <h5 class="card-title fw-bold"><?= htmlspecialchars($item['title']) ?></h5>
                                    <p class="card-text text-muted small"><?= truncate($item['summary'], 100) ?></p>
                                    <a href="news_view.php?slug=<?= $item['slug'] ?>" class="btn btn-sm btn-primary mt-2">
                                        Ler notícia completa
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        </div>
</div>

<?php require_once '../includes/footer.php'; ?>