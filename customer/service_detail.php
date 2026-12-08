<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireCustomer();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$service_id = $_GET['id'];
$customer_id = $_SESSION['user_id'];

// Fetch service details ensuring it belongs to this customer
$stmt = $conn->prepare("
    SELECT s.*, v.name as vehicle_name, v.brand, v.model, v.reg_number 
    FROM services s
    JOIN vehicles v ON s.vehicle_id = v.id
    JOIN customers c ON v.customer_id = c.id
    WHERE s.id = ? AND c.user_id = ?
");
$stmt->execute([$service_id, $customer_id]);
$service = $stmt->fetch();

if (!$service) {
    header("Location: dashboard.php");
    exit();
}

// Fetch Service History Logs
$log_stmt = $conn->prepare("SELECT * FROM service_history WHERE service_id = ? ORDER BY created_at DESC");
$log_stmt->execute([$service_id]);
$logs = $log_stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2>Service Details <span style="color:var(--text-muted); font-size:1.2rem;">#<?php echo str_pad($service_id, 4, '0', STR_PAD_LEFT); ?></span></h2>
        <p>Complete repair history and details for your vehicle.</p>
    </div>
    <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</div>

<div class="dashboard-grid" style="grid-template-columns: 1fr 350px;">
    
    <!-- Main Details -->
    <div>
        <div class="card mb-4">
            <h3 style="font-size:1.1rem; border-bottom:1px solid var(--border-color); padding-bottom:1rem; margin-bottom:1.5rem;">
                <i class="fas fa-car" style="color:var(--primary); margin-right:0.5rem;"></i> Vehicle Information
            </h3>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <p style="font-size:0.8rem; color:var(--text-muted); margin:0;">Vehicle</p>
                    <p style="font-weight:600;"><?php echo htmlspecialchars($service['vehicle_name']); ?> (<?php echo htmlspecialchars($service['brand'] . ' ' . $service['model']); ?>)</p>
                </div>
                <div>
                    <p style="font-size:0.8rem; color:var(--text-muted); margin:0;">Registration</p>
                    <p style="font-weight:600;"><?php echo htmlspecialchars($service['reg_number']); ?></p>
                </div>
                <div>
                    <p style="font-size:0.8rem; color:var(--text-muted); margin:0;">Start Date</p>
                    <p style="font-weight:600;"><?php echo $service['start_date'] ? date('M d, Y', strtotime($service['start_date'])) : 'Not Started'; ?></p>
                </div>
                <div>
                    <p style="font-size:0.8rem; color:var(--text-muted); margin:0;">Expected Completion</p>
                    <p style="font-weight:600;"><?php echo $service['expected_completion'] ? date('M d, Y', strtotime($service['expected_completion'])) : 'TBD'; ?></p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h3 style="font-size:1.1rem; border-bottom:1px solid var(--border-color); padding-bottom:1rem; margin-bottom:1.5rem;">
                <i class="fas fa-clipboard-list" style="color:var(--primary); margin-right:0.5rem;"></i> Mechanic Remarks
            </h3>
            <?php if($service['service_notes']): ?>
                <div style="background:rgba(37,99,235,0.03); border-left:4px solid var(--primary); padding:1rem; border-radius:var(--radius-sm);">
                    <p style="margin:0; font-size:0.95rem; line-height:1.6;"><?php echo nl2br(htmlspecialchars($service['service_notes'])); ?></p>
                </div>
            <?php else: ?>
                <p style="color:var(--text-muted); font-size:0.9rem;">No remarks have been added yet.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Timeline Sidebar -->
    <div>
        <div class="card" style="position:sticky; top:100px;">
            <h3 style="font-size:1.1rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center;">
                Service Status
                <span class="badge <?php 
                    echo match($service['status']) {
                        'Pending' => 'badge-pending',
                        'Under Inspection' => 'badge-inspection',
                        'In Progress' => 'badge-progress',
                        'Waiting for Parts' => 'badge-pending',
                        'Completed', 'Delivered' => 'badge-completed',
                        default => 'badge-pending'
                    };
                ?>"><?php echo $service['status']; ?></span>
            </h3>
            
            <div style="position:relative; padding-left:1.5rem; margin-top:2rem;">
                <!-- Timeline Line -->
                <div style="position:absolute; left:5px; top:0; bottom:0; width:2px; background:var(--border-color);"></div>
                
                <?php if(empty($logs)): ?>
                    <p style="color:var(--text-muted); font-size:0.85rem;">No updates yet.</p>
                <?php else: ?>
                    <?php foreach($logs as $index => $log): ?>
                        <div style="position:relative; margin-bottom:1.5rem;">
                            <!-- Timeline Dot -->
                            <div style="position:absolute; left:-1.5rem; top:0.25rem; width:12px; height:12px; border-radius:50%; background:<?php echo $index === 0 ? 'var(--primary)' : 'var(--text-muted)'; ?>; border:2px solid var(--bg-card); transform:translateX(-1px);"></div>
                            
                            <p style="font-size:0.75rem; color:var(--text-muted); margin:0 0 0.25rem 0;"><?php echo date('M d, Y • h:i A', strtotime($log['created_at'])); ?></p>
                            <p style="font-size:0.9rem; font-weight:600; margin:0 0 0.25rem 0; color:var(--text-primary);"><?php echo htmlspecialchars($log['status']); ?></p>
                            <?php if($log['log_message']): ?>
                                <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;"><?php echo htmlspecialchars($log['log_message']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
</div>

<?php require_once '../includes/footer.php'; ?>
