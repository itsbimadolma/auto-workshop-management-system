<?php
require_once '../config/database.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Invoice ID");
}

$invoice_id = $_GET['id'];

// Fetch invoice with full context
$stmt = $conn->prepare("
    SELECT i.*, 
           s.start_date, s.expected_completion, s.service_notes,
           v.name as vehicle_name, v.brand, v.model, v.reg_number, v.mileage,
           c.full_name, c.email, c.phone, c.address
    FROM invoices i
    JOIN services s ON i.service_id = s.id
    JOIN vehicles v ON s.vehicle_id = v.id
    JOIN customers c ON v.customer_id = c.id
    WHERE i.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found");
}

$inv_num = $invoice['invoice_number'] ?? 'INV-' . date('Y', strtotime($invoice['created_at'])) . '-' . str_pad($invoice['id'], 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?php echo $inv_num; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background: #e2e8f0; padding: 2rem;">

    <div class="no-print" style="max-width: 800px; margin: 0 auto 1.5rem; display: flex; justify-content: space-between;">
        <a href="invoices.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Invoices</a>
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print / Save PDF</button>
    </div>

    <div class="invoice-print">
        
        <div class="invoice-header">
            <div class="invoice-company">
                <h1>Auto<span>Workshop</span></h1>
                <p>123 Service Road, Auto City</p>
                <p>Phone: (555) 123-4567</p>
                <p>Email: contact@autoworkshop.com</p>
            </div>
            <div class="invoice-number">
                <h2>INVOICE</h2>
                <p style="font-size: 1.1rem; font-weight: 700; color: var(--text-primary);"><?php echo $inv_num; ?></p>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">Date: <?php echo date('M d, Y', strtotime($invoice['created_at'])); ?></p>
                
                <div style="margin-top: 1rem; display: inline-block; padding: 0.25rem 1rem; border-radius: 999px; font-weight: 700; font-size: 0.8rem;
                    <?php 
                        if($invoice['payment_status'] == 'Paid') echo 'background: rgba(16,185,129,0.1); color: #10B981;';
                        elseif($invoice['payment_status'] == 'Partial') echo 'background: rgba(59,130,246,0.1); color: #3B82F6;';
                        else echo 'background: rgba(239,68,68,0.1); color: #EF4444;';
                    ?>
                ">
                    Status: <?php echo strtoupper($invoice['payment_status']); ?>
                </div>
            </div>
        </div>

        <div class="invoice-meta">
            <div>
                <h4 style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem;">Billed To:</h4>
                <p style="font-weight: 700; font-size: 1.1rem; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($invoice['full_name']); ?></p>
                <p style="font-size: 0.9rem; color: var(--text-secondary);"><?php echo htmlspecialchars($invoice['address']); ?></p>
                <p style="font-size: 0.9rem; color: var(--text-secondary);"><?php echo htmlspecialchars($invoice['phone']); ?></p>
                <p style="font-size: 0.9rem; color: var(--text-secondary);"><?php echo htmlspecialchars($invoice['email']); ?></p>
            </div>
            <div style="text-align: right;">
                <h4 style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem;">Vehicle Information:</h4>
                <p style="font-weight: 700; font-size: 1rem; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($invoice['brand'] . ' ' . $invoice['model']); ?></p>
                <p style="font-size: 0.9rem; color: var(--text-secondary);">Reg No: <?php echo htmlspecialchars($invoice['reg_number']); ?></p>
                <p style="font-size: 0.9rem; color: var(--text-secondary);">Mileage: <?php echo htmlspecialchars($invoice['mileage']); ?> km</p>
                <p style="font-size: 0.9rem; color: var(--text-secondary);">Service Start: <?php echo date('M d, Y', strtotime($invoice['start_date'])); ?></p>
            </div>
        </div>

        <table class="table invoice-table" style="margin-top: 2rem;">
            <thead>
                <tr>
                    <th style="width: 60%;">Description</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 1.25rem 1rem;">
                        <p style="font-weight: 600; margin: 0 0 0.25rem 0;">Labor & Services</p>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0;">General servicing, inspection, and mechanic labor charges.</p>
                    </td>
                    <td style="text-align: right; font-weight: 500;">Rs. <?php echo number_format($invoice['labor_charges'], 2); ?></td>
                </tr>
                <tr>
                    <td style="padding: 1.25rem 1rem;">
                        <p style="font-weight: 600; margin: 0 0 0.25rem 0;">Spare Parts & Materials</p>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0;">Cost of parts replaced or fluids topped up during service.</p>
                    </td>
                    <td style="text-align: right; font-weight: 500;">Rs. <?php echo number_format($invoice['parts_cost'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div style="display: flex; justify-content: flex-end;">
            <div style="width: 300px;" class="invoice-total-box">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">
                    <span>Subtotal:</span>
                    <span>Rs. <?php echo number_format($invoice['labor_charges'] + $invoice['parts_cost'], 2); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">
                    <span>Tax:</span>
                    <span>Rs. <?php echo number_format($invoice['tax'], 2); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                    <span style="font-weight: 700;">Total Amount:</span>
                    <span class="grand-total">Rs. <?php echo number_format($invoice['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>
        
        <?php if($invoice['service_notes']): ?>
            <div style="margin-top: 3rem; padding-top: 2rem; border-top: 1px dashed var(--border-color);">
                <h4 style="font-size: 0.9rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem;">Mechanic Notes</h4>
                <p style="font-size: 0.9rem; line-height: 1.6; color: var(--text-secondary);"><?php echo nl2br(htmlspecialchars($invoice['service_notes'])); ?></p>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 3rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
            <p>Thank you for choosing Auto Workshop! Please pay within 7 days.</p>
            <p>For any queries, contact us at contact@autoworkshop.com.</p>
        </div>

    </div>

</body>
</html>
