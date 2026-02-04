<?php
require_once '../config/database.php';

header('Content-Type: application/json');

class RSSFetcher {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function fetchAll() {
        $sources = $this->db->query("SELECT * FROM sources WHERE is_active = 1")->fetchAll();
        $results = [];
        
        foreach ($sources as $source) {
            try {
                $count = $this->fetchSource($source);
                $results[] = [
                    'source' => $source['name'],
                    'imported' => $count,
                    'status' => 'success'
                ];
                
                // Atualizar last_fetch
                $this->db->prepare("UPDATE sources SET last_fetch = NOW() WHERE id = ?")
                         ->execute([$source['id']]);
                         
            } catch (Exception $e) {
                $results[] = [
                    'source' => $source['name'],
                    'error' => $e->getMessage(),
                    'status' => 'error'
                ];
            }
        }
        
        return $results;
    }
    
    private function fetchSource($source) {
        $xml = @simplexml_load_file($source['rss_url']);
        if (!$xml) {
            throw new Exception("Não foi possível carregar o feed");
        }
        
        $imported = 0;
        
        // Detectar formato (RSS 2.0 ou Atom)
        $items = $xml->channel->item ?? $xml->entry ?? [];
        
        foreach ($items as $item) {
            $title = (string)($item->title ?? '');
            $link = (string)($item->link ?? $item->guid ?? '');
            $description = (string)($item->description ?? $item->summary ?? '');
            $pubDate = (string)($item->pubDate ?? $item->published ?? '');
            
            // Tentar encontrar imagem
            $image = '';
            if (isset($item->enclosure['url'])) {
                $image = (string)$item->enclosure['url'];
            } elseif (isset($item->children('media', true)->thumbnail->attributes()->url)) {
                $image = (string)$item->children('media', true)->thumbnail->attributes()->url;
            }
            
            // Verificar se já existe
            $check = $this->db->prepare("SELECT id FROM news WHERE original_url = ? OR title = ?");
            $check->execute([$link, $title]);
            if ($check->fetch()) continue;
            
            // Inserir notícia (não publicada por padrão)
            $slug = slugify($title) . '-' . time();
            $published = date('Y-m-d H:i:s', strtotime($pubDate) ?: time());
            
            $stmt = $this->db->prepare("
                INSERT INTO news (source_id, category_id, region_id, title, slug, summary, 
                                content, image_url, original_url, published_at, is_published)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
            ");
            
            $stmt->execute([
                $source['id'],
                $source['default_category_id'],
                $source['default_region_id'],
                $title,
                $slug,
                strip_tags($description),
                $description,
                $image,
                $link,
                $published
            ]);
            
            $imported++;
        }
        
        return $imported;
    }
}

// Executar
$fetcher = new RSSFetcher();
$results = $fetcher->fetchAll();
// se sucesso redirecionar




echo json_encode([
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'results' => $results
], JSON_PRETTY_PRINT);