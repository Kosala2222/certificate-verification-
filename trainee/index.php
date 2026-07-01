<?php
$page_title = "My Dashboard";
require_once __DIR__ . '/includes/header.php';
require_trainee_login();

$trainee_id = $_SESSION['trainee_id'];

// Fetch trainee details
try {
    $stmt = $pdo->prepare("SELECT * FROM trainees WHERE id = ?");
    $stmt->execute([$trainee_id]);
    $trainee = $stmt->fetch();
    
    // Fetch certificates
    $cert_stmt = $pdo->prepare("SELECT * FROM certificates WHERE trainee_id = ? ORDER BY date_of_issue DESC");
    $cert_stmt->execute([$trainee_id]);
    $certificates = $cert_stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Trainee dashboard error: " . $e->getMessage());
    $certificates = [];
}
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900">Welcome, <?php echo escape($trainee['full_name']); ?></h2>
    <p class="text-gray-500 mt-1">View your training profile and manage your certificates.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Profile Card -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-slate-50 px-6 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-charcoal-800 flex items-center gap-2">
                    <i class="bi bi-person-vcard text-primary-600"></i> Personal Details
                </h3>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Full Name</span>
                    <span class="text-sm font-medium text-gray-900"><?php echo escape($trainee['full_name']); ?></span>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">NIC Number</span>
                    <span class="text-sm font-medium text-gray-900"><?php echo !empty($trainee['nic']) ? escape($trainee['nic']) : '-'; ?></span>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Passport Number</span>
                    <span class="text-sm font-medium text-gray-900"><?php echo !empty($trainee['passport']) ? escape($trainee['passport']) : '-'; ?></span>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Email Address</span>
                    <span class="text-sm font-medium text-gray-900"><?php echo !empty($trainee['email']) ? escape($trainee['email']) : '-'; ?></span>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Phone Number</span>
                    <span class="text-sm font-medium text-gray-900"><?php echo !empty($trainee['phone']) ? escape($trainee['phone']) : '-'; ?></span>
                </div>
                
                <div class="pt-4 mt-2 border-t border-gray-100">
                    <a href="change_password.php" class="text-sm font-medium text-primary-600 hover:text-primary-700 flex items-center gap-2 transition-colors">
                        <i class="bi bi-key-fill"></i> Change Password
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Certificates List -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-slate-50 px-6 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-charcoal-800 flex items-center gap-2">
                    <i class="bi bi-patch-check-fill text-primary-600"></i> My Certificates
                </h3>
            </div>
            <div class="p-0">
                <?php if (empty($certificates)): ?>
                    <div class="p-8 text-center text-gray-500">
                        <i class="bi bi-inbox text-4xl mb-3 text-gray-300"></i>
                        <p>No certificates found in your profile.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Certificate ID</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Program</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Valid Until</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($certificates as $cert): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-charcoal-800">
                                            <?php echo escape($cert['certificate_number']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            <div class="max-w-xs truncate" title="<?php echo escape($cert['training_program_name']); ?>">
                                                <?php echo escape($cert['training_program_name']); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            <?php echo date('M d, Y', strtotime($cert['valid_until'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($cert['certificate_status'] === 'Valid'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    Valid
                                                </span>
                                            <?php elseif ($cert['certificate_status'] === 'Expired'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                    Expired
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                    <?php echo escape($cert['certificate_status']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="../public/verify.php?cert_no=<?php echo urlencode($cert['certificate_number']); ?>" target="_blank" class="text-primary-600 hover:text-primary-900 bg-primary-50 px-3 py-1 rounded transition-colors inline-flex items-center gap-1">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
