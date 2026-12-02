<?php

namespace App\Models;

use CodeIgniter\Model;

class SatisfactionSurveyModel extends Model
{
    protected $table            = 'satisfaction_surveys';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_number',
        'rating_overall',
        'service_access_rating',
        'service_regulation_rating',
        'service_learning_rating',
        'service_helpdesk_rating',
        'respondent_role',
        'is_anonymous',
        'respondent_name',
        'respondent_institution',
        'respondent_contact',
        'feedback',
        'recommendation',
        'ip_address',
        'user_agent',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const ROLE_OPTIONS = [
        'Pejabat Pembuat Komitmen (PPK) / Pejabat Pengadaan',
        'Pokja Pemilihan / Biro Pengadaan UKPBJ',
        'Penyedia Barang / Jasa (Vendor / Rekanan / UMKM)',
        'Pengawas / APIP / Inspektorat / Auditor',
        'ASN OPD Perangkat Daerah Pemprov Lampung',
        'Akademisi / Mahasiswa / Peneliti',
        'Masyarakat Umum / Pengguna Lainnya',
    ];

    public const RECOMMENDATION_OPTIONS = [
        'Pasti Merekomendasikan',
        'Mungkin',
        'Belum Tentu',
    ];

    public const POSITIVE_RECOMMENDATIONS = [
        'Pasti Merekomendasikan',
        'Sangat Merekomendasikan',
        'Merekomendasikan',
    ];

    /**
     * Pemetaan kanonikal antara aspect_key pada tabel survey_aspects
     * dengan kolom nilai pada tabel satisfaction_surveys dan kode unsur PermenPAN-RB.
     */
    private const ASPECT_METADATA = [
        'kesesuaian_persyaratan' => [
            'panrb_code'     => 'U1',
            'rating_column'  => 'service_regulation_rating',
            'default_title'  => 'Kesesuaian Persyaratan & Regulasi PBJ',
            'default_desc'   => 'Kepatuhan tata laksana pemilihan terhadap Perpres, Standar Dokumen Pemilihan (SDP), dan regulasi LKPP/Pergub.',
            'fa_icon'        => 'fas fa-gavel',
            'iconify_icon'   => 'solar:document-text-bold',
            'color'          => '#d97706',
            'short_label'    => 'Regulasi & Ketentuan',
        ],
        'kemudahan_sistem' => [
            'panrb_code'     => 'U2',
            'rating_column'  => 'service_access_rating',
            'default_title'  => 'Kemudahan Akses & Keandalan Sistem Portal',
            'default_desc'   => 'Kecepatan respon situs web, kemudahan navigasi, keandalan server, dan aksesibilitas lintas perangkat.',
            'fa_icon'        => 'fas fa-desktop',
            'iconify_icon'   => 'solar:server-square-bold',
            'color'          => '#0b57d0',
            'short_label'    => 'Akses & Navigasi Portal',
        ],
        'kecepatan_layanan' => [
            'panrb_code'     => 'U3',
            'rating_column'  => 'service_helpdesk_rating',
            'default_title'  => 'Kecepatan Respon Helpdesk & Konsultasi',
            'default_desc'   => 'Kecepatan penanganan tiket bantuan, keramahan petugas helpdesk LPSE, dan keakuratan solusi teknis SPSE.',
            'fa_icon'        => 'fas fa-headset',
            'iconify_icon'   => 'solar:chat-round-dots-bold',
            'color'          => '#0284c7',
            'short_label'    => 'Helpdesk & Konsultasi',
        ],
        'kualitas_materi' => [
            'panrb_code'     => 'U4',
            'rating_column'  => 'service_learning_rating',
            'default_title'  => 'Kualitas Materi, Pembelajaran & Transparansi',
            'default_desc'   => 'Kualitas modul kurikulum arena belajar, kompetensi sertifikasi pengadaan, dan transparansi informasi publik.',
            'fa_icon'        => 'fas fa-graduation-cap',
            'iconify_icon'   => 'solar:folder-with-files-bold',
            'color'          => '#059669',
            'short_label'    => 'Pembelajaran & Materi',
        ],
    ];

    /**
     * Generate unique survey receipt ticket
     */
    public function generateTicketNumber(): string
    {
        $prefix = 'IKM-' . date('Ymd');
        $random = strtoupper(bin2hex(random_bytes(3))); // 6 hex chars
        return $prefix . '-' . $random;
    }

    /**
     * Ambil seluruh dimensi aspek dari tabel survey_aspects dengan metadata kanonikalnya.
     * Jika $onlyActive = true, hanya mengembalikan aspek dengan is_active = 1.
     */
    public function getSurveyAspects(bool $onlyActive = false): array
    {
        $rows = [];
        try {
            $builder = $this->db->table('survey_aspects')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC');
            if ($onlyActive) {
                $builder->where('is_active', 1);
            }
            $rows = $builder->get()->getResultArray();
        } catch (\Throwable) {
            $rows = [];
        }

        $byKey = [];
        foreach ($rows as $row) {
            $key = (string) ($row['aspect_key'] ?? '');
            if ($key !== '') {
                $byKey[$key] = $row;
            }
        }

        // Jika tabel kosong (mis. belum di-seed), kembalikan default kanonikal agar form tetap berfungsi
        if (empty($rows) && ! $onlyActive) {
            $sort = 1;
            foreach (self::ASPECT_METADATA as $key => $meta) {
                $byKey[$key] = [
                    'id'          => $sort,
                    'aspect_key'  => $key,
                    'title'       => $meta['default_title'],
                    'description' => $meta['default_desc'],
                    'icon_class'  => $meta['iconify_icon'],
                    'weight'      => 25.00,
                    'sort_order'  => $sort,
                    'is_active'   => 1,
                ];
                $sort++;
            }
            $rows = array_values($byKey);
        }

        $result = [];
        foreach ($rows as $row) {
            $key  = (string) ($row['aspect_key'] ?? '');
            $meta = self::ASPECT_METADATA[$key] ?? null;
            if ($meta === null) {
                continue;
            }

            $result[] = [
                'id'            => (int) ($row['id'] ?? 0),
                'aspect_key'    => $key,
                'panrb_code'    => $meta['panrb_code'],
                'input_name'    => $meta['rating_column'],
                'title'         => trim((string) ($row['title'] ?? '')) ?: $meta['default_title'],
                'description'   => trim((string) ($row['description'] ?? '')) ?: $meta['default_desc'],
                'icon_class'    => trim((string) ($row['icon_class'] ?? '')) ?: $meta['iconify_icon'],
                'fa_icon'       => $meta['fa_icon'],
                'color'         => $meta['color'],
                'short_label'   => $meta['short_label'],
                'weight'        => max(0.0, (float) ($row['weight'] ?? 25.0)),
                'sort_order'    => (int) ($row['sort_order'] ?? 0),
                'is_active'     => (int) ($row['is_active'] ?? 1) === 1,
            ];
        }

        return $result;
    }

    /**
     * Get aggregate statistics for public summary display (/survei-kepuasan).
     * Diselaraskan agar konsisten dengan rumus IKM PermenPAN-RB dan selalu mengembalikan key lengkap.
     */
    public function getAggregateStats(): array
    {
        $analytics = $this->getPublicSurveyResults();
        $dbCount   = (int) ($analytics['total_responses'] ?? 0);

        $ratingCounts = [];
        foreach (($analytics['stars'] ?? []) as $star => $info) {
            $ratingCounts[(int) $star] = (int) ($info['count'] ?? 0);
        }
        for ($s = 5; $s >= 1; $s--) {
            $ratingCounts[$s] = $ratingCounts[$s] ?? 0;
        }

        return [
            'total_responses'  => $dbCount,
            'avg_rating'       => (float) ($analytics['avg_overall'] ?? 0.0),
            'ikm_konversi'     => (float) ($analytics['ikm_konversi'] ?? 0.0),
            'predicate'        => $analytics['predicate'] ?? ['grade' => '-', 'label' => 'Belum Ada Penilaian', 'class' => 'secondary'],
            'satisfaction_pct' => (float) ($analytics['recommendation_pct'] ?? 0.0),
            'rating_counts'    => $ratingCounts,
        ];
    }

    /**
     * Single Source of Truth untuk perhitungan Indeks Kepuasan Masyarakat (IKM)
     * sesuai PermenPAN-RB No. 14 Tahun 2017.
     * Digunakan bersama oleh Portal Publik (/statistik/survei-kepuasan) dan Admin Dashboard.
     */
    public function getPublicSurveyResults(?int $year = null, ?int $quarter = null, int $feedbackLimit = 6): array
    {
        $applyPeriodFilter = static function ($builder) use ($year, $quarter): void {
            if ($year !== null && $year > 0) {
                $builder->where('YEAR(created_at)', $year);
            }
            if ($quarter !== null && $quarter >= 1 && $quarter <= 4) {
                $builder->where('QUARTER(created_at)', $quarter);
            }
        };

        $countBuilder = $this->db->table($this->table);
        $applyPeriodFilter($countBuilder);
        $dbTotal = (int) $countBuilder->countAllResults();

        $benchmarks = [
            ['range_interval' => '88,31 - 100,00', 'scale_4' => '3,53 - 4,00', 'grade' => 'A', 'label' => 'Sangat Baik', 'class' => 'success'],
            ['range_interval' => '76,61 - 88,30',  'scale_4' => '3,06 - 3,53', 'grade' => 'B', 'label' => 'Baik',        'class' => 'primary'],
            ['range_interval' => '65,00 - 76,60',  'scale_4' => '2,60 - 3,06', 'grade' => 'C', 'label' => 'Kurang Baik', 'class' => 'warning'],
            ['range_interval' => '25,00 - 64,99',  'scale_4' => '1,00 - 2,59', 'grade' => 'D', 'label' => 'Tidak Baik',  'class' => 'danger'],
        ];

        $allAspects = $this->getSurveyAspects(false);

        // Hitung total bobot HANYA dari aspek yang berstatus aktif (is_active = true)
        $activeWeightSum = 0.0;
        foreach ($allAspects as $asp) {
            if ($asp['is_active']) {
                $activeWeightSum += (float) $asp['weight'];
            }
        }

        $calcGrade = static function (float $score4): string {
            return match (true) {
                $score4 >= 3.53 => 'A',
                $score4 >= 3.06 => 'B',
                $score4 >= 2.60 => 'C',
                default         => 'D',
            };
        };

        // Ambil agregasi SQL rata-rata per kolom rating
        $aggRow = [];
        if ($dbTotal > 0) {
            $aggBuilder = $this->db->table($this->table)
                ->select(
                    'AVG(rating_overall) AS avg_overall, '
                    . 'AVG(COALESCE(service_access_rating, rating_overall)) AS avg_access, '
                    . 'AVG(COALESCE(service_regulation_rating, rating_overall)) AS avg_reg, '
                    . 'AVG(COALESCE(service_learning_rating, rating_overall)) AS avg_learn, '
                    . 'AVG(COALESCE(service_helpdesk_rating, rating_overall)) AS avg_help'
                );
            $applyPeriodFilter($aggBuilder);
            $aggRow = $aggBuilder->get()->getRowArray() ?? [];
        }

        $avgOverall    = $dbTotal > 0 ? round((float) ($aggRow['avg_overall'] ?? 0), 2) : 0.0;
        $colAverages   = [
            'service_regulation_rating' => $dbTotal > 0 ? round((float) ($aggRow['avg_reg'] ?? $avgOverall), 2) : 0.0,
            'service_access_rating'     => $dbTotal > 0 ? round((float) ($aggRow['avg_access'] ?? $avgOverall), 2) : 0.0,
            'service_helpdesk_rating'   => $dbTotal > 0 ? round((float) ($aggRow['avg_help'] ?? $avgOverall), 2) : 0.0,
            'service_learning_rating'   => $dbTotal > 0 ? round((float) ($aggRow['avg_learn'] ?? $avgOverall), 2) : 0.0,
        ];

        $panrbElements      = [];
        $aspectsSummary     = [];
        $totalNrrTertimbang = 0.0;
        $weightedSum5       = 0.0;

        foreach ($allAspects as $asp) {
            $uKey      = strtolower($asp['panrb_code']); // u1, u2, u3, u4
            $colName   = $asp['input_name'];
            $nrr5      = $colAverages[$colName] ?? 0.0;
            $isActive  = (bool) $asp['is_active'];
            $rawWeight = $isActive ? (float) $asp['weight'] : 0.0;
            $wf        = ($isActive && $activeWeightSum > 0) ? ($rawWeight / $activeWeightSum) : 0.0;

            $nrr4          = ($dbTotal > 0 && $isActive) ? round(1 + (($nrr5 - 1) / 4) * 3, 2) : 0.0;
            $nrrTertimbang = ($dbTotal > 0 && $isActive) ? round($nrr4 * $wf, 3) : 0.0;

            if ($isActive) {
                $totalNrrTertimbang += $nrrTertimbang;
                $weightedSum5       += ($nrr5 * $wf);
            }

            $panrbElements[$uKey] = [
                'id'              => $asp['id'],
                'aspect_key'      => $asp['aspect_key'],
                'code'            => $asp['panrb_code'],
                'name'            => $asp['title'],
                'description'     => $asp['description'],
                'short_label'     => $asp['short_label'],
                'is_active'       => $isActive,
                'weight_pct'      => $rawWeight,
                'weight_fraction' => round($wf, 4),
                'nrr'             => $isActive ? $nrr5 : 0.0,
                'nrr_4'           => $nrr4,
                'nrr_tertimbang'  => $nrrTertimbang,
                'performance'     => ($dbTotal > 0 && $isActive) ? $calcGrade($nrr4) : '-',
                'icon'            => $asp['fa_icon'],
                'iconify_icon'    => $asp['icon_class'],
                'color'           => $asp['color'],
            ];

            if ($isActive) {
                $aspectsSummary[] = [
                    'code'        => $asp['panrb_code'],
                    'title'       => $asp['title'],
                    'description' => $asp['description'],
                    'score'       => $nrr5,
                    'pct'         => $dbTotal > 0 ? round(($nrr5 / 5) * 100, 1) : 0.0,
                    'icon'        => $asp['fa_icon'],
                    'color'       => $asp['color'],
                ];
            }
        }

        // Pastikan urutan kunci panrb_elements u1, u2, u3, u4 konsisten
        ksort($panrbElements);

        $totalNrrTertimbang = round($totalNrrTertimbang, 3);
        $avgWeighted5       = $dbTotal > 0 ? round($weightedSum5, 2) : 0.0;
        $ikmKonversi        = ($dbTotal > 0 && $activeWeightSum > 0) ? round($totalNrrTertimbang * 25, 2) : 0.0;
        $scorePct           = $ikmKonversi;

        if ($dbTotal === 0 || $activeWeightSum <= 0) {
            $predicate = ['grade' => '-', 'label' => 'Belum Ada Penilaian', 'class' => 'secondary'];
        } else {
            $predicate = match (true) {
                $scorePct >= 88.31 => ['grade' => 'A', 'label' => 'Sangat Baik', 'class' => 'success'],
                $scorePct >= 76.61 => ['grade' => 'B', 'label' => 'Baik',        'class' => 'primary'],
                $scorePct >= 65.00 => ['grade' => 'C', 'label' => 'Kurang Baik', 'class' => 'warning'],
                default            => ['grade' => 'D', 'label' => 'Tidak Baik',  'class' => 'danger'],
            };
        }

        $starLabels = [
            5 => 'Sangat Puas',
            4 => 'Baik / Puas',
            3 => 'Cukup Baik',
            2 => 'Kurang Baik',
            1 => 'Sangat Buruk',
        ];
        $starsCountMap = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        if ($dbTotal > 0) {
            $starBuilder = $this->db->table($this->table)
                ->select('rating_overall, COUNT(*) AS cnt')
                ->groupBy('rating_overall');
            $applyPeriodFilter($starBuilder);
            foreach ($starBuilder->get()->getResultArray() as $sr) {
                $rKey = (int) ($sr['rating_overall'] ?? 0);
                if (isset($starsCountMap[$rKey])) {
                    $starsCountMap[$rKey] = (int) $sr['cnt'];
                }
            }
        }
        $stars = [];
        for ($s = 5; $s >= 1; $s--) {
            $cnt = $starsCountMap[$s];
            $stars[$s] = [
                'stars' => $s,
                'label' => $starLabels[$s],
                'pct'   => $dbTotal > 0 ? round(($cnt / $dbTotal) * 100, 1) : 0.0,
                'count' => $cnt,
            ];
        }

        $roles = [];
        if ($dbTotal > 0) {
            $roleBuilder = $this->db->table($this->table)
                ->select('respondent_role, COUNT(*) AS count')
                ->groupBy('respondent_role')
                ->orderBy('count', 'DESC');
            $applyPeriodFilter($roleBuilder);
            $rolesData = $roleBuilder->get()->getResultArray();

            $roleColors = ['#0c5aa6', '#f3a20b', '#10b981', '#6366f1', '#ec4899', '#06b6d4', '#8b5cf6'];
            foreach ($rolesData as $idx => $rd) {
                $rName = $rd['respondent_role'] ?: 'Masyarakat Umum / Pengguna Lainnya';
                $rCnt  = (int) $rd['count'];
                $roles[] = [
                    'name'  => $rName,
                    'pct'   => round(($rCnt / $dbTotal) * 100, 1),
                    'color' => $roleColors[$idx % count($roleColors)],
                    'count' => $rCnt,
                ];
            }
        }

        // Recommendation rate — perbaikan operator precedence SQL & kompatibilitas label seeder
        $recommendationPct = 0.0;
        if ($dbTotal > 0) {
            $recBuilder = $this->db->table($this->table)
                ->whereIn('recommendation', self::POSITIVE_RECOMMENDATIONS);
            $applyPeriodFilter($recBuilder);
            $recCount = (int) $recBuilder->countAllResults();
            $recommendationPct = round(($recCount / $dbTotal) * 100, 1);
        }

        // Tren triwulan dari data aktual (berbobot jika memungkinkan, atau konversi konsisten)
        $quarterlyTrends = [];
        if ($dbTotal > 0) {
            $trendBuilder = $this->db->table($this->table)
                ->select('YEAR(created_at) AS yr, QUARTER(created_at) AS qtr, AVG(rating_overall) AS avg_score, COUNT(*) AS responses')
                ->where('created_at IS NOT NULL', null, false);
            if ($year !== null && $year > 0) {
                $trendBuilder->where('YEAR(created_at)', $year);
            }
            $trendRows = $trendBuilder
                ->groupBy('YEAR(created_at), QUARTER(created_at)')
                ->orderBy('yr', 'ASC')
                ->orderBy('qtr', 'ASC')
                ->get()->getResultArray();

            foreach ($trendRows as $tr) {
                $trAvg    = round((float) $tr['avg_score'], 2);
                $trScale4 = 1 + (($trAvg - 1) / 4) * 3;
                $trPct    = round($trScale4 * 25, 2);
                $trStatus = match (true) {
                    $trPct >= 88.31 => 'A (Sangat Baik)',
                    $trPct >= 76.61 => 'B (Baik)',
                    $trPct >= 65.00 => 'C (Kurang Baik)',
                    default         => 'D (Tidak Baik)',
                };
                $quarterlyTrends[] = [
                    'period'    => 'Triwulan ' . ($tr['qtr'] ?? '1') . ' ' . ($tr['yr'] ?? date('Y')),
                    'score'     => $trAvg,
                    'pct'       => $trPct,
                    'responses' => (int) $tr['responses'],
                    'status'    => $trStatus,
                ];
            }
        }

        // Feedbacks mentah (tanpa pre-escaping agar tidak double-escape di view!)
        $publicFeedbacks = [];
        if ($dbTotal > 0) {
            $fbBuilder = $this->db->table($this->table)
                ->where('feedback IS NOT NULL', null, false)
                ->where('feedback !=', '')
                ->orderBy('id', 'DESC')
                ->limit($feedbackLimit);
            $applyPeriodFilter($fbBuilder);
            $recentDb = $fbBuilder->get()->getResultArray();

            foreach ($recentDb as $f) {
                $isAnon = (int) ($f['is_anonymous'] ?? 1) === 1;
                $publicFeedbacks[] = [
                    'name'        => $isAnon ? 'Responden Terverifikasi' : (trim((string) ($f['respondent_name'] ?? '')) ?: 'Pengguna Layanan'),
                    'institution' => $isAnon ? 'Mitra Ekosistem PBJ' : (trim((string) ($f['respondent_institution'] ?? '')) ?: 'Pemprov Lampung'),
                    'role'        => trim((string) ($f['respondent_role'] ?? '')) ?: 'Penyedia Barang / Jasa',
                    'rating'      => (int) ($f['rating_overall'] ?: 5),
                    'feedback'    => (string) ($f['feedback'] ?? ''),
                    'date'        => date('d M Y', strtotime($f['created_at'] ?? 'now')),
                    'ticket'      => (string) ($f['ticket_number'] ?: 'IKM-' . ($f['id'] ?? date('Y'))),
                ];
            }
        }

        return [
            'total_responses'      => $dbTotal,
            'avg_overall'          => $avgOverall,
            'avg_weighted_5'       => $avgWeighted5,
            'score_pct'            => $scorePct,
            'total_nrr_tertimbang' => $totalNrrTertimbang,
            'ikm_konversi'         => $ikmKonversi,
            'active_weight_total'  => round($activeWeightSum, 2),
            'predicate'            => $predicate,
            'mutu_kategori'        => $predicate['grade'],
            'kinerja_pelayanan'    => $predicate['label'],
            'recommendation_pct'   => $recommendationPct,
            'aspects'              => $aspectsSummary,
            'all_aspects'          => $allAspects,
            'panrb_elements'       => $panrbElements,
            'benchmarks'           => $benchmarks,
            'stars'                => $stars,
            'roles'                => $roles,
            'quarterly_trends'     => $quarterlyTrends,
            'feedbacks'            => $publicFeedbacks,
            'evaluated_at'         => $year ? ($quarter ? "Triwulan {$quarter} {$year}" : "Tahun {$year}") : date('F Y'),
            'legal_basis'          => 'PermenPAN-RB No. 14 Tahun 2017 tentang Pedoman Penyusunan Survei Kepuasan Masyarakat Unit Penyelenggara Pelayanan Publik',
        ];
    }
}
