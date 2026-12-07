<?php
namespace App\Controllers\Admin;

use Core\Controller;
use Core\Session;
use App\Models\User;
use App\Models\Role;

class StaffController extends Controller
{
    private $modules = [
        'Dashboard' => [
            'dashboard' => ['label' => 'Dashboard Overview', 'actions' => ['view']],
        ],
        'Buyers' => [
            'all_buyers' => ['label' => 'All Buyers', 'actions' => ['view', 'edit', 'delete']],
            'pending_buyers' => ['label' => 'Pending Buyers', 'actions' => ['view', 'edit', 'delete']],
        ],
        'Orders' => [
            'all_orders' => ['label' => 'All Orders', 'actions' => ['view', 'edit', 'delete']],
            'pending_payments' => ['label' => 'Pending Payments', 'actions' => ['view', 'edit']],
            'bill_modifications' => ['label' => 'Bill Modifications', 'actions' => ['view', 'create', 'edit']],
            'packing_videos' => ['label' => 'Packing Videos & Backup', 'actions' => ['view', 'edit']],
            'packing_slip_config' => ['label' => 'Packing Slip Config', 'actions' => ['view', 'edit']],
        ],
        'Reviews' => [
            'reviews' => ['label' => 'Reviews', 'actions' => ['view', 'edit', 'delete']],
        ],
        'Cancellations' => [
            'all_cancellations' => ['label' => 'All Cancellations', 'actions' => ['view', 'edit']],
            'refunds' => ['label' => 'Refunds', 'actions' => ['view', 'edit']],
            'cancellation_rules' => ['label' => 'Cancellation Rules', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'Catalog' => [
            'categories' => ['label' => 'Categories', 'actions' => ['view', 'create', 'edit', 'delete']],
            'subcategories' => ['label' => 'Sub Categories', 'actions' => ['view', 'create', 'edit', 'delete']],
            'attributes' => ['label' => 'Attributes', 'actions' => ['view', 'create', 'edit', 'delete']],
            'products' => ['label' => 'Products', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'Customize' => [
            'customize_categories' => ['label' => 'Category', 'actions' => ['view', 'create', 'edit', 'delete']],
            'customize_subcategories' => ['label' => 'Sub Category', 'actions' => ['view', 'create', 'edit', 'delete']],
            'customize_attributes' => ['label' => 'Attributes', 'actions' => ['view', 'create', 'edit', 'delete']],
            'customize_products' => ['label' => 'Products / Fabrics', 'actions' => ['view', 'create', 'edit', 'delete']],
            'fabric_customizations' => ['label' => 'Fabric Customization Rules', 'actions' => ['view', 'create', 'edit', 'delete']],
            'customization_labels' => ['label' => 'Customization Labels', 'actions' => ['view', 'create', 'edit', 'delete']],
            'custom_orders' => ['label' => 'Custom Orders', 'actions' => ['view', 'edit']],
        ],
        'Inventory' => [
            'inventory' => ['label' => 'Inventory Management', 'actions' => ['view', 'edit']],
        ],
        'Rules' => [
            'order_rules' => ['label' => 'Order Rules', 'actions' => ['view', 'create', 'edit', 'delete']],
            'fee_rules' => ['label' => 'Fee Rules', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'CMS Builder' => [
            'cms_builder' => ['label' => 'Layout Builder', 'actions' => ['view', 'edit', 'delete']],
            'cms_navbars' => ['label' => 'Navbars', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_topbars' => ['label' => 'Top Bars', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_hero_banners' => ['label' => 'Hero Banners', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_main_banners' => ['label' => 'Main Banners', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_product_carousels' => ['label' => 'Product Carousels', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_category_carousels' => ['label' => 'Category Carousels', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_categories_grid' => ['label' => 'Categories Grid', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_footers' => ['label' => 'Footers', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_about_us' => ['label' => 'About Us', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_size_charts' => ['label' => 'Size Charts', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_product_card' => ['label' => 'Product Card Settings', 'actions' => ['view', 'edit']],
            'cms_reviews' => ['label' => 'CMS Reviews', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_projects' => ['label' => 'Our Project', 'actions' => ['view', 'create', 'edit', 'delete']],
            'cms_reels' => ['label' => 'Reels Container', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'Staff' => [
            'staff_management' => ['label' => 'Staff Members', 'actions' => ['view', 'create', 'edit', 'delete']],
            'roles' => ['label' => 'Roles & Permissions', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'Media' => [
            'media_manager' => ['label' => 'Media Manager', 'actions' => ['view', 'create', 'delete']],
        ],
        'Settings' => [
            'settings' => ['label' => 'System & Backup Settings', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'Vendors' => [
            'vendor_analytics' => ['label' => 'Vendor Revenue Analytics', 'actions' => ['view', 'edit']],
            'all_vendors' => ['label' => 'All Vendors Directory', 'actions' => ['view', 'edit', 'delete']],
            'pending_vendors' => ['label' => 'Pending Vendor Approvals', 'actions' => ['view', 'edit']],
            'vendor_staff' => ['label' => 'Vendor Staff & Sub-Accounts', 'actions' => ['view', 'create', 'edit', 'delete']],
            'bulk_catalog' => ['label' => 'Bulk CSV Catalog Import', 'actions' => ['view', 'create', 'edit']],
            'volume_pricing' => ['label' => 'Volume Pricing Tier Matrix', 'actions' => ['view', 'create', 'edit', 'delete']],
        ],
        'Finance' => [
            'payments' => ['label' => 'Payments & Wallet', 'actions' => ['view', 'edit']],
            'withdrawals' => ['label' => 'Withdrawal Requests & Payouts', 'actions' => ['view', 'create', 'edit']],
            'commissions' => ['label' => 'Commission Settings', 'actions' => ['view', 'create', 'edit']],
            'transactions' => ['label' => 'Financial Ledger & Transactions', 'actions' => ['view']],
        ],
        'Support' => [
            'support' => ['label' => 'Support & Helpdesk', 'actions' => ['view', 'create', 'edit', 'delete']],
        ]
    ];

    public function __construct()
    {
        parent::__construct();
        $role = Session::get('user_role');
        if (!$role) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            Session::setFlash('error', 'Unauthorized access.');
            $this->redirect('/login');
        }
    }

    public function index()
    {
        $this->requirePermission('staff_management', 'view');
        $userModel = new User();
        $staff = $userModel->getStaff();

        $this->render('admin/staff/index', [
            'title' => 'Staff Management',
            'staff' => $staff
        ], 'admin');
    }

    public function create()
    {
        $this->requirePermission('staff_management', 'create');
        $roleModel = new Role();
        $roles = $roleModel->getAllRoles();

        $this->render('admin/staff/form', [
            'title' => 'Add Staff Member',
            'roles' => $roles,
            'modules' => $this->modules
        ], 'admin');
    }

    public function store()
    {
        $this->requirePermission('staff_management', 'create');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/staff');
        }

        $roleId = trim((string)($_POST['role_id'] ?? ''));
        $isCustom = ($roleId === 'custom');
        $status = $_POST['status'] ?? 'active';
        if (!in_array($status, ['active', 'deactivated', 'blocked'], true)) {
            $status = 'active';
        }
        
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'role' => 'staff', // Base role
            'role_id' => $isCustom ? null : (int)$roleId, // Custom RBAC role
            'status' => $status,
            'permissions' => $isCustom ? $this->sanitizePermissions($_POST['permissions'] ?? []) : null
        ];

        // Validation
        if (empty($data['name']) || empty($data['email']) || empty($data['password']) || $roleId === '') {
            Session::setFlash('error', 'Name, email, password, and Role are required.');
            $this->redirect('/admin/staff/create');
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('error', 'Please enter a valid email address.');
            $this->redirect('/admin/staff/create');
        }

        if ($data['phone'] !== '' && !preg_match('/^[0-9]{10}$/', $data['phone'])) {
            Session::setFlash('error', 'Phone number must be exactly 10 digits.');
            $this->redirect('/admin/staff/create');
        }

        if (!$isCustom) {
            $roleModel = new Role();
            if ((int)$roleId <= 0 || !$roleModel->findById((int)$roleId)) {
                Session::setFlash('error', 'Selected role does not exist.');
                $this->redirect('/admin/staff/create');
            }
        }

        $userModel = new User();
        
        // Check if email exists
        if ($userModel->findByEmail($data['email'])) {
            Session::setFlash('error', 'Email already exists.');
            $this->redirect('/admin/staff/create');
        }

        try {
            $userModel->create($data);
            Session::setFlash('success', 'Staff member added successfully.');
            $this->redirect('/admin/staff');
        } catch (\Exception $e) {
            Session::setFlash('error', 'Failed to add staff: ' . $e->getMessage());
            $this->redirect('/admin/staff/create');
        }
    }

    public function edit()
    {
        $this->requirePermission('staff_management', 'edit');
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->redirect('/admin/staff');
        }

        $userModel = new User();
        $staff = $userModel->findById($id);

        if (!$staff || !in_array($staff['role'], ['manager', 'staff'])) {
            Session::setFlash('error', 'Staff member not found.');
            $this->redirect('/admin/staff');
        }

        $roleModel = new Role();
        $roles = $roleModel->getAllRoles();

        // Ensure permissions are decoded if they are string
        if (!empty($staff['permissions']) && is_string($staff['permissions'])) {
            $staff['permissions'] = json_decode($staff['permissions'], true);
        }

        $this->render('admin/staff/form', [
            'title' => 'Edit Staff Member',
            'staff' => $staff,
            'roles' => $roles,
            'modules' => $this->modules
        ], 'admin');
    }

    public function update()
    {
        $this->requirePermission('staff_management', 'edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/staff');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('/admin/staff');
        }

        $userModel = new User();
        $targetUser = $userModel->findById($id);
        if (!$targetUser || !in_array($targetUser['role'], ['manager', 'staff'], true)) {
            Session::setFlash('error', 'Staff member not found.');
            $this->redirect('/admin/staff');
        }

        $roleId = trim((string)($_POST['role_id'] ?? ''));
        $isCustom = ($roleId === 'custom');
        $status = $_POST['status'] ?? 'active';
        if (!in_array($status, ['active', 'deactivated', 'blocked'], true)) {
            $status = $targetUser['status'] ?? 'active';
        }
        if ($id === (int)Session::get('user_id') && $status !== 'active') {
            Session::setFlash('error', 'You cannot deactivate or block your own account.');
            $this->redirect('/admin/staff/edit?id=' . $id);
        }

        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'role' => 'staff',
            'role_id' => $isCustom ? null : (int)$roleId,
            'status' => $status,
            'permissions' => $isCustom ? $this->sanitizePermissions($_POST['permissions'] ?? []) : null
        ];

        if (empty($data['name']) || empty($data['email']) || $roleId === '') {
            Session::setFlash('error', 'Name, email, and Role are required.');
            $this->redirect('/admin/staff/edit?id=' . $id);
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('error', 'Please enter a valid email address.');
            $this->redirect('/admin/staff/edit?id=' . $id);
        }

        if ($data['phone'] !== '' && !preg_match('/^[0-9]{10}$/', $data['phone'])) {
            Session::setFlash('error', 'Phone number must be exactly 10 digits.');
            $this->redirect('/admin/staff/edit?id=' . $id);
        }

        if (!$isCustom) {
            $roleModel = new Role();
            if ((int)$roleId <= 0 || !$roleModel->findById((int)$roleId)) {
                Session::setFlash('error', 'Selected role does not exist.');
                $this->redirect('/admin/staff/edit?id=' . $id);
            }
        }
        
        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        }

        // Check if another user has this email
        $existing = $userModel->findByEmail($data['email']);
        if ($existing && (int)$existing['id'] !== $id) {
            Session::setFlash('error', 'Email already in use by another user.');
            $this->redirect('/admin/staff/edit?id=' . $id);
        }

        try {
            $userModel->updateStaff($id, $data);
            Session::setFlash('success', 'Staff member updated successfully.');
            $this->redirect('/admin/staff');
        } catch (\Exception $e) {
            Session::setFlash('error', 'Failed to update staff: ' . $e->getMessage());
            $this->redirect('/admin/staff/edit?id=' . $id);
        }
    }

    public function delete()
    {
        $this->requirePermission('staff_management', 'delete');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/staff');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('/admin/staff');
        }
        
        if ($id === (int)Session::get('user_id')) {
            Session::setFlash('error', 'You cannot delete yourself.');
            $this->redirect('/admin/staff');
        }

        $userModel = new User();
        $targetUser = $userModel->findById($id);
        if (!$targetUser || !in_array($targetUser['role'], ['manager', 'staff'], true)) {
            Session::setFlash('error', 'Staff member not found.');
            $this->redirect('/admin/staff');
        }

        try {
            $userModel->deleteUser($id);
            Session::setFlash('success', 'Staff member deleted successfully.');
        } catch (\Exception $e) {
            Session::setFlash('error', 'Failed to delete staff member.');
        }

        $this->redirect('/admin/staff');
    }

    public function toggleStatus()
    {
        $this->requirePermission('staff_management', 'edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Invalid request method.'], 405);
        }

        try {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);
            $id = (int)($data['id'] ?? $_POST['id'] ?? 0);
            $status = $data['status'] ?? $_POST['status'] ?? null;

            if ($id <= 0 || !in_array($status, ['active', 'deactivated', 'blocked'], true)) {
                if (ob_get_length()) ob_clean();
                $this->json(['success' => false, 'message' => 'Invalid input'], 400);
            }

            if ($id === (int)Session::get('user_id')) {
                if (ob_get_length()) ob_clean();
                $this->json(['success' => false, 'message' => 'You cannot change your own status.'], 400);
            }

            $userModel = new User();
            $targetUser = $userModel->findById($id);
            if (!$targetUser || !in_array($targetUser['role'], ['staff', 'manager'], true)) {
                if (ob_get_length()) ob_clean();
                $this->json(['success' => false, 'message' => 'Staff member not found.'], 404);
            }

            $db = \Core\Database::getInstance();
            $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ? AND role IN ('staff','manager')");
            $stmt->execute([$status, $id]);

            if (ob_get_length()) ob_clean();
            $this->json(['success' => true, 'status' => $status]);
        } catch (\Throwable $e) {
            if (ob_get_length()) ob_clean();
            $this->json(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    // --- RBAC Role Management ---

    public function roles()
    {
        $this->requirePermission('roles', 'view');
        $roleModel = new Role();
        $roles = $roleModel->getAllRoles();
        
        $this->render('admin/staff/role_assign', [
            'title' => 'Role Assign',
            'roles' => $roles,
            'modules' => $this->modules
        ], 'admin');
    }

    public function storeRole()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/staff/roles');
        }

        $roleId = !empty($_POST['role_id']) ? (int)$_POST['role_id'] : null;
        if ($roleId) {
            $this->requirePermission('roles', 'edit');
        } else {
            $this->requirePermission('roles', 'create');
        }
        
        $roleName = trim($_POST['role_name'] ?? '');
        $permissions = $this->sanitizePermissions($_POST['permissions'] ?? []);
        
        if (empty($roleName)) {
            Session::setFlash('error', 'Role name is required.');
            $this->redirect('/admin/staff/roles');
            return;
        }

        $roleModel = new Role();
        if ($roleId && !$roleModel->findById($roleId)) {
            Session::setFlash('error', 'Role not found.');
            $this->redirect('/admin/staff/roles');
            return;
        }

        // Prevent duplicate role name (case-insensitive check)
        $existing = $roleModel->findByName($roleName, $roleId);
        if ($existing) {
            Session::setFlash('error', "A role named '" . htmlspecialchars($roleName) . "' already exists. Please choose a different role name.");
            $this->redirect('/admin/staff/roles');
            return;
        }

        // Prevent reserved system roles
        $reservedRoles = ['super_admin', 'super admin', 'superadmin'];
        if (in_array(strtolower($roleName), $reservedRoles)) {
            Session::setFlash('error', "The role name '" . htmlspecialchars($roleName) . "' is reserved for system administration.");
            $this->redirect('/admin/staff/roles');
            return;
        }
        try {
            if ($roleId) {
                $roleModel->update($roleId, [
                    'name' => $roleName,
                    'permissions' => $permissions
                ]);
                Session::setFlash('success', 'Role updated successfully.');
            } else {
                $roleModel->create([
                    'name' => $roleName,
                    'permissions' => $permissions
                ]);
                Session::setFlash('success', 'Role created successfully.');
            }
        } catch (\Exception $e) {
            Session::setFlash('error', 'Failed to save role: ' . $e->getMessage());
        }

        $this->redirect('/admin/staff/roles');
    }

    public function deleteRole()
    {
        $this->requirePermission('roles', 'delete');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/staff/roles');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('/admin/staff/roles');
        }

        $roleModel = new Role();
        try {
            $roleModel->deleteRole($id);
            Session::setFlash('success', 'Role deleted successfully.');
        } catch (\Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }

        $this->redirect('/admin/staff/roles');
    }

    /**
     * Sanitize and format permissions against all known modules
     */
    private function sanitizePermissions($submittedPermissions)
    {
        $sanitized = [];
        if (!is_array($submittedPermissions)) {
            $submittedPermissions = [];
        }
        foreach ($this->modules as $group => $subModules) {
            foreach ($subModules as $key => $details) {
                if (isset($submittedPermissions[$key]) && is_array($submittedPermissions[$key])) {
                    $actions = [];
                    foreach ($details['actions'] as $act) {
                        if (!empty($submittedPermissions[$key][$act])) {
                            $actions[$act] = '1';
                        }
                    }
                    $sanitized[$key] = $actions;
                } else {
                    $sanitized[$key] = [];
                }
            }
        }

        return $sanitized;
    }
}
