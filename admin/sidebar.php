<div class="col-md-3 col-lg-2 admin-sidebar p-0">
    <div class="p-3 text-white">
        <h4><i class="bi bi-newspaper"></i> NewsHub</h4>
        <small> painel administrativo</small>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'news.php' ? 'active' : '' ?>" href="news.php">
            <i class="bi bi-file-text"></i> Notícias
            <?php 
            $stmt_pending = $db->query("SELECT COUNT(*) FROM news WHERE is_published = 0");
            $pending_count = $stmt_pending->fetchColumn();
            if($pending_count > 0): 
            ?>
                <span class="badge bg-danger ms-2"><?= $pending_count ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'sources.php' ? 'active' : '' ?>" href="sources.php">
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