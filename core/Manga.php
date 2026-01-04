<?php
// core/Manga.php
require_once __DIR__ . '/../config/db.php';

class Manga {
    public static function getHot($limit = 12) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM mangas WHERE is_hot = 1 ORDER BY views_week DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getNew($limit = 12) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM mangas ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function findById($id) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM mangas WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public static function getChapters($mangaId) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM chapters WHERE manga_id = :id AND is_published = 1 ORDER BY chapter_number ASC");
        $stmt->execute([':id' => $mangaId]);
        return $stmt->fetchAll();
    }

    public static function getChapter($chapterId) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM chapters WHERE id = :id");
        $stmt->execute([':id' => $chapterId]);
        return $stmt->fetch();
    }
}
