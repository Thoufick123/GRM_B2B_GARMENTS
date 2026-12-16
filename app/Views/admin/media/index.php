<?php
$totalMediaCount = count($mediaFiles);
$inUseCount = 0;
$unusedCount = 0;
foreach ($mediaFiles as $m) {
    if (!empty($m['is_used'])) {
        $inUseCount++;
    } else {
        $unusedCount++;
    }
}
?>

<div class="mb-8 relative z-10">
    <!-- Breadcrumbs -->
    <div class="text-sm font-medium text-gray-400 mb-2 font-serif tracking-wide">
        Dashboard <span class="mx-1 text-gray-300">›</span> <?= $isVendor ? 'Vendor Portal' : 'Media Management' ?> <span class="mx-1 text-gray-300">›</span> <span class="text-brand-700">Media Assets</span>
    </div>
    
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-5xl font-display font-extrabold text-gray-900 tracking-tight">
                <?= $isVendor ? 'My Store Media Library' : 'Platform Media Manager' ?>
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                <?= $isVendor ? 'Upload and manage product photos, catalogs, and media assets for your store.' : 'Central media library with Cloudinary asset management, automatic deduplication, and vendor tracking.' ?>
            </p>
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <?php if (!$isVendor && $this->hasPermission('media_manager', 'create')): ?>
            <button type="button" id="btnSyncCloudinary" onclick="syncCloudinary()" class="bg-gray-900 hover:bg-gray-800 text-white px-4 py-3 rounded-full font-bold text-xs shadow-sm transition-all flex items-center gap-2 uppercase tracking-wider cursor-pointer">
                Sync Existing
            </button>
            <?php endif; ?>
            <a id="btnExportCloudinaryAll" href="<?= BASE_URL ?>/admin/media/export?scope=<?= urlencode($currentScope) ?><?= !empty($currentVendorId) ? '&vendor_id=' . (int)$currentVendorId : '' ?><?= !empty($showArchived) ? '&archived=1' : '' ?>" class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 px-4 py-3 rounded-full font-bold text-xs shadow-xs transition-all uppercase tracking-wider">
                Export
            </a>
            <?php if ($this->hasPermission('media_manager', 'create')): ?>
            <button onclick="document.getElementById('upload-modal').classList.remove('hidden')" class="bg-[#F25996] hover:bg-[#e04481] text-white px-6 py-3 rounded-full font-bold text-xs shadow-sm transition-all flex items-center gap-2 uppercase tracking-wider cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Upload Media
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Storage Usage Strip -->
    <div class="mt-4 grid grid-cols-1 <?= !$isVendor ? 'md:grid-cols-2' : '' ?> gap-3">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs px-4 py-3 flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Live Library Storage</p>
                <p id="live-storage-text" class="text-sm font-bold text-gray-900 mt-0.5">
                    <?= (int)($liveStats['count'] ?? 0) ?> active files · <?= number_format(((int)($liveStats['size_bytes'] ?? 0)) / 1048576, 2) ?> MB
                </p>
            </div>
            <span class="text-xs font-semibold text-gray-500">Showing <span id="showing-count"><?= count($mediaFiles) ?></span> of <?= (int)($totalMatchingCount ?? count($mediaFiles)) ?></span>
        </div>
        <?php if (!$isVendor): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs px-4 py-3 flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Cloudinary Account Snapshot</p>
                <p id="cloudinary-usage-text" class="text-sm font-bold text-gray-900 mt-0.5">Loading...</p>
            </div>
            <button type="button" onclick="refreshUsage(true)" class="px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold cursor-pointer">
                Refresh
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-white p-3 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center space-x-2 flex-wrap gap-y-2">
        <?php if (!$isVendor): ?>
            <a href="<?= BASE_URL ?>/admin/media?scope=admin" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= empty($currentVendorId) && ($currentScope === 'admin' || empty($currentScope)) ? 'bg-gray-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                🏢 In-House / Admin Direct (<?= ($currentScope === 'admin' || empty($currentScope)) && empty($currentVendorId) ? $totalMediaCount : '' ?>)
            </a>
            <?php if (is_vendor_module_enabled()): ?>
            <a href="<?= BASE_URL ?>/admin/media?scope=vendors" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= $currentScope === 'vendors' ? 'bg-[#F25996] text-white shadow-sm' : 'bg-pink-50 text-[#F25996] hover:bg-pink-100' ?>">
                🏬 Vendor Media
            </a>
            <a href="<?= BASE_URL ?>/admin/media?scope=all" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= $currentScope === 'all' ? 'bg-gray-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                🌐 All Media
            </a>
            <?php endif; ?>
            <span class="h-4 w-px bg-gray-200 mx-1 hidden sm:inline-block"></span>
        <?php endif; ?>

        <!-- Quick Usage Filter Tabs -->
        <div class="inline-flex items-center p-1 bg-gray-50 border border-gray-200/80 rounded-xl space-x-1">
            <button type="button" onclick="filterByUsage('all')" data-type="all" class="usage-filter-btn px-3 py-1 rounded-lg text-xs font-bold transition-all bg-gray-900 text-white shadow-xs cursor-pointer">
                All (<?= $totalMediaCount ?>)
            </button>
            <button type="button" onclick="filterByUsage('used')" data-type="used" class="usage-filter-btn px-3 py-1 rounded-lg text-xs font-bold transition-all bg-transparent text-amber-700 hover:bg-amber-50 cursor-pointer flex items-center gap-1">
                <svg class="w-3 h-3 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                In Use (<?= $inUseCount ?>)
            </button>
            <button type="button" onclick="filterByUsage('unused')" data-type="unused" class="usage-filter-btn px-3 py-1 rounded-lg text-xs font-bold transition-all bg-transparent text-emerald-700 hover:bg-emerald-50 cursor-pointer flex items-center gap-1">
                <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Unused / Deletable (<?= $unusedCount ?>)
            </button>
        </div>

        <a href="<?= BASE_URL ?>/admin/media?scope=<?= urlencode($currentScope) ?><?= !empty($currentVendorId) ? '&vendor_id=' . (int)$currentVendorId : '' ?><?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?><?= empty($showArchived) ? '&archived=1' : '' ?>"
           class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= !empty($showArchived) ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
            <?= !empty($showArchived) ? 'Viewing Archived' : 'Archived' ?>
        </a>
    </div>

    <form method="GET" action="<?= BASE_URL ?>/admin/media" class="flex items-center gap-2">
        <input type="hidden" name="scope" value="<?= htmlspecialchars($currentScope) ?>">
        <?php if (!empty($currentVendorId)): ?><input type="hidden" name="vendor_id" value="<?= (int)$currentVendorId ?>"><?php endif; ?>
        <?php if (!empty($showArchived)): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery ?? '') ?>" placeholder="Search filename or folder..." class="px-3 py-1.5 text-xs border border-gray-200 rounded-xl bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#F25996]">
        <button type="submit" class="px-3 py-1.5 text-xs font-bold rounded-xl bg-gray-900 text-white hover:bg-gray-800 cursor-pointer">Search</button>
    </form>

    <?php if (!$isVendor && is_vendor_module_enabled() && !empty($vendors)): ?>
    <div class="flex items-center space-x-2">
        <label for="vendor_filter" class="text-xs font-semibold text-gray-500">Filter by Vendor:</label>
        <select id="vendor_filter" onchange="if(this.value){ window.location.href='<?= BASE_URL ?>/admin/media?vendor_id=' + this.value; } else { window.location.href='<?= BASE_URL ?>/admin/media?scope=admin'; }" class="px-3 py-1.5 text-xs font-semibold border border-gray-200 rounded-xl bg-gray-50 focus:ring-brand-500 focus:border-brand-500">
            <option value="">Select Vendor...</option>
            <?php foreach ($vendors as $v): ?>
                <option value="<?= $v['id'] ?>" <?= (!empty($currentVendorId) && (int)$currentVendorId === (int)$v['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['store_name'] ?? $v['name']) ?> (ID: <?= htmlspecialchars($v['unique_vendor_id'] ?? 'VN'.$v['id']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
</div>

<?php if ($this->hasPermission('media_manager', 'delete')): ?>
<div id="bulk-media-toolbar" class="mb-6 bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-wrap items-center justify-between gap-3">
    <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700 cursor-pointer">
        <input type="checkbox" id="select-visible-media" class="w-4 h-4 rounded border-gray-300 text-[#F25996] focus:ring-[#F25996]">
        Select all visible media
    </label>
    <div class="flex items-center gap-3">
        <span id="bulk-selected-count" class="text-xs font-semibold text-gray-500">0 selected</span>
        <button type="button" id="bulk-delete-media" disabled class="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed hover:bg-red-700 transition">
            Delete selected
        </button>
    </div>
    <p class="w-full text-[11px] text-amber-700">Force-deleting in-use media also removes its file; linked products or pages may show broken images.</p>
</div>
<?php endif; ?>

<!-- Upload Modal -->
<div id="upload-modal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-gray-900 text-base">Upload Media</h3>
            <button onclick="document.getElementById('upload-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form action="<?= BASE_URL ?>/admin/media/upload" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Select Image(s) / Video</label>
                <input type="file" name="images[]" multiple accept="image/*,video/*" required class="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-pink-50 file:text-[#F25996] hover:file:bg-pink-100 border border-gray-200 rounded-xl p-2 bg-gray-50">
                <p class="text-[11px] text-gray-400 mt-1">Files are saved and organized automatically.</p>
            </div>
            <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('upload-modal').classList.add('hidden')" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-50 transition">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-[#F25996] text-white rounded-xl text-xs font-bold hover:bg-[#e04481] transition shadow">Upload</button>
            </div>
        </form>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($mediaFiles)): ?>
        <div class="p-12 text-center text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <p class="font-semibold text-gray-600">No media files found.</p>
            <p class="text-xs text-gray-400 mt-1"><?= $isVendor ? 'Upload product photos and shop images using the button above.' : 'No in-house media files uploaded yet.' ?></p>
        </div>
    <?php else: ?>
        <div id="media-grid-container" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 p-6">
            <?php foreach ($mediaFiles as $media): 
                $rawUrl = $media['cloudinary_url'] ?? '';
                $mediaUrl = (strpos($rawUrl, 'http://') === 0 || strpos($rawUrl, 'https://') === 0) ? $rawUrl : (BASE_URL . '/' . ltrim($rawUrl, '/'));
                $isVideo = preg_match('/\.(mp4|webm|ogg)$/i', $media['original_filename']) || strpos($rawUrl, '/video/upload/') !== false;
                $isVendorUpload = !empty($media['store_name']) || ($media['uploader_role'] === 'vendor');
                $isUsed = !empty($media['is_used']);
                $usagesList = !empty($media['usages']) ? $media['usages'] : [];
                $usageSummary = $media['usage_summary'] ?? '';
                $usageCount = $media['usage_count'] ?? 0;
            ?>
                <div class="media-card border border-gray-200 rounded-2xl overflow-hidden bg-gray-50 relative group transition-all duration-200 hover:shadow-md hover:border-pink-300 flex flex-col justify-between"
                     data-in-use="<?= $isUsed ? '1' : '0' ?>"
                     data-filename="<?= htmlspecialchars(strtolower($media['original_filename'])) ?>">
                    
                    <div class="relative bg-white w-full h-40 overflow-hidden flex items-center justify-center">
                        <?php if($isVideo): ?>
                            <video src="<?= htmlspecialchars($mediaUrl) ?>" class="w-full h-40 object-cover bg-black" autoplay muted loop playsinline></video>
                        <?php else: ?>
                            <img src="<?= htmlspecialchars($mediaUrl) ?>" alt="<?= htmlspecialchars($media['original_filename']) ?>" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105" onerror="this.onerror=null; this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\' fill=\'%23cbd5e1\' viewBox=\'0 0 24 24\'><path d=\'M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z\'/></svg>';">
                        <?php endif; ?>

                        <!-- Top-Left Usage Status Badge -->
                        <div class="absolute top-2 left-2 z-10">
                            <?php if ($isUsed): ?>
                                <button type="button" 
                                        onclick="showInUseAlert(<?= htmlspecialchars(json_encode($media['original_filename'])) ?>, <?= htmlspecialchars(json_encode($usagesList)) ?>)"
                                        class="inline-flex items-center gap-1 text-[9px] font-bold bg-amber-500/95 hover:bg-amber-600 text-white px-2 py-0.5 rounded-md backdrop-blur shadow-xs transition-all cursor-pointer"
                                        title="In active use by <?= $usageCount ?> item(s). Click to view details.">
                                    <svg class="w-2.5 h-2.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                    <span>In Use (<?= $usageCount ?>)</span>
                                </button>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 text-[9px] font-bold bg-emerald-600/90 text-white px-2 py-0.5 rounded-md backdrop-blur shadow-xs" title="Unused: Safe to delete">
                                    <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    <span>Unused</span>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Top-Right Action Button -->
                        <?php if ($this->hasPermission('media_manager', 'delete')): ?>
                            <label class="absolute top-2 right-12 z-20 rounded-md bg-white/95 p-1.5 shadow cursor-pointer"
                                   title="<?= $isUsed ? 'Select in-use asset for force deletion' : 'Select for deletion' ?>">
                                <input type="checkbox"
                                       class="media-select-checkbox h-4 w-4 rounded border-gray-300 text-[#F25996] focus:ring-[#F25996]"
                                       value="<?= (int)$media['id'] ?>">
                            </label>
                            <form action="<?= BASE_URL ?>/admin/media/delete" method="POST" class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                                <input type="hidden" name="id" value="<?= $media['id'] ?>">
                                <?php if ($isUsed): ?>
                                    <input type="hidden" name="force_delete" value="1">
                                <?php endif; ?>
                                <button type="button"
                                        onclick="<?= $isUsed ? 'confirmForceDeleteMedia' : 'confirmDeleteMedia' ?>(this, <?= htmlspecialchars(json_encode($media['original_filename']), ENT_QUOTES, 'UTF-8') ?>)"
                                        class="bg-red-500/90 hover:bg-red-600 text-white rounded-full p-1.5 shadow-md backdrop-blur transition-transform hover:scale-110 cursor-pointer"
                                        title="<?= $isUsed ? 'Force delete in-use media (may break linked images)' : 'Delete unused media' ?>">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Uploader Badge for Admin -->
                        <?php if (!$isVendor): ?>
                            <div class="absolute bottom-2 left-2">
                                <?php if ($isVendorUpload): ?>
                                    <span class="inline-flex items-center gap-1 text-[9px] font-bold bg-indigo-600/90 text-white px-2 py-0.5 rounded-md backdrop-blur shadow-xs">
                                        🏪 <?= htmlspecialchars($media['store_name'] ?? $media['uploader_name'] ?? 'Vendor') ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[9px] font-bold bg-gray-900/80 text-white px-2 py-0.5 rounded-md backdrop-blur shadow-xs">
                                        🏢 In-House
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="p-3 bg-white border-t border-gray-100 flex-grow flex flex-col justify-between">
                        <div>
                            <p class="text-xs font-bold text-gray-900 truncate" title="<?= htmlspecialchars($media['original_filename']) ?>">
                                <?= htmlspecialchars($media['original_filename']) ?>
                            </p>
                            <p class="text-[10px] text-gray-400 mt-0.5 font-mono truncate" title="<?= htmlspecialchars($media['file_hash'] ?? '') ?>">
                                <?= !empty($media['file_size']) ? number_format($media['file_size'] / 1024, 1) . ' KB' : 'Media Asset' ?>
                            </p>
                        </div>

                        <!-- Usage Location Indicator -->
                        <div class="mt-2 pt-2 border-t border-gray-100">
                            <?php if ($isUsed): ?>
                                <button type="button" 
                                        onclick="showInUseAlert(<?= htmlspecialchars(json_encode($media['original_filename'])) ?>, <?= htmlspecialchars(json_encode($usagesList)) ?>)"
                                        class="w-full text-left flex items-center justify-between text-[10px] text-amber-800 bg-amber-50 hover:bg-amber-100/90 px-2 py-1 rounded-lg transition-colors cursor-pointer group/usg" 
                                        title="Used in: <?= htmlspecialchars($usageSummary) ?>. Click for full list.">
                                    <span class="truncate font-semibold">🔒 <?= htmlspecialchars($usageSummary) ?></span>
                                    <span class="text-[9px] font-black text-amber-600 group-hover/usg:translate-x-0.5 transition-transform shrink-0 ml-1">›</span>
                                </button>
                            <?php else: ?>
                                <div class="flex items-center justify-between text-[10px] text-emerald-700 bg-emerald-50/70 px-2 py-1 rounded-lg">
                                    <span class="font-semibold flex items-center gap-1">
                                        <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Ready to delete
                                    </span>
                                    <span class="text-[9px] text-emerald-600 font-bold uppercase tracking-wider">Unused</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center justify-between mt-2 pt-1 text-[10px] text-gray-400">
                            <span><?= date('M d, Y', strtotime($media['created_at'])) ?></span>
                            <div class="flex items-center gap-2">
                                <?php if ($this->hasPermission('media_manager', 'edit') && (int)$media['id'] < 1000000): ?>
                                    <button type="button" onclick="renameMedia(<?= (int)$media['id'] ?>, <?= htmlspecialchars(json_encode($media['original_filename']), ENT_QUOTES, 'UTF-8') ?>)" class="text-gray-500 hover:text-gray-900 font-bold cursor-pointer">Rename</button>
                                    <button type="button" onclick="toggleArchiveMedia(<?= (int)$media['id'] ?>, <?= empty($media['archived_at']) ? 'true' : 'false' ?>)" class="text-amber-600 hover:text-amber-800 font-bold cursor-pointer">
                                        <?= empty($media['archived_at']) ? 'Archive' : 'Restore' ?>
                                    </button>
                                <?php endif; ?>
                                <a href="<?= htmlspecialchars($mediaUrl) ?>" target="_blank" class="text-pink-600 hover:text-pink-700 font-bold" title="Open Full View">View &nearr;</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($hasMore)): ?>
        <div class="p-6 text-center border-t border-gray-100">
            <button type="button" id="btn-load-older" onclick="loadOlderMedia()" class="px-5 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold cursor-pointer">
                Load Older Images
            </button>
        </div>
        <?php endif; ?>

        <div id="no-filter-matches" class="p-12 text-center text-gray-400 hidden">
            <svg class="w-10 h-10 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="font-semibold text-gray-600 text-sm">No media files match this filter.</p>
            <button type="button" onclick="filterByUsage('all')" class="mt-2 text-xs font-bold text-pink-600 hover:underline">Show All Media</button>
        </div>
    <?php endif; ?>
</div>

<script>
function showInUseAlert(filename, usages) {
    usages = usages || [];
    const listHtml = usages.length > 0 
        ? usages.map(u => `
            <li class="flex items-start gap-2 py-1.5 border-b border-gray-100 last:border-0 text-left">
                <span class="text-amber-500 font-bold shrink-0 mt-0.5 text-xs">●</span>
                <span class="text-gray-800 font-semibold text-xs leading-relaxed break-words">${u}</span>
            </li>`).join('')
        : '<li class="text-xs text-gray-500 text-left">Active platform dependency detected.</li>';

    Swal.fire({
        title: 'Asset Cannot Be Deleted',
        html: `
            <div class="text-center mb-3">
                <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-2 shadow-xs">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-900 mb-1">
                    "${filename}"
                </p>
                <p class="text-xs text-gray-500">
                    This media asset is currently linked to active store catalog and CMS items.
                </p>
            </div>
            <div class="bg-amber-50/50 border border-amber-200/80 rounded-2xl p-3 text-xs max-h-48 overflow-y-auto mt-3">
                <p class="font-extrabold text-amber-900 uppercase tracking-wider text-[10px] mb-2 text-left">Active References (${usages.length}):</p>
                <ul class="space-y-0.5">${listHtml}</ul>
            </div>
            <div class="mt-4 p-2.5 bg-gray-50 rounded-xl border border-gray-100 text-[11px] text-gray-500 text-left flex items-start gap-2">
                <svg class="w-4 h-4 text-blue-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>To delete this asset, first remove or replace it in the items listed above. Once detached, it will become deletable.</span>
            </div>
        `,
        icon: null,
        confirmButtonText: 'Understood',
        confirmButtonColor: '#F25996',
        customClass: {
            popup: 'rounded-2xl shadow-2xl border border-gray-100 p-6',
            confirmButton: 'font-bold rounded-full px-6 py-2.5 text-xs tracking-wider uppercase shadow-xs cursor-pointer'
        }
    });
}

function confirmDeleteMedia(btn, filename) {
    Swal.fire({
        title: 'Delete Unused Asset?',
        html: `Are you sure you want to permanently delete <b>"${filename}"</b>?<br><br><span class="text-xs text-gray-500">This asset is not in use anywhere and will be permanently removed from storage.</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#f3f4f6',
        confirmButtonText: 'Yes, Delete Asset',
        cancelButtonText: '<span style="color: #6b7280; font-weight: bold;">Cancel</span>',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-2xl shadow-xl border border-gray-100',
            confirmButton: 'font-bold rounded-full px-6 py-2.5 text-xs tracking-wider uppercase shadow-xs cursor-pointer',
            cancelButton: 'font-bold rounded-full px-6 py-2.5 text-xs tracking-wider uppercase cursor-pointer'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            btn.closest('form').submit();
        }
    });
}

function confirmForceDeleteMedia(btn, filename) {
    Swal.fire({
        title: 'Force delete in-use asset?',
        text: `Permanently delete "${filename}"? The linked product, category, or page references will remain and may display broken images.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#f3f4f6',
        confirmButtonText: 'Force delete asset',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            btn.closest('form').submit();
        }
    });
}

function filterByUsage(type) {
    const cards = document.querySelectorAll('.media-card');
    const tabs = document.querySelectorAll('.usage-filter-btn');
    tabs.forEach(t => {
        if (t.dataset.type === type) {
            t.className = 'usage-filter-btn px-3 py-1 rounded-lg text-xs font-bold transition-all bg-gray-900 text-white shadow-xs cursor-pointer flex items-center gap-1';
        } else {
            const baseColor = t.dataset.type === 'used' ? 'text-amber-700 hover:bg-amber-50' : (t.dataset.type === 'unused' ? 'text-emerald-700 hover:bg-emerald-50' : 'text-gray-600 hover:bg-gray-200');
            t.className = `usage-filter-btn px-3 py-1 rounded-lg text-xs font-bold transition-all bg-transparent ${baseColor} cursor-pointer flex items-center gap-1`;
        }
    });

    let visibleCount = 0;
    cards.forEach(c => {
        const isUsed = c.dataset.inUse === '1';
        let show = true;
        if (type === 'used' && !isUsed) show = false;
        if (type === 'unused' && isUsed) show = false;
        c.style.display = show ? '' : 'none';
        if (show) visibleCount++;
    });

    const noMatchesEl = document.getElementById('no-filter-matches');
    if (noMatchesEl) {
        noMatchesEl.style.display = (visibleCount === 0 && cards.length > 0) ? 'block' : 'none';
    }
    updateMediaSelection();
}

function updateMediaSelection() {
    const checkboxes = Array.from(document.querySelectorAll('.media-select-checkbox'));
    const selected = checkboxes.filter((checkbox) => checkbox.checked);
    const visibleSelectable = checkboxes.filter((checkbox) =>
        !checkbox.disabled && checkbox.closest('.media-card').style.display !== 'none'
    );
    const selectedVisible = visibleSelectable.filter((checkbox) => checkbox.checked);
    const count = document.getElementById('bulk-selected-count');
    const deleteButton = document.getElementById('bulk-delete-media');
    const selectVisible = document.getElementById('select-visible-media');

    if (count) count.textContent = `${selected.length} selected`;
    if (deleteButton) deleteButton.disabled = selected.length === 0;
    if (selectVisible) {
        selectVisible.checked = visibleSelectable.length > 0 &&
            selectedVisible.length === visibleSelectable.length;
        selectVisible.indeterminate = selectedVisible.length > 0 &&
            selectedVisible.length < visibleSelectable.length;
    }
}

const selectVisibleMedia = document.getElementById('select-visible-media');
if (selectVisibleMedia) {
    selectVisibleMedia.addEventListener('change', () => {
        document.querySelectorAll('.media-select-checkbox').forEach((checkbox) => {
            if (checkbox.closest('.media-card').style.display !== 'none') {
                checkbox.checked = selectVisibleMedia.checked;
            }
        });
        updateMediaSelection();
    });
}

document.querySelectorAll('.media-select-checkbox').forEach((checkbox) => {
    checkbox.addEventListener('change', updateMediaSelection);
});
updateMediaSelection();

const bulkDeleteButton = document.getElementById('bulk-delete-media');
if (bulkDeleteButton) {
    bulkDeleteButton.addEventListener('click', async () => {
        const selected = Array.from(document.querySelectorAll('.media-select-checkbox:checked'));
        if (selected.length === 0) return;

        const inUseCount = selected.filter((checkbox) =>
            checkbox.closest('.media-card').dataset.inUse === '1'
        ).length;
        const confirmation = await Swal.fire({
            title: inUseCount > 0
                ? `Force delete ${selected.length} selected asset(s)?`
                : `Delete ${selected.length} selected asset(s)?`,
            text: inUseCount > 0
                ? `${inUseCount} selected asset(s) are in use. Their files will be deleted, but linked products or pages may show broken images. This cannot be undone.`
                : 'Selected assets will be permanently removed.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#f3f4f6',
            confirmButtonText: inUseCount > 0 ? 'Force delete selected' : 'Delete selected',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        });
        if (!confirmation.isConfirmed) return;

        const formData = new FormData();
        selected.forEach((checkbox) => formData.append('media_ids[]', checkbox.value));
        if (inUseCount > 0) formData.append('force_delete', '1');

        try {
            const response = await fetch('<?= BASE_URL ?>/admin/media/bulk-delete', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || `Request failed (${response.status}).`);
            }

            await Swal.fire({
                title: result.deleted > 0 ? 'Deletion complete' : 'No assets deleted',
                text: result.message,
                icon: result.deleted > 0 ? 'success' : 'info',
                confirmButtonColor: '#F25996'
            });
            window.location.reload();
        } catch (error) {
            await Swal.fire({
                title: 'Bulk deletion failed',
                text: error.message,
                icon: 'error',
                confirmButtonColor: '#F25996'
            });
        }
    });
}

async function refreshUsage(force = false) {
    const cloudEl = document.getElementById('cloudinary-usage-text');
    const liveEl = document.getElementById('live-storage-text');
    try {
        const res = await fetch(`<?= BASE_URL ?>/admin/media/usage?scope=<?= urlencode($currentScope) ?><?= !empty($currentVendorId) ? '&vendor_id=' . (int)$currentVendorId : '' ?>${force ? '&force=1' : ''}`);
        const data = await res.json();
        if (data.success && data.live && liveEl) {
            liveEl.textContent = `${data.live.count} active files · ${(data.live.size_bytes / 1048576).toFixed(2)} MB`;
        }
        if (data.success && data.cloudinary && cloudEl) {
            if (data.cloudinary.error) {
                cloudEl.textContent = data.cloudinary.error;
            } else {
                const mb = ((data.cloudinary.storage_bytes || 0) / 1048576).toFixed(2);
                cloudEl.textContent = `${mb} MB · Credits: ${data.cloudinary.credits_used ?? 0} / ${data.cloudinary.credits_limit ?? 0}`;
            }
        }
    } catch (e) {
        if (cloudEl) cloudEl.textContent = 'Unavailable';
    }
}

async function syncCloudinary() {
    const btn = document.getElementById('btnSyncCloudinary');
    if (!btn) return;
    btn.disabled = true;
    let totalInserted = 0;
    let totalUpdated = 0;
    let force = '1';
    try {
        while (true) {
            btn.textContent = `Syncing... (+${totalInserted})`;
            const fd = new FormData();
            fd.append('force', force);
            force = '0';
            const res = await fetch('<?= BASE_URL ?>/admin/media/sync', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Sync failed');
            totalInserted += data.inserted || 0;
            totalUpdated += data.updated || 0;
            if (!data.has_more) break;
        }
        await Swal.fire({
            title: 'Sync Complete',
            text: `Imported ${totalInserted} new image(s), updated ${totalUpdated} existing record(s).`,
            icon: 'success',
            confirmButtonColor: '#F25996'
        });
        window.location.reload();
    } catch (e) {
        await Swal.fire({ title: 'Sync Failed', text: e.message, icon: 'error', confirmButtonColor: '#F25996' });
    } finally {
        btn.disabled = false;
        btn.textContent = 'Sync Existing';
    }
}

async function renameMedia(id, currentName) {
    const { value: newName } = await Swal.fire({
        title: 'Rename Media',
        input: 'text',
        inputValue: currentName,
        showCancelButton: true,
        confirmButtonColor: '#F25996'
    });
    if (!newName || newName.trim() === '' || newName.trim() === currentName) return;
    const fd = new FormData();
    fd.append('id', id);
    fd.append('action', 'rename');
    fd.append('original_filename', newName.trim());
    const res = await fetch('<?= BASE_URL ?>/admin/media/update', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) window.location.reload();
    else Swal.fire({ title: 'Error', text: data.message || 'Rename failed', icon: 'error' });
}

async function toggleArchiveMedia(id, archive) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('action', archive ? 'archive' : 'restore');
    const res = await fetch('<?= BASE_URL ?>/admin/media/update', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) window.location.reload();
    else Swal.fire({ title: 'Error', text: data.message || 'Update failed', icon: 'error' });
}

let currentOffset = <?= count($mediaFiles) ?>;
async function loadOlderMedia() {
    const btn = document.getElementById('btn-load-older');
    if (!btn) return;
    btn.disabled = true;
    btn.textContent = 'Loading...';
    try {
        const url = `<?= BASE_URL ?>/admin/media?ajax=1&offset=${currentOffset}&scope=<?= urlencode($currentScope) ?><?= !empty($currentVendorId) ? '&vendor_id=' . (int)$currentVendorId : '' ?><?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?><?= !empty($showArchived) ? '&archived=1' : '' ?>`;
        const res = await fetch(url);
        const data = await res.json();
        if (!data.success || !Array.isArray(data.items) || data.items.length === 0) {
            btn.remove();
            return;
        }
        const grid = document.getElementById('media-grid');
        data.items.forEach((m) => {
            const card = document.createElement('div');
            card.className = 'media-card group relative bg-white border border-gray-200 rounded-xl overflow-hidden shadow-xs hover:shadow-md transition-all flex flex-col';
            card.dataset.inUse = m.is_used ? '1' : '0';
            const src = (m.cloudinary_url || '').startsWith('http') ? m.cloudinary_url : `<?= BASE_URL ?>/${m.cloudinary_url}`;
            card.innerHTML = `<div class="aspect-square bg-gray-100 relative overflow-hidden flex items-center justify-center"><img src="${src}" class="w-full h-full object-cover" loading="lazy"></div><div class="p-3 bg-white border-t border-gray-100"><p class="text-xs font-bold text-gray-900 truncate">${m.original_filename || ''}</p></div>`;
            grid.appendChild(card);
        });
        currentOffset += data.items.length;
        const showingEl = document.getElementById('showing-count');
        if (showingEl) showingEl.textContent = currentOffset;
        if (!data.has_more) btn.remove();
        else { btn.disabled = false; btn.textContent = 'Load Older Images'; }
    } catch (e) {
        btn.disabled = false;
        btn.textContent = 'Load Older Images';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    <?php if (!$isVendor): ?>refreshUsage(false);<?php endif; ?>
});
</script>
