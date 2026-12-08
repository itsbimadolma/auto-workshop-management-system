<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';
requireCustomer();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get current profile
$stmt = $conn->prepare("
    SELECT c.*, u.email, u.profile_photo 
    FROM customers c 
    JOIN users u ON c.user_id = u.id 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$profile = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    try {
        $conn->beginTransaction();
        
        // Update basic info
        $conn->prepare("UPDATE customers SET full_name=?, phone=?, address=? WHERE user_id=?")
             ->execute([$name, $phone, $address, $user_id]);
             
        $conn->prepare("UPDATE users SET full_name=? WHERE id=?")
             ->execute([$name, $user_id]);
             
        $_SESSION['full_name'] = $name;

        // Handle Photo Upload
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['profile_photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                $dest = '../uploads/' . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $dest)) {
                    // delete old photo if exists
                    if ($profile['profile_photo'] && file_exists('../uploads/' . $profile['profile_photo'])) {
                        unlink('../uploads/' . $profile['profile_photo']);
                    }
                    $conn->prepare("UPDATE users SET profile_photo=? WHERE id=?")->execute([$new_filename, $user_id]);
                    $_SESSION['profile_photo'] = $new_filename;
                    $profile['profile_photo'] = $new_filename;
                }
            } else {
                $error = "Invalid image format. Only JPG, PNG and WebP allowed.";
            }
        }

        // Handle Password Change
        if (!empty($current_password) && !empty($new_password)) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $hash = $stmt->fetchColumn();
            
            if (password_verify($current_password, $hash)) {
                if (strlen($new_password) >= 6) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $conn->prepare("UPDATE users SET password=? WHERE id=?")->execute([$new_hash, $user_id]);
                } else {
                    $error = "New password must be at least 6 characters.";
                }
            } else {
                $error = "Current password is incorrect.";
            }
        }
        
        $conn->commit();
        if (!$error) {
            $success = "Profile updated successfully!";
            // refresh data
            $stmt->execute([$user_id]);
            $profile = $stmt->fetch();
        }
        
    } catch(Exception $e) {
        $conn->rollBack();
        $error = "Error updating profile: " . $e->getMessage();
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header mb-4">
    <h2>My Profile</h2>
    <p>Manage your account details and security</p>
</div>

<?php if($success): ?>
    <div class="alert alert-success alert-auto"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if($error): ?>
    <div class="alert alert-error alert-auto"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="card" style="max-width: 800px;">
    <form action="" method="POST" enctype="multipart/form-data" data-validate>
        
        <div class="photo-upload-box">
            <div class="photo-preview" id="photoPreview">
                <?php if($profile['profile_photo']): ?>
                    <img src="../uploads/<?php echo $profile['profile_photo']; ?>" alt="Profile">
                <?php else: ?>
                    <?php echo strtoupper(substr($profile['full_name'], 0, 1)); ?>
                <?php endif; ?>
            </div>
            <div>
                <h4 style="margin-bottom:0.25rem;">Profile Photo</h4>
                <p style="font-size:0.8rem; color:var(--text-muted); margin-bottom:0.75rem;">JPG, PNG or WebP, max 2MB</p>
                <input type="file" name="profile_photo" id="profile_photo" accept="image/*" style="font-size:0.8rem;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($profile['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Email Address (Read Only)</label>
                <input type="email" class="form-control" value="<?php echo htmlspecialchars($profile['email']); ?>" disabled style="background:rgba(0,0,0,0.03);">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($profile['phone']); ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($profile['address']); ?>" required>
            </div>
        </div>

        <hr style="border:0; border-top:1px solid var(--border-color); margin: 2rem 0;">
        <h3 style="font-size:1.1rem; margin-bottom:1.5rem;">Change Password <span style="font-size:0.8rem; color:var(--text-muted); font-weight:normal;">(Leave blank to keep current)</span></h3>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control" placeholder="••••••••">
            </div>
            
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="••••••••">
            </div>
        </div>
        
        <div class="mt-4">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
