<?php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// Estatísticas
$stats = [
    'total_news' => $db->query("SELECT COUNT(*) FROM news")->fetchColumn(),
    'published' => $db->query("SELECT COUNT(*) FROM news WHERE is_published = 1")->fetchColumn(),
    'pending' => $db->query("SELECT COUNT(*) FROM news WHERE is_published = 0")->fetchColumn(),
    'sources' => $db->query("SELECT COUNT(*) FROM sources WHERE is_active = 1")->fetchColumn(),
    'today' => $db->query("SELECT COUNT(*) FROM news WHERE DATE(fetched_at) =DATE('now')")->fetchColumn()
];

// Últimas notícias pendentes
$pending_news = $db->query("
    SELECT n.*, c.name as category_name, s.name as source_name 
    FROM news n
    LEFT JOIN categories c ON n.category_id = c.id
    LEFT JOIN sources s ON n.source_id = s.id
    WHERE n.is_published = 0
    ORDER BY n.fetched_at DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard';
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 admin-sidebar p-0">
            <div class="p-3 text-white">
                <h4><i class="bi bi-newspaper"></i> NewsHub</h4>
                <small> painel administrativo</small>
            </div>
            <nav class="nav flex-column">
                <a class="nav-link active" href="index.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a class="nav-link" href="news.php">
                    <i class="bi bi-file-text"></i> Notícias
                    <?php if($stats['pending'] > 0): ?>
                        <span class="badge bg-danger ms-2"><?= $stats['pending'] ?></span>
                    <?php endif; ?>
                </a>
                <a class="nav-link" href="sources.php">
                    <i class="bi bi-rss"></i> Fontes RSS
                </a>
                <a class="nav-link" href="categories.php">
                    <i class="bi bi-grid"></i> Categorias
                </a>
                <a class="nav-link" href="regions.php">
                    <i class="bi bi-geo-alt"></i> Regiões
                </a>
                <div class="mt-auto pt-3 border-top border-secondary">
                    <a class="nav-link text-danger" href="logout.php">
                        <i class="bi bi-box-arrow-right"></i> Sair
                    </a>
                </div>
            </nav>
        </div>

        <!-- Conteúdo -->
        <div class="col-md-9 col-lg-10 p-4">
            <h2 class="mb-4">Dashboard</h2>
            
            <!-- Cards de Estatísticas -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase">Total de Notícias</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_news']) ?></h2>
                            <small class="text-success">
                                <i class="bi bi-arrow-up"></i> +<?= $stats['today'] ?> hoje
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card h-100" style="border-left-color: #27ae60">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase">Publicadas</h6>
                            <h2 class="mb-0 text-success"><?= number_format($stats['published']) ?></h2>
                            <small class="text-muted">
                                <?= round(($stats['published'] / max($stats['total_news'], 1)) * 100) ?>% do total
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card h-100" style="border-left-color: #f39c12">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase">Pendentes</h6>
                            <h2 class="mb-0 text-warning"><?= number_format($stats['pending']) ?></h2>
                            <small class="text-muted">aguardando aprovação</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card h-100" style="border-left-color: #9b59b6">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase">Fontes Ativas</h6>
                            <h2 class="mb-0"><?= $stats['sources'] ?></h2>
                            <small class="text-muted">RSS feeds</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ações Rápidas -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body d-flex gap-2">
                            <a href="fetch_rss.php" class="btn btn-primary">
                                <i class="bi bi-cloud-download"></i> Buscar Notícias Agora
                            </a>
                            <a href="news.php?filter=pending" class="btn btn-warning">
                                <i class="bi bi-check-circle"></i> Revisar Pendentes
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Últimas Pendentes -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Últimas Notícias Pendentes</h5>
                    <a href="news.php" class="btn btn-sm btn-outline-primary">Ver todas</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Fonte</th>
                                <th>Categoria</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_news as $item): ?>
                                <tr>
                                    <td><?= truncate($item['title'], 60) ?></td>
                                    <td><?= $item['source_name'] ?></td>
                                    <td><?= $item['category_name'] ?? '-' ?></td>
                                    <td><?= formatDate($item['fetched_at']) ?></td>
                                    <td>
                                        <a href="news_edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-success">
                                            <i class="bi bi-check"></i> Revisar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pending_news)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-check-circle display-6"></i>
                                        <p class="mt-2">Nenhuma notícia pendente!</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>