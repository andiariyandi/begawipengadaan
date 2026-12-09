<?php

namespace App\Models\Knowledge;

use CodeIgniter\Model;

class ArticleModel extends Model
{
    protected $table         = 'knowledge_articles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'type', 'title', 'slug', 'summary', 'content',
        'workflow_status', 'visibility',
        'featured', 'carousel_enabled', 'carousel_order',
        'cover_file_id', 'cover_url', 'attachment_file_id',
        'reading_time', 'source_url', 'organization_unit', 'procurement_stage',
        'case_severity', 'resolution_summary', 'legal_basis', 'sort_order',
        'document_category', 'document_version',
        'author_id', 'reviewed_by', 'published_by',
        'published_at', 'archived_at',
    ];

    /**
     * List untuk dashboard/workspace: filter opsional type (null = semua tipe), status, keyword, kategori.
     */
    public function listArticles(?string $type, ?string $status = null, ?string $keyword = null, ?int $categoryId = null): array
    {
        $builder = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, fa.original_name AS cover_original_name, fatt.original_name AS attachment_original_name')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->join('file_assets fatt', 'fatt.id = ka.attachment_file_id AND fatt.deleted_at IS NULL', 'left')
            ->where('ka.deleted_at IS NULL', null, false)
            ->orderBy('ka.featured', 'DESC')
            ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('ka.updated_at', 'DESC');
        if ($type !== null && $type !== '') {
            $builder->where('ka.type', $type);
        }
        if ($status !== null && $status !== '') {
            $builder->where('ka.workflow_status', $status);
        }
        if ($keyword !== null && $keyword !== '') {
            $builder->groupStart()
                ->like('ka.title', $keyword)
                ->orLike('ka.summary', $keyword)
                ->groupEnd();
        }
        if ($categoryId !== null && $categoryId > 0) {
            $builder->join('knowledge_article_categories kac', 'kac.article_id = ka.id', 'inner')
                ->where('kac.category_id', $categoryId)
                ->groupBy('ka.id');
        }
        return $builder->get()->getResultArray();
    }

    /**
     * Detail + relasi kategori, tag, dan author.
     */
    public function detail(int $id): ?array
    {
        $row = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, u.email AS author_email,
                      fa.original_name AS cover_original_name, fa.mime_type AS cover_mime_type, fa.size_bytes AS cover_size_bytes,
                      fatt.original_name AS attachment_original_name, fatt.mime_type AS attachment_mime_type, fatt.size_bytes AS attachment_size_bytes, fatt.extension AS attachment_extension')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->join('file_assets fatt', 'fatt.id = ka.attachment_file_id AND fatt.deleted_at IS NULL', 'left')
            ->where('ka.id', $id)
            ->where('ka.deleted_at IS NULL', null, false)
            ->get()->getRowArray();
        if ($row === null) {
            return null;
        }
        $row['categories'] = $this->db->table('knowledge_article_categories k')
            ->select('kc.id, kc.name, kc.slug')
            ->join('knowledge_categories kc', 'kc.id = k.category_id')
            ->where('k.article_id', $id)
            ->get()->getResultArray();
        $row['tags'] = $this->db->table('knowledge_article_tags k')
            ->select('kt.id, kt.name, kt.slug')
            ->join('knowledge_tags kt', 'kt.id = k.tag_id')
            ->where('k.article_id', $id)
            ->get()->getResultArray();
        return $row;
    }

    /**
     * Generate slug unik.
     */
    public function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = url_title($title, '-', true);
        if ($base === '') {
            $base = 'artikel-' . substr(md5(uniqid('', true)), 0, 6);
        }
        $slug = $base;
        $i = 1;
        while ($this->slugExists($slug, $ignoreId)) {
            $i++;
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        $builder = $this->db->table('knowledge_articles')->where('slug', $slug);
        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }
        return $builder->countAllResults() > 0;
    }

    /**
     * Sinkron kategori (replace).
     */
    public function syncCategories(int $articleId, array $categoryIds): void
    {
        $this->db->table('knowledge_article_categories')->where('article_id', $articleId)->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($categoryIds as $cid) {
            $cid = (int) $cid;
            if ($cid < 1) {
                continue;
            }
            $this->db->table('knowledge_article_categories')->insert([
                'article_id'  => $articleId,
                'category_id' => $cid,
                'created_at'  => $now,
            ]);
        }
    }

    /**
     * Sinkron tag (replace). Tag baru akan dibuat otomatis jika belum ada.
     */
    public function syncTags(int $articleId, array $tagNames, TagModel $tagModel): void
    {
        $this->db->table('knowledge_article_tags')->where('article_id', $articleId)->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($tagNames as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $slug = url_title($name, '-', true);
            $tag = $tagModel->where('slug', $slug)->first();
            if ($tag === null) {
                $tagModel->insert(['name' => $name, 'slug' => $slug]);
                $tag = $tagModel->where('slug', $slug)->first();
            }
            $this->db->table('knowledge_article_tags')->insert([
                'article_id' => $articleId,
                'tag_id'     => (int) $tag['id'],
                'created_at' => $now,
            ]);
        }
    }
}