<?php
namespace App\Models;

use Core\Database;
use PDO;

class MediaUpload
{
    private PDO $db;
    private static bool $schemaChecked = false;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->ensureSchema();
    }

    /**
     * Ensure media_uploads has archived_at and source_folder columns.
     */
    public function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $cols = $this->db->query("SHOW COLUMNS FROM media_uploads")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('archived_at', $cols, true)) {
                $this->db->exec("ALTER TABLE media_uploads ADD COLUMN archived_at DATETIME NULL DEFAULT NULL");
            }
            if (!in_array('source_folder', $cols, true)) {
                $this->db->exec("ALTER TABLE media_uploads ADD COLUMN source_folder VARCHAR(255) NULL DEFAULT NULL");
            }
        } catch (\Throwable $e) {
            error_log('[MediaUpload::ensureSchema] ' . $e->getMessage());
        }
    }

    public function findByHash(string $hash)
    {
        $stmt = $this->db->prepare("SELECT * FROM media_uploads WHERE file_hash = :hash LIMIT 1");
        $stmt->execute(['hash' => $hash]);
        return $stmt->fetch();
    }
    
    public function findById(int $id)
    {
        if ($id >= 1000000) {
            $realId = $id - 1000000;
            $stmt = $this->db->prepare("SELECT (1000000 + id) as id, SUBSTRING_INDEX(file_path, '/', -1) as original_filename, MD5(file_path) as file_hash, file_path as cloudinary_url, '' as public_id, 0 as file_size, user_id as uploaded_by, created_at, 'image' as file_type FROM media WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $realId]);
            return $stmt->fetch();
        }
        $stmt = $this->db->prepare("SELECT * FROM media_uploads WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $sql = "INSERT INTO media_uploads (original_filename, file_hash, cloudinary_url, public_id, file_size, uploaded_by)
                VALUES (:original_filename, :file_hash, :cloudinary_url, :public_id, :file_size, :uploaded_by)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'original_filename' => $data['original_filename'],
            'file_hash' => $data['file_hash'],
            'cloudinary_url' => $data['cloudinary_url'],
            'public_id' => $data['public_id'],
            'file_size' => $data['file_size'] ?? 0,
            'uploaded_by' => $data['uploaded_by'] ?? null
        ]);
        
        return $this->db->lastInsertId();
    }
    
    public function getAll(?int $vendorId = null, ?string $scope = null)
    {
        if ($vendorId !== null) {
            $sql = "
                SELECT 
                    m.id,
                    m.original_filename,
                    m.file_hash,
                    m.cloudinary_url,
                    m.public_id,
                    m.file_size,
                    m.uploaded_by,
                    m.created_at,
                    u.name as uploader_name,
                    u.role as uploader_role,
                    vp.store_name
                FROM media_uploads m
                LEFT JOIN users u ON m.uploaded_by = u.id
                LEFT JOIN vendor_profiles vp ON u.id = vp.user_id
                WHERE m.uploaded_by = :vendor_id_1
                  AND m.public_id NOT LIKE 'shop_img_%'
                  AND m.original_filename NOT LIKE 'vendor_doc_%'
                  AND m.cloudinary_url NOT LIKE 'uploads/vendors/%'

                UNION ALL

                SELECT 
                    (1000000 + med.id) as id,
                    SUBSTRING_INDEX(med.file_path, '/', -1) as original_filename,
                    MD5(med.file_path) as file_hash,
                    med.file_path as cloudinary_url,
                    '' as public_id,
                    0 as file_size,
                    med.user_id as uploaded_by,
                    med.created_at,
                    u.name as uploader_name,
                    u.role as uploader_role,
                    vp.store_name
                FROM media med
                LEFT JOIN users u ON med.user_id = u.id
                LEFT JOIN vendor_profiles vp ON u.id = vp.user_id
                WHERE med.user_id = :vendor_id_2
                  AND (med.purpose IS NULL OR med.purpose NOT IN ('shop_image', 'vendor_verification', 'shop_verification', 'business_verification'))
                  AND med.file_path NOT LIKE 'uploads/vendors/%'
                  AND NOT EXISTS (
                      SELECT 1 FROM media_uploads mu 
                      WHERE mu.uploaded_by = med.user_id 
                        AND (mu.cloudinary_url = med.file_path OR mu.original_filename = SUBSTRING_INDEX(med.file_path, '/', -1))
                  )

                ORDER BY created_at DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['vendor_id_1' => $vendorId, 'vendor_id_2' => $vendorId]);
            return $stmt->fetchAll();
        }

        if ($scope === 'admin') {
            $sql = "
                SELECT m.*, u.name as uploader_name, u.role as uploader_role, vp.store_name
                FROM media_uploads m
                LEFT JOIN users u ON m.uploaded_by = u.id
                LEFT JOIN vendor_profiles vp ON u.id = vp.user_id
                WHERE (m.uploaded_by IS NULL OR u.role IN ('super_admin', 'admin', 'staff'))
                  AND (u.role != 'vendor' OR u.role IS NULL)
                  AND (m.uploaded_by NOT IN (SELECT id FROM users WHERE role = 'vendor') OR m.uploaded_by IS NULL)
                  AND m.public_id NOT LIKE 'shop_img_%'
                  AND m.original_filename NOT LIKE 'vendor_doc_%'
                  AND m.cloudinary_url NOT LIKE 'uploads/vendors/%'
                ORDER BY m.created_at DESC
            ";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll();
        }

        if ($scope === 'vendors') {
            $sql = "
                SELECT 
                    m.id,
                    m.original_filename,
                    m.file_hash,
                    m.cloudinary_url,
                    m.public_id,
                    m.file_size,
                    m.uploaded_by,
                    m.created_at,
                    u.name as uploader_name,
                    u.role as uploader_role,
                    vp.store_name
                FROM media_uploads m
                LEFT JOIN users u ON m.uploaded_by = u.id
                LEFT JOIN vendor_profiles vp ON u.id = vp.user_id
                WHERE (u.role = 'vendor' OR m.uploaded_by IN (SELECT id FROM users WHERE role = 'vendor'))
                  AND m.public_id NOT LIKE 'shop_img_%'
                  AND m.original_filename NOT LIKE 'vendor_doc_%'
                  AND m.cloudinary_url NOT LIKE 'uploads/vendors/%'

                UNION ALL

                SELECT 
                    (1000000 + med.id) as id,
                    SUBSTRING_INDEX(med.file_path, '/', -1) as original_filename,
                    MD5(med.file_path) as file_hash,
                    med.file_path as cloudinary_url,
                    '' as public_id,
                    0 as file_size,
                    med.user_id as uploaded_by,
                    med.created_at,
                    u.name as uploader_name,
                    u.role as uploader_role,
                    vp.store_name
                FROM media med
                JOIN users u ON med.user_id = u.id AND u.role = 'vendor'
                LEFT JOIN vendor_profiles vp ON u.id = vp.user_id
                WHERE (med.purpose IS NULL OR med.purpose NOT IN ('shop_image', 'vendor_verification', 'shop_verification', 'business_verification'))
                  AND med.file_path NOT LIKE 'uploads/vendors/%'
                  AND NOT EXISTS (
                    SELECT 1 FROM media_uploads mu 
                    WHERE mu.uploaded_by = med.user_id 
                      AND (mu.cloudinary_url = med.file_path OR mu.original_filename = SUBSTRING_INDEX(med.file_path, '/', -1))
                )

                ORDER BY created_at DESC
            ";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll();
        }

        // All platform media (when explicitly requested)
        $sql = "
            SELECT m.*, u.name as uploader_name, u.role as uploader_role, vp.store_name
            FROM media_uploads m
            LEFT JOIN users u ON m.uploaded_by = u.id
            LEFT JOIN vendor_profiles vp ON u.id = vp.user_id
            WHERE (m.uploaded_by IS NOT NULL OR u.role IS NULL OR u.role != 'buyer')
              AND m.public_id NOT LIKE 'shop_img_%'
              AND m.original_filename NOT LIKE 'vendor_doc_%'
              AND m.cloudinary_url NOT LIKE 'uploads/vendors/%'
              AND NOT EXISTS (SELECT 1 FROM media bm WHERE bm.file_path = m.cloudinary_url)
              AND NOT EXISTS (SELECT 1 FROM users bu WHERE bu.profile_picture = m.cloudinary_url)
            ORDER BY m.created_at DESC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Retrieve all active media references across the entire database in a single fast query.
     */
    public function getAllDatabaseMediaReferences(): array
    {
        try {
            $sql = "
                SELECT 'product' as source, pi.image_path as ref, CONCAT('Product: ', IFNULL(p.name, 'Unknown'), IF(pi.variant_id IS NOT NULL, CONCAT(' (Variant #', pi.variant_id, ')'), '')) as detail
                FROM product_images pi
                LEFT JOIN products p ON pi.product_id = p.id
                WHERE pi.image_path IS NOT NULL AND pi.image_path != ''

                UNION ALL

                SELECT 'product_variant' as source, pvi.image_path as ref, CONCAT('Product Variant #', pvi.variant_id, IFNULL(CONCAT(' (', pv.name, ')'), '')) as detail
                FROM product_variant_images pvi
                LEFT JOIN product_variants pv ON pvi.variant_id = pv.id
                WHERE pvi.image_path IS NOT NULL AND pvi.image_path != ''

                UNION ALL

                SELECT 'category' as source, c.image_path as ref, CONCAT('Category: ', c.name) as detail
                FROM categories c
                WHERE c.image_path IS NOT NULL AND c.image_path != ''

                UNION ALL

                SELECT 'size_chart' as source, sc.image_url as ref, CONCAT('Size Chart: ', sc.title) as detail
                FROM size_charts sc
                WHERE sc.image_url IS NOT NULL AND sc.image_url != ''

                UNION ALL

                SELECT 'setting' as source, s.setting_value as ref, CONCAT('Setting: ', s.setting_key) as detail
                FROM settings s
                WHERE s.setting_value LIKE '%/%'

                UNION ALL

                SELECT 'system_setting' as source, ss.key_value as ref, CONCAT('System Setting: ', ss.key_name) as detail
                FROM system_settings ss
                WHERE ss.key_value LIKE '%/%'

                UNION ALL

                SELECT 'cms_component' as source, c.content_data as ref, CONCAT('CMS Component: ', c.section_type) as detail
                FROM cms_components c
                WHERE c.content_data IS NOT NULL

                UNION ALL

                SELECT 'cms_project' as source, CONCAT_WS(' ', cp.images, cp.videos) as ref, CONCAT('CMS Project: ', cp.title) as detail
                FROM cms_projects cp

                UNION ALL

                SELECT 'vendor_profile' as source, CONCAT_WS(' ', vp.shop_images, vp.gst_document) as ref, CONCAT('Vendor Store: ', vp.store_name) as detail
                FROM vendor_profiles vp
                WHERE (vp.shop_images IS NOT NULL AND vp.shop_images != '') OR (vp.gst_document IS NOT NULL AND vp.gst_document != '')

                UNION ALL

                SELECT 'review' as source, r.photos as ref, CONCAT('Review on Product #', r.product_id) as detail
                FROM reviews r
                WHERE r.photos IS NOT NULL AND r.photos != ''

                UNION ALL

                SELECT 'order' as source, CONCAT_WS(' ', o.packing_video_1, o.packing_video_2) as ref, CONCAT('Order Packing Video: #', o.order_number) as detail
                FROM orders o
                WHERE o.packing_video_1 IS NOT NULL OR o.packing_video_2 IS NOT NULL

                UNION ALL

                SELECT 'order_modification' as source, om.payment_screenshot as ref, CONCAT('Order Mod Proof: Order #', om.order_id) as detail
                FROM order_modifications om
                WHERE om.payment_screenshot IS NOT NULL AND om.payment_screenshot != ''

                UNION ALL

                SELECT 'support_ticket' as source, st.attachment as ref, CONCAT('Support Ticket: ', st.ticket_number) as detail
                FROM support_tickets st
                WHERE st.attachment IS NOT NULL AND st.attachment != ''

                UNION ALL

                SELECT 'support_message' as source, stm.attachment as ref, CONCAT('Support Message: Ticket #', stm.ticket_id) as detail
                FROM support_ticket_messages stm
                WHERE stm.attachment IS NOT NULL AND stm.attachment != ''

                UNION ALL

                SELECT 'user' as source, u.profile_picture as ref, CONCAT('User Profile: ', u.name) as detail
                FROM users u
                WHERE u.profile_picture IS NOT NULL AND u.profile_picture != ''
            ";
            $stmt = $this->db->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\Exception $e) {
            error_log('[MediaUpload::getAllDatabaseMediaReferences] Error: ' . $e->getMessage());
            // Safe fallback if some optional tables are missing
            try {
                $fallbackSql = "
                    SELECT 'product' as source, pi.image_path as ref, CONCAT('Product: ', IFNULL(p.name, 'Unknown')) as detail
                    FROM product_images pi
                    LEFT JOIN products p ON pi.product_id = p.id
                    WHERE pi.image_path IS NOT NULL AND pi.image_path != ''

                    UNION ALL

                    SELECT 'category' as source, c.image_path as ref, CONCAT('Category: ', c.name) as detail
                    FROM categories c
                    WHERE c.image_path IS NOT NULL AND c.image_path != ''
                ";
                $stmt = $this->db->query($fallbackSql);
                return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (\Exception $e2) {
                return [];
            }
        }
    }

    /**
     * Check if a specific media asset is referenced anywhere in the platform.
     */
    public function getAssetUsage($mediaOrId, ?array $preloadedReferences = null): array
    {
        $media = is_array($mediaOrId) ? $mediaOrId : $this->findById((int)$mediaOrId);
        if (!$media) {
            return ['in_use' => false, 'count' => 0, 'usages' => [], 'summary' => ''];
        }

        $rawTokens = [];
        $rawUrl = trim($media['cloudinary_url'] ?? '');
        if (!empty($rawUrl)) {
            $rawTokens[] = $rawUrl;
            $parsedPath = parse_url($rawUrl, PHP_URL_PATH);
            if (!empty($parsedPath)) {
                $cleanPath = ltrim($parsedPath, '/');
                if (strlen($cleanPath) >= 4) {
                    $rawTokens[] = $cleanPath;
                }
            }
            $fileBase = basename($rawUrl);
            if (strlen($fileBase) >= 5) {
                $rawTokens[] = $fileBase;
                $nameNoExt = pathinfo($fileBase, PATHINFO_FILENAME);
                if (strlen($nameNoExt) >= 5) {
                    $rawTokens[] = $nameNoExt;
                }
            }
        }

        $publicId = trim($media['public_id'] ?? '');
        if (!empty($publicId) && strlen($publicId) >= 3) {
            $rawTokens[] = $publicId;
            if (strpos($publicId, '/') !== false) {
                $subId = basename($publicId);
                if (strlen($subId) >= 4) {
                    $rawTokens[] = $subId;
                }
            }
            $pubNoExt = pathinfo($publicId, PATHINFO_FILENAME);
            if (strlen($pubNoExt) >= 4) {
                $rawTokens[] = $pubNoExt;
            }
        }

        $origName = trim($media['original_filename'] ?? '');
        if (!empty($origName) && strlen($origName) >= 4) {
            $rawTokens[] = $origName;
            $origNoExt = pathinfo($origName, PATHINFO_FILENAME);
            if (strlen($origNoExt) >= 4) {
                $rawTokens[] = $origNoExt;
            }
        }

        // Expand tokens with variations: url-decoded, spaces vs underscores vs hyphens
        $tokens = [];
        foreach ($rawTokens as $t) {
            $t = trim($t);
            if (strlen($t) < 4) continue;
            $tokens[] = $t;
            $decoded = urldecode($t);
            if ($decoded !== $t && strlen($decoded) >= 4) {
                $tokens[] = $decoded;
            }
            $withSpaces = str_replace(['_', '+', '%20'], ' ', $decoded);
            if ($withSpaces !== $decoded && strlen($withSpaces) >= 4) {
                $tokens[] = $withSpaces;
            }
            $withUnderscores = str_replace([' ', '+', '%20'], '_', $decoded);
            if ($withUnderscores !== $decoded && strlen($withUnderscores) >= 4) {
                $tokens[] = $withUnderscores;
            }
        }

        $tokens = array_values(array_unique(array_filter($tokens, fn($v) => strlen($v) >= 4)));
        if (empty($tokens)) {
            return ['in_use' => false, 'count' => 0, 'usages' => [], 'summary' => ''];
        }

        $dbReferences = $preloadedReferences ?? $this->getAllDatabaseMediaReferences();
        $matched = [];

        foreach ($dbReferences as $ref) {
            $refText = trim($ref['ref'] ?? '');
            if (empty($refText)) continue;

            $isMatch = false;
            $refNorm = $this->normalizeForMatch($refText);

            foreach ($tokens as $token) {
                // 1. Direct contains
                if (str_contains($refText, $token)) {
                    $isMatch = true;
                    break;
                }
                // 2. Reverse contains if DB reference is a sub-path or filename of a full URL token
                if (strlen($refText) >= 6 && str_contains($token, $refText)) {
                    $isMatch = true;
                    break;
                }
                // 3. Normalized matching (handles URL encoding, spaces, underscores, domain variations)
                $tokNorm = $this->normalizeForMatch($token);
                if (strlen($tokNorm) >= 4) {
                    if (str_contains($refNorm, $tokNorm) || (strlen($refNorm) >= 5 && str_contains($tokNorm, $refNorm))) {
                        $isMatch = true;
                        break;
                    }
                }
            }

            if ($isMatch) {
                $matched[] = $ref['detail'];
            }
        }

        $uniqueMatched = array_values(array_unique($matched));
        $inUse = !empty($uniqueMatched);
        $count = count($uniqueMatched);
        $summary = $inUse ? (implode(', ', array_slice($uniqueMatched, 0, 2)) . ($count > 2 ? ' +' . ($count - 2) . ' more' : '')) : '';

        return [
            'in_use'  => $inUse,
            'count'   => $count,
            'usages'  => $uniqueMatched,
            'summary' => $summary
        ];
    }

    /**
     * Normalize a path, URL or filename for comparison
     */
    private function normalizeForMatch(string $str): string
    {
        $str = urldecode($str);
        $str = preg_replace('#^https?://[^/]+/#i', '', $str);
        $str = preg_replace('#\?.*$#', '', $str);
        $str = strtolower(trim($str));
        $str = str_replace(['_', '+', '%20', '-'], ' ', $str);
        $str = preg_replace('/\s+/', ' ', $str);
        return trim($str);
    }

    /**
     * Efficiently attach usage status to a list of media records.
     */
    public function attachUsageStatus(array &$mediaFiles): void
    {
        if (empty($mediaFiles)) return;
        $dbReferences = $this->getAllDatabaseMediaReferences();

        foreach ($mediaFiles as &$media) {
            $usage = $this->getAssetUsage($media, $dbReferences);
            $media['is_used'] = $usage['in_use'];
            $media['usage_count'] = $usage['count'];
            $media['usages'] = $usage['usages'];
            $media['usage_summary'] = $usage['summary'];
        }
        unset($media);
    }
    
    public function delete(int $id)
    {
        if ($id >= 1000000) {
            $realId = $id - 1000000;
            $stmt = $this->db->prepare("DELETE FROM media WHERE id = :id");
            return $stmt->execute(['id' => $realId]);
        }
        $stmt = $this->db->prepare("DELETE FROM media_uploads WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Browse media with search, archive filter, and pagination.
     */
    public function browse(?int $vendorId = null, ?string $scope = null, array $opts = []): array
    {
        $q = trim((string)($opts['q'] ?? ''));
        $showArchived = !empty($opts['archived']);
        $limit = max(1, min(200, (int)($opts['limit'] ?? 48)));
        $offset = max(0, (int)($opts['offset'] ?? 0));

        $all = $this->getAll($vendorId, $scope);
        $filtered = [];

        foreach ($all as $item) {
            $isArchived = !empty($item['archived_at']);
            if ($showArchived !== $isArchived) {
                continue;
            }
            if ($q !== '') {
                $haystack = strtolower(
                    ($item['original_filename'] ?? '') . ' ' .
                    ($item['public_id'] ?? '') . ' ' .
                    ($item['source_folder'] ?? '') . ' ' .
                    ($item['cloudinary_url'] ?? '')
                );
                if (strpos($haystack, strtolower($q)) === false) {
                    continue;
                }
            }
            $filtered[] = $item;
        }

        $total = count($filtered);
        $items = array_slice($filtered, $offset, $limit);
        $this->attachUsageStatus($items);

        return [
            'items'    => $items,
            'total'    => $total,
            'has_more' => ($offset + count($items)) < $total,
        ];
    }

    /**
     * Live Library Storage stats (non-archived rows in media_uploads).
     */
    public function getLiveStorageStats(?int $vendorId = null, ?string $scope = null): array
    {
        $where = "m.archived_at IS NULL
                  AND m.public_id NOT LIKE 'shop_img_%'
                  AND m.original_filename NOT LIKE 'vendor_doc_%'
                  AND m.cloudinary_url NOT LIKE 'uploads/vendors/%'";
        $params = [];

        if ($vendorId !== null) {
            $where .= " AND m.uploaded_by = :vid";
            $params['vid'] = $vendorId;
        } elseif ($scope === 'vendors') {
            $where .= " AND (u.role = 'vendor' OR m.uploaded_by IN (SELECT id FROM users WHERE role = 'vendor'))";
        } elseif ($scope === 'admin') {
            $where .= " AND (m.uploaded_by IS NULL OR u.role IN ('super_admin', 'admin', 'staff'))
                        AND (u.role != 'vendor' OR u.role IS NULL)";
        }

        $sql = "SELECT COUNT(*) AS cnt, COALESCE(SUM(m.file_size), 0) AS total_bytes
                FROM media_uploads m
                LEFT JOIN users u ON m.uploaded_by = u.id
                WHERE {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'count'      => (int)($row['cnt'] ?? 0),
            'size_bytes' => (int)($row['total_bytes'] ?? 0),
        ];
    }

    /**
     * Update media metadata (rename or archive/restore) for media_uploads rows.
     */
    public function updateMetadata(int $id, array $data): bool
    {
        if ($id >= 1000000) {
            return false;
        }

        $sets = [];
        $params = ['id' => $id];

        if (array_key_exists('original_filename', $data)) {
            $sets[] = "original_filename = :original_filename";
            $params['original_filename'] = $data['original_filename'];
        }
        if (array_key_exists('archived_at', $data)) {
            $sets[] = "archived_at = :archived_at";
            $params['archived_at'] = $data['archived_at'];
        }

        if (empty($sets)) {
            return false;
        }

        $sql = "UPDATE media_uploads SET " . implode(', ', $sets) . " WHERE id = :id";
        return $this->db->prepare($sql)->execute($params);
    }

    /**
     * Import or refresh a single Cloudinary image resource into media_uploads.
     */
    public function importCloudImage(array $resource, ?int $uploadedBy = null): string
    {
        $publicId = trim((string)($resource['public_id'] ?? ''));
        $url = trim((string)($resource['secure_url'] ?? $resource['url'] ?? ''));
        if ($publicId === '' || $url === '') {
            return 'skipped';
        }

        $bytes = (int)($resource['bytes'] ?? 0);
        $format = trim((string)($resource['format'] ?? ''));
        $folder = trim((string)($resource['asset_folder'] ?? $resource['folder'] ?? ''));
        if ($folder === '' && strpos($publicId, '/') !== false) {
            $folder = dirname($publicId);
        }
        $baseName = basename($publicId);
        $filename = $format !== '' && !str_ends_with(strtolower($baseName), '.' . strtolower($format))
            ? "{$baseName}.{$format}"
            : $baseName;

        $stmt = $this->db->prepare("SELECT id, file_size, source_folder, cloudinary_url FROM media_uploads WHERE public_id = :pid OR cloudinary_url = :url LIMIT 1");
        $stmt->execute(['pid' => $publicId, 'url' => $url]);
        $existing = $stmt->fetch();

        if ($existing) {
            $needsUpdate = ((int)$existing['file_size'] !== $bytes && $bytes > 0)
                || (($existing['source_folder'] ?? '') !== $folder && $folder !== '');
            if ($needsUpdate) {
                $upd = $this->db->prepare("UPDATE media_uploads SET file_size = :sz, source_folder = :sf, cloudinary_url = :url WHERE id = :id");
                $upd->execute([
                    'sz'  => $bytes > 0 ? $bytes : (int)$existing['file_size'],
                    'sf'  => $folder !== '' ? $folder : ($existing['source_folder'] ?? null),
                    'url' => $url,
                    'id'  => $existing['id'],
                ]);
                return 'updated';
            }
            return 'skipped';
        }

        $ins = $this->db->prepare("
            INSERT INTO media_uploads (original_filename, file_hash, cloudinary_url, public_id, file_size, uploaded_by, source_folder)
            VALUES (:original_filename, :file_hash, :cloudinary_url, :public_id, :file_size, :uploaded_by, :source_folder)
        ");
        $ins->execute([
            'original_filename' => $filename,
            'file_hash'         => md5($url),
            'cloudinary_url'    => $url,
            'public_id'         => $publicId,
            'file_size'         => $bytes,
            'uploaded_by'       => $uploadedBy,
            'source_folder'     => $folder !== '' ? $folder : null,
        ]);
        return 'inserted';
    }

    /**
     * Backfill non-verification legacy rows from `media` table into `media_uploads`.
     */
    public function importLegacyMediaTable(?int $uploadedBy = null): int
    {
        $sql = "
            SELECT med.id, med.user_id, med.file_path, med.created_at
            FROM media med
            WHERE (med.purpose IS NULL OR med.purpose NOT IN ('shop_image', 'vendor_verification', 'shop_verification', 'business_verification'))
              AND med.file_path NOT LIKE 'uploads/vendors/%'
              AND NOT EXISTS (
                  SELECT 1 FROM media_uploads mu WHERE mu.cloudinary_url = med.file_path
              )
        ";
        $rows = $this->db->query($sql)->fetchAll();
        $count = 0;

        $ins = $this->db->prepare("
            INSERT INTO media_uploads (original_filename, file_hash, cloudinary_url, public_id, file_size, uploaded_by, created_at)
            VALUES (:original_filename, :file_hash, :cloudinary_url, '', 0, :uploaded_by, :created_at)
        ");

        foreach ($rows as $r) {
            $path = trim((string)($r['file_path'] ?? ''));
            if ($path === '') continue;
            $ins->execute([
                'original_filename' => basename($path),
                'file_hash'         => md5($path),
                'cloudinary_url'    => $path,
                'uploaded_by'       => $r['user_id'] ?? $uploadedBy,
                'created_at'        => $r['created_at'] ?? date('Y-m-d H:i:s'),
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Export library manifest rows.
     */
    public function exportManifest(?int $vendorId = null, ?string $scope = null, bool $includeArchived = false): array
    {
        $all = $this->getAll($vendorId, $scope);
        if (!$includeArchived) {
            $all = array_values(array_filter($all, static fn($m) => empty($m['archived_at'])));
        }
        return $all;
    }
}
