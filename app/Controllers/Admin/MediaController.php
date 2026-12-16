<?php
namespace App\Controllers\Admin;

use Core\Controller;
use Core\Session;
use App\Models\MediaUpload;

class MediaController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        $role = Session::get('user_role');
        if (!$role) {
            Session::setFlash('error', 'Unauthorized access.');
            $this->redirect('/login');
        }
    }

    public function index()
    {
        $this->requirePermission('media_manager', 'view');
        $role = Session::get('user_role');
        $isVendor = ($role === 'vendor');
        $vendorId = $isVendor ? (int)Session::get('user_id') : (!empty($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : null);
        $scope = $_GET['scope'] ?? ($isVendor ? 'vendor' : 'admin');
        $q = trim((string)($_GET['q'] ?? ''));
        $showArchived = ($_GET['archived'] ?? '') === '1';
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        $limit = 48;

        $mediaModel = new MediaUpload();
        $result = $mediaModel->browse($vendorId, $isVendor ? null : $scope, [
            'q'        => $q,
            'archived' => $showArchived,
            'limit'    => $limit,
            'offset'   => $offset,
        ]);

        if (($_GET['ajax'] ?? '') === '1') {
            header('Content-Type: application/json');
            echo json_encode([
                'success'  => true,
                'items'    => $result['items'],
                'total'    => $result['total'],
                'has_more' => $result['has_more'],
            ]);
            exit;
        }

        $liveStats = $mediaModel->getLiveStorageStats($vendorId, $isVendor ? null : $scope);

        $vendors = [];
        if (!$isVendor && is_vendor_module_enabled()) {
            $userModel = new \App\Models\User();
            $vendors = $userModel->getActiveVendors();
        }
        
        $this->render('admin/media/index', [
            'title' => $isVendor ? 'My Store Media Library' : 'Media Manager',
            'mediaFiles' => $result['items'],
            'totalMatchingCount' => $result['total'],
            'hasMore' => $result['has_more'],
            'searchQuery' => $q,
            'showArchived' => $showArchived,
            'liveStats' => $liveStats,
            'isVendor' => $isVendor,
            'vendors' => $vendors,
            'currentVendorId' => $vendorId,
            'currentScope' => $scope
        ], 'admin');
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/media');
        }

        if (!$this->hasPermission('media_manager', 'delete')) {
            Session::setFlash('error', 'Unauthorized action. You do not have permission to delete media.');
            $this->redirect('/admin/media');
        }

        $id = (int)($_POST['id'] ?? 0);
        $forceDelete = ($_POST['force_delete'] ?? '') === '1';
        
        if ($id > 0) {
            $mediaModel = new MediaUpload();
            $media = $mediaModel->findById($id);
            
            if ($media) {
                $isVendor = (Session::get('user_role') === 'vendor');
                if ($isVendor && (int)($media['uploaded_by'] ?? 0) !== (int)Session::get('user_id')) {
                    Session::setFlash('error', 'Unauthorized: You can only delete your own uploaded media.');
                    $this->redirect('/admin/media');
                    return;
                }

                // In-use assets require an explicit force-delete confirmation from the UI.
                $usage = $mediaModel->getAssetUsage($media);
                if ($usage['in_use'] && !$forceDelete) {
                    $detailSummary = !empty($usage['summary']) ? $usage['summary'] : (implode(', ', array_slice($usage['usages'], 0, 3)));
                    $errorMsg = "Cannot delete '{$media['original_filename']}': This media asset is currently in active use ({$detailSummary}). You must remove or replace it in the corresponding item(s) before deleting.";
                    
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'error' => $errorMsg, 'usages' => $usage['usages']]);
                        exit;
                    }
                    Session::setFlash('error', $errorMsg);
                    $this->redirect('/admin/media');
                    return;
                }

                $this->deleteMediaAsset($mediaModel, $media);
                $message = "Media asset '{$media['original_filename']}' deleted successfully.";
                if ($usage['in_use']) {
                    $message .= ' Linked products or pages may now show broken images.';
                }
                Session::setFlash('success', $message);
            }
        }

        $this->redirect('/admin/media');
    }

    public function bulkDelete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method.'], 405);
        }
        if (!$this->hasPermission('media_manager', 'delete')) {
            $this->json(['success' => false, 'message' => 'You do not have permission to delete media.'], 403);
        }

        $rawIds = $_POST['media_ids'] ?? [];
        if (!is_array($rawIds)) {
            $this->json(['success' => false, 'message' => 'Select one or more media assets.'], 400);
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), function ($id) {
            return $id > 0;
        })));
        if (empty($ids) || count($ids) > 500) {
            $this->json(['success' => false, 'message' => 'Select between 1 and 500 media assets.'], 400);
        }

        $mediaModel = new MediaUpload();
        $references = $mediaModel->getAllDatabaseMediaReferences();
        $isVendor = Session::get('user_role') === 'vendor';
        $vendorId = (int)Session::get('user_id');
        $forceDelete = ($_POST['force_delete'] ?? '') === '1';
        $deleted = 0;
        $deletedInUse = 0;
        $skippedInUse = 0;
        $skippedUnavailable = 0;

        foreach ($ids as $id) {
            $media = $mediaModel->findById($id);
            if (!$media || ($isVendor && (int)($media['uploaded_by'] ?? 0) !== $vendorId)) {
                $skippedUnavailable++;
                continue;
            }

            $usage = $mediaModel->getAssetUsage($media, $references);
            if ($usage['in_use'] && !$forceDelete) {
                $skippedInUse++;
                continue;
            }

            $this->deleteMediaAsset($mediaModel, $media);
            $deleted++;
            if ($usage['in_use']) {
                $deletedInUse++;
            }
        }

        $message = "Deleted {$deleted} media asset(s).";
        if ($deletedInUse > 0) {
            $message .= " Force-deleted {$deletedInUse} in-use asset(s); linked products or pages may show broken images.";
        }
        if ($skippedInUse > 0) {
            $message .= " Skipped {$skippedInUse} asset(s) still in use.";
        }
        if ($skippedUnavailable > 0) {
            $message .= " Skipped {$skippedUnavailable} missing or unauthorized asset(s).";
        }

        $this->json([
            'success' => true,
            'deleted' => $deleted,
            'deleted_in_use' => $deletedInUse,
            'skipped_in_use' => $skippedInUse,
            'skipped_unavailable' => $skippedUnavailable,
            'message' => $message
        ]);
    }

    private function deleteMediaAsset(MediaUpload $mediaModel, array $media): void
    {
        if (!empty($media['public_id'])) {
            require_once BASE_PATH . '/app/Core/CloudinaryUploader.php';
            $uploader = new \App\Core\CloudinaryUploader();
            $resourceType = ($media['file_type'] ?? 'image') === 'video' ? 'video' : 'image';
            $uploader->deleteMedia($media['public_id'], $resourceType);
        }

        if (!empty($media['cloudinary_url']) && strpos($media['cloudinary_url'], 'uploads/') === 0) {
            $localPublic = BASE_PATH . '/public/' . ltrim($media['cloudinary_url'], '/');
            $localRoot = BASE_PATH . '/' . ltrim($media['cloudinary_url'], '/');
            if (file_exists($localPublic)) @unlink($localPublic);
            if (file_exists($localRoot)) @unlink($localRoot);
        }

        $mediaModel->delete((int)$media['id']);
    }

    public function checkUsage()
    {
        header('Content-Type: application/json');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        $mediaModel = new MediaUpload();
        $media = $mediaModel->findById($id);
        if (!$media) {
            echo json_encode(['success' => false, 'message' => 'Media not found']);
            exit;
        }
        $usage = $mediaModel->getAssetUsage($media);
        echo json_encode(['success' => true, 'data' => $usage]);
        exit;
    }

    public function upload()
    {
        $this->requirePermission('media_manager', 'create');

        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Invalid upload request.']);
                exit;
            }
            Session::setFlash('error', 'Invalid upload request.');
            $this->redirect('/admin/media');
        }

        // Normalize files into a uniform array of files
        $filesToProcess = [];
        
        if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
            // Multiple files from the Media Manager UI
            $fileCount = count($_FILES['images']['name']);
            for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $filesToProcess[] = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i],
                    ];
                }
            }
        } elseif (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Single file (e.g. from Ajax uploads)
            $filesToProcess[] = $_FILES['image'];
        }

        if (empty($filesToProcess)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'No valid files uploaded.']);
                exit;
            }
            Session::setFlash('error', 'No valid files uploaded.');
            $this->redirect('/admin/media');
        }

        require_once BASE_PATH . '/app/Core/CloudinaryUploader.php';
        $uploader = new \App\Core\CloudinaryUploader();
        $mediaModel = new MediaUpload();
        
        $successCount = 0;
        $failCount = 0;
        $lastSuccessResponse = null;
        $lastError = null;

        foreach ($filesToProcess as $file) {
            $tmpName = $file['tmp_name'];
            $fileHash = md5_file($tmpName);

            // Validate video size (max 100 MB)
            if (strpos($file['type'] ?? '', 'video') !== false && ($file['size'] ?? 0) > 104857600) {
                $failCount++;
                $lastError = 'Video file exceeds 100 MB size limit.';
                continue;
            }

            $existingMedia = $mediaModel->findByHash($fileHash);
            if ($existingMedia) {
                // If it's a single AJAX request, we can just return the existing URL
                if ($isAjax && count($filesToProcess) === 1) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'url' => $existingMedia['cloudinary_url'], 'public_id' => $existingMedia['public_id']]);
                    exit;
                }
                $failCount++;
                $lastError = 'File already exists in media library.';
                continue;
            }

            $cloudinaryResponse = $uploader->uploadMedia($tmpName, null, $file['name']);
            
            if ($cloudinaryResponse && isset($cloudinaryResponse['secure_url'])) {
                $mediaModel->create([
                    'original_filename' => basename($file['name']),
                    'file_hash' => $fileHash,
                    'cloudinary_url' => $cloudinaryResponse['secure_url'],
                    'public_id' => $cloudinaryResponse['public_id'],
                    'file_size' => filesize($tmpName),
                    'uploaded_by' => Session::get('user_id')
                ]);
                $successCount++;
                $lastSuccessResponse = $cloudinaryResponse;
            } else {
                // Fallback to local storage
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
                $safeFilename = 'media_' . (Session::get('user_id') ?? '0') . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $uploadSubdir = (Session::get('user_role') === 'vendor') ? 'uploads/vendors/' : 'uploads/media/';
                $targetDirPublic = BASE_PATH . '/public/' . $uploadSubdir;
                $targetDirRoot   = BASE_PATH . '/' . $uploadSubdir;
                if (!file_exists($targetDirPublic)) {
                    @mkdir($targetDirPublic, 0755, true);
                }
                if (!file_exists($targetDirRoot)) {
                    @mkdir($targetDirRoot, 0755, true);
                }
                $targetPathPublic = $targetDirPublic . $safeFilename;
                $targetPathRoot   = $targetDirRoot . $safeFilename;
                if (move_uploaded_file($tmpName, $targetPathPublic) || copy($tmpName, $targetPathPublic)) {
                    @copy($targetPathPublic, $targetPathRoot);
                    $relUrl = $uploadSubdir . $safeFilename;
                    $mediaModel->create([
                        'original_filename' => basename($file['name']),
                        'file_hash' => $fileHash,
                        'cloudinary_url' => $relUrl,
                        'public_id' => pathinfo($safeFilename, PATHINFO_FILENAME),
                        'file_size' => filesize($targetPathPublic),
                        'uploaded_by' => Session::get('user_id')
                    ]);
                    $successCount++;
                    $lastSuccessResponse = ['secure_url' => $relUrl, 'public_id' => pathinfo($safeFilename, PATHINFO_FILENAME)];
                } else {
                    $failCount++;
                    $lastError = 'Failed to save media upload.';
                    error_log('[MediaController] Local fallback failed for ' . $file['name']);
                }
            }
        }

        if ($isAjax) {
            if (ob_get_length()) ob_clean();
            if ($successCount > 0 && $lastSuccessResponse) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'url' => $lastSuccessResponse['secure_url'], 'public_id' => $lastSuccessResponse['public_id']]);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $lastError ?? 'Failed to upload image.']);
            }
            exit;
        }

        if ($successCount > 0 && $failCount === 0) {
            Session::setFlash('success', "$successCount media file(s) uploaded successfully.");
        } elseif ($successCount > 0 && $failCount > 0) {
            Session::setFlash('success', "$successCount media file(s) uploaded. $failCount file(s) failed or already exist.");
        } else {
            Session::setFlash('error', $lastError ?? 'Failed to upload media.');
        }
        
        $this->redirect('/admin/media');
    }

    public function ajaxGet()
    {
        header('Content-Type: application/json');
        
        $role = Session::get('user_role');
        $isVendor = ($role === 'vendor');
        $vendorId = $isVendor ? (int)Session::get('user_id') : (!empty($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : null);
        $scope = $_GET['scope'] ?? ($isVendor ? 'vendor' : 'admin');
        
        $mediaModel = new MediaUpload();
        $mediaFiles = $mediaModel->getAll($vendorId, $isVendor ? null : $scope);
        $mediaModel->attachUsageStatus($mediaFiles);
        
        echo json_encode(['success' => true, 'data' => $mediaFiles]);
        exit;
    }

    /**
     * POST /admin/media/sync
     * Admin-only: backfill legacy `media` rows and paginate Cloudinary inventory into `media_uploads`.
     */
    public function sync()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }
        if (Session::get('user_role') === 'vendor' || !$this->hasPermission('media_manager', 'create')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized: Only admins can sync Cloudinary inventory.']);
            exit;
        }

        $force = (($_POST['force'] ?? $_GET['force'] ?? '') === '1');
        if ($force) {
            unset($_SESSION['media_cloud_sync_cursor']);
        }

        $cursor = $_SESSION['media_cloud_sync_cursor'] ?? null;
        $mediaModel = new MediaUpload();
        $legacyImported = 0;

        if ($cursor === null) {
            $legacyImported = $mediaModel->importLegacyMediaTable((int)Session::get('user_id'));
        }

        $uploader = new \App\Core\CloudinaryUploader();
        $page = $uploader->inventoryImages($cursor, 100);
        if (!empty($page['error'])) {
            echo json_encode(['success' => false, 'message' => 'Cloudinary sync error: ' . $page['error']]);
            exit;
        }

        $inserted = 0;
        $updated = 0;
        $userId = (int)Session::get('user_id');
        foreach ($page['resources'] as $res) {
            $status = $mediaModel->importCloudImage($res, $userId);
            if ($status === 'inserted') {
                $inserted++;
            } elseif ($status === 'updated') {
                $updated++;
            }
        }

        $nextCursor = $page['next_cursor'] ?? null;
        if (!empty($nextCursor)) {
            $_SESSION['media_cloud_sync_cursor'] = $nextCursor;
        } else {
            unset($_SESSION['media_cloud_sync_cursor']);
        }
        unset($_SESSION['media_cloud_usage_cache']);

        echo json_encode([
            'success'         => true,
            'legacy_imported' => $legacyImported,
            'inserted'        => $inserted,
            'updated'         => $updated,
            'has_more'        => !empty($nextCursor),
            'message'         => "Synced page: +{$inserted} new, {$updated} updated" . ($legacyImported > 0 ? ", +{$legacyImported} legacy" : '') . '.',
        ]);
        exit;
    }

    /**
     * GET /admin/media/usage
     * Returns live library storage stats and (for Admins) Cloudinary account usage snapshot.
     */
    public function usage()
    {
        header('Content-Type: application/json');
        if (!$this->hasPermission('media_manager', 'view')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }

        $role = Session::get('user_role');
        $isVendor = ($role === 'vendor');
        $vendorId = $isVendor ? (int)Session::get('user_id') : (!empty($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : null);
        $scope = $_GET['scope'] ?? ($isVendor ? 'vendor' : 'admin');

        $mediaModel = new MediaUpload();
        $live = $mediaModel->getLiveStorageStats($vendorId, $isVendor ? null : $scope);

        $cloudinary = null;
        if (!$isVendor) {
            $force = (($_GET['force'] ?? '') === '1');
            $cache = $_SESSION['media_cloud_usage_cache'] ?? null;
            if (!$force && is_array($cache) && (time() - ($cache['fetched_at'] ?? 0)) < 60) {
                $cloudinary = $cache['data'];
            } else {
                $uploader = new \App\Core\CloudinaryUploader();
                $cloudinary = $uploader->getUsage();
                if (empty($cloudinary['error'])) {
                    $_SESSION['media_cloud_usage_cache'] = [
                        'fetched_at' => time(),
                        'data'       => $cloudinary,
                    ];
                }
            }
        }

        echo json_encode([
            'success'    => true,
            'live'       => $live,
            'cloudinary' => $cloudinary,
        ]);
        exit;
    }

    /**
     * POST /admin/media/update
     * Rename, archive, or restore a media item.
     */
    public function update()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->hasPermission('media_manager', 'edit')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $action = trim((string)($_POST['action'] ?? ''));
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid media ID.']);
            exit;
        }

        $mediaModel = new MediaUpload();
        $media = $mediaModel->findById($id);
        if (!$media) {
            echo json_encode(['success' => false, 'message' => 'Media item not found.']);
            exit;
        }

        $isVendor = (Session::get('user_role') === 'vendor');
        if ($isVendor && (int)($media['uploaded_by'] ?? 0) !== (int)Session::get('user_id')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized: You can only edit your own media.']);
            exit;
        }

        $updateData = [];
        if ($action === 'rename') {
            $newName = trim((string)($_POST['original_filename'] ?? ''));
            if ($newName === '') {
                echo json_encode(['success' => false, 'message' => 'Filename cannot be empty.']);
                exit;
            }
            $updateData['original_filename'] = $newName;
        } elseif ($action === 'archive') {
            $updateData['archived_at'] = date('Y-m-d H:i:s');
        } elseif ($action === 'restore') {
            $updateData['archived_at'] = null;
        } else {
            echo json_encode(['success' => false, 'message' => 'Unsupported action.']);
            exit;
        }

        $ok = $mediaModel->updateMetadata($id, $updateData);
        unset($_SESSION['media_cloud_usage_cache']);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'Media updated.' : 'Could not update this media item.',
        ]);
        exit;
    }

    /**
     * GET /admin/media/export
     * Export the visible media library as a JSON manifest.
     */
    public function export()
    {
        if (!$this->hasPermission('media_manager', 'view')) {
            Session::setFlash('error', 'Unauthorized.');
            $this->redirect('/admin/media');
            return;
        }

        $role = Session::get('user_role');
        $isVendor = ($role === 'vendor');
        $vendorId = $isVendor ? (int)Session::get('user_id') : (!empty($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : null);
        $scope = $_GET['scope'] ?? ($isVendor ? 'vendor' : 'admin');
        $includeArchived = ($_GET['archived'] ?? '') === '1';

        $mediaModel = new MediaUpload();
        $rows = $mediaModel->exportManifest($vendorId, $isVendor ? null : $scope, $includeArchived);

        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="media-library-' . date('Ymd-His') . '.json"');
        echo json_encode(['exported_at' => date('c'), 'count' => count($rows), 'items' => $rows], JSON_PRETTY_PRINT);
        exit;
    }
}
