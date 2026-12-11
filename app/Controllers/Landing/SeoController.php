<?php

namespace App\Controllers\Landing;

use App\Services\Regulation\RegulationService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Generator Sitemap XML Dinamis untuk Search Engine Optimization (Google / Bing).
 * Memastikan direktori DIREL PBJ, kategori, naskah regulasi publik, serta konten publik
 * lainnya mudah diindeks secara otomatis tanpa memerlukan migrasi database.
 */
class SeoController extends Controller
{
    public function sitemap(): ResponseInterface
    {
        $cacheVer = '1';
        try {
            $cacheVer = (string) (cache('reg_pub_cache_ver') ?: '1');
        } catch (\Throwable) {
        }

        $cacheKey = 'seo_sitemap_xml_v_' . $cacheVer . '_' . md5((string) base_url());
        $xml      = null;

        try {
            $xml = cache($cacheKey);
        } catch (\Throwable) {
            $xml = null;
        }

        if (! is_string($xml) || $xml === '') {
            $xml = $this->buildSitemapXml();
            try {
                cache()->save($cacheKey, $xml, 3600);
            } catch (\Throwable) {
            }
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=1800')
            ->setBody($xml);
    }

    private function buildSitemapXml(): string
    {
        $db   = db_connect();
        $urls = [];

        $addUrl = static function (string $loc, ?string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.7') use (&$urls): void {
            $urls[$loc] = [
                'loc'        => $loc,
                'lastmod'    => $lastmod ? date('Y-m-d', strtotime($lastmod) ?: time()) : date('Y-m-d'),
                'changefreq' => $changefreq,
                'priority'   => $priority,
            ];
        };

        // 1. Halaman Publik Utama
        $addUrl(site_url('/'), null, 'daily', '1.0');
        $addUrl(site_url('regulasi'), null, 'daily', '0.95');
        $addUrl(site_url('arena-belajar'), null, 'weekly', '0.85');
        $addUrl(site_url('bunga-rampai'), null, 'weekly', '0.85');
        $addUrl(site_url('berita'), null, 'daily', '0.85');
        $addUrl(site_url('event'), null, 'daily', '0.85');
        $addUrl(site_url('statistik'), null, 'weekly', '0.70');
        $addUrl(site_url('verifikasi-sertifikat'), null, 'monthly', '0.65');
        $addUrl(site_url('tentang'), null, 'monthly', '0.60');
        $addUrl(site_url('kontak'), null, 'monthly', '0.60');

        // 2. Kategori Regulasi Kanonis DIREL PBJ (01-09 + kategori aktif)
        try {
            $cats = $db->table('regulation_categories')
                ->select('slug, updated_at')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
            foreach ($cats as $c) {
                $slug = trim((string) ($c['slug'] ?? ''));
                if ($slug === '' || in_array($slug, ['surat-edaran', 'keputusan-gubernur-lkpp'], true)) {
                    continue;
                }
                $canonicalSlug = RegulationService::LEGACY_CATEGORY_SLUG_MAP[$slug] ?? $slug;
                $addUrl(
                    site_url('regulasi/kategori/' . $canonicalSlug),
                    $c['updated_at'] ?? null,
                    'weekly',
                    '0.85'
                );
            }
        } catch (\Throwable) {
        }

        // 3. Seluruh Regulasi PBJ Terbit & Publik (termasuk arsip historis agar tetap terindeks)
        try {
            $regs = $db->table('regulations')
                ->select('slug, updated_at, published_at, legal_status')
                ->where('deleted_at', null)
                ->where('workflow_status', 'published')
                ->where('visibility', 'public')
                ->orderBy('COALESCE(updated_at, published_at, created_at)', 'DESC', false)
                ->limit(2500)
                ->get()->getResultArray();
            foreach ($regs as $r) {
                $slug = trim((string) ($r['slug'] ?? ''));
                if ($slug === '') {
                    continue;
                }
                $isHistoric = in_array(strtolower((string) ($r['legal_status'] ?? 'active')), RegulationService::ARCHIVE_LEGAL_STATUSES, true);
                $addUrl(
                    site_url('regulasi/' . $slug),
                    $r['updated_at'] ?: ($r['published_at'] ?? null),
                    $isHistoric ? 'yearly' : 'monthly',
                    $isHistoric ? '0.65' : '0.90'
                );
            }
        } catch (\Throwable) {
        }

        // 4. Berita, Event, & Bunga Rampai Publik (pelengkap sitemap utama)
        try {
            if ($db->tableExists('news')) {
                $newsRows = $db->table('news')
                    ->select('slug, updated_at, published_at')
                    ->where('deleted_at', null)
                    ->where('status', 'published')
                    ->orderBy('published_at', 'DESC')
                    ->limit(500)
                    ->get()->getResultArray();
                foreach ($newsRows as $n) {
                    if (! empty($n['slug'])) {
                        $addUrl(site_url('berita/' . $n['slug']), $n['updated_at'] ?: ($n['published_at'] ?? null), 'monthly', '0.75');
                    }
                }
            }
        } catch (\Throwable) {
        }

        try {
            if ($db->tableExists('events')) {
                $evRows = $db->table('events')
                    ->select('slug, updated_at')
                    ->where('deleted_at', null)
                    ->where('visibility', 'public')
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->orderBy('start_at', 'DESC')
                    ->limit(500)
                    ->get()->getResultArray();
                foreach ($evRows as $ev) {
                    if (! empty($ev['slug'])) {
                        $addUrl(site_url('event/' . $ev['slug']), $ev['updated_at'] ?? null, 'weekly', '0.75');
                    }
                }
            }
        } catch (\Throwable) {
        }

        $out = ["<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"];
        $out[] = "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $out[] = "  <url>\n";
            $out[] = '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</loc>\n";
            $out[] = '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</lastmod>\n";
            $out[] = '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $out[] = '    <priority>' . $u['priority'] . "</priority>\n";
            $out[] = "  </url>\n";
        }
        $out[] = "</urlset>\n";

        return implode('', $out);
    }
}
