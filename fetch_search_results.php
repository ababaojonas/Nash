<?php
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$now = date('Y-m-d H:i:s');

/**
 * LOGIC:
 * 1. Select all bikes.
 * 2. Check for active rentals at the current time to determine availability.
 * 3. Include maintenance_notes (assuming the column name in your 'bikes' table).
 */
$sql = "SELECT b.*, 
        (SELECT status FROM rentals r 
         WHERE r.bike_id = b.id 
         AND ? BETWEEN r.start_date AND r.end_date 
         AND r.status IN ('active', 'reserved') 
         LIMIT 1) as current_rental_status
        FROM bikes b WHERE 1=1";

$params = [$now];
$types = "s";

if ($search !== '') {
    $sql .= " AND (b.brand LIKE ? OR b.model_name LIKE ? OR b.plate_number LIKE ? OR b.category LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= "ssss";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $full_name = strtoupper($row['brand'] . " " . $row['model_name']);
        
        $maintenance_reason = "";
        
        // Determine status string and badge colors
        if ($row['status'] === 'maintenance') {
            $display_status = 'Maintenance';
            $badge_class = 'bg-secondary';
            // Extract maintenance note if it exists
            $maintenance_reason = !empty($row['maintenance_notes']) ? htmlspecialchars($row['maintenance_notes']) : 'Reason not specified';
        } elseif ($row['status'] === 'rented' || !empty($row['current_rental_status'])) {
            $display_status = 'Rented/Busy';
            $badge_class = 'bg-danger';
        } else {
            $display_status = 'Available';
            $badge_class = 'bg-success';
        }
        ?>
        <tr>
            <td class="ps-4">
                <div class="text-white mb-1" style="font-weight:700; font-size: 0.95rem; letter-spacing: 0.5px;">
                    <?= htmlspecialchars($full_name) ?>
                </div>
                <span class="badge bg-dark border border-secondary text-secondary" style="font-size: 0.65rem; font-family: 'Orbitron';">
                    <i class="fa fa-id-card me-1 text-danger"></i><?= htmlspecialchars($row['plate_number']) ?>
                </span>
            </td>

            <td>
                <span class="badge bg-outline-secondary text-uppercase" style="font-size: 0.7rem; border: 1px solid #444;">
                    <?= htmlspecialchars($row['category']) ?>
                </span>
            </td>

            <td>
                <span class="badge <?= $badge_class ?> text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                    <?= $display_status ?>
                </span>
                <?php if ($display_status === 'Maintenance'): ?>
                    <div style="font-size: 0.6rem; color: #ffbb00; font-style: italic; margin-top: 4px; text-transform: uppercase;">
                        <i class="fa fa-wrench me-1"></i><?= $maintenance_reason ?>
                    </div>
                <?php endif; ?>
            </td>

            <td>
                <div class="fw-bold text-danger" style="font-family: 'Orbitron';">
                    <span class="currency-safe">&#8369;<?= number_format($row['rental_rate'], 2) ?></span>
                </div>
                <div style="font-size: 0.6rem; color: #666; text-transform: uppercase;">Per Day</div>
            </td>

            <td class="text-center">
                <?php if ($display_status === 'Available'): ?>
                    <button type="button"
                            class="btn btn-rent btn-sm js-rent-btn"
                            data-id="<?= (int)$row['id'] ?>"
                            data-name="<?= htmlspecialchars($full_name) ?>"
                            data-rate="<?= htmlspecialchars($row['rental_rate']) ?>"
                            onclick='openRentModal(<?= (int)$row['id'] ?>, <?= json_encode($full_name) ?>, <?= json_encode((string)$row['rental_rate']) ?>)'>
                        <i class="fa fa-key me-1"></i> RENT
                    </button>
                <?php else: ?>
                    <button class="btn btn-dark btn-sm text-secondary" disabled style="font-size: 0.7rem; cursor: not-allowed;">
                        UNAVAILABLE
                    </button>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }
} else {
    echo "<tr><td colspan='5' class='text-center py-5'><i class='fa fa-motorcycle-slash d-block mb-3 opacity-25' style='font-size: 3.5rem; color: #666;'></i><div class='text-muted'>No units matching your search.</div></td></tr>";
}
$stmt->close();
$conn->close();
?>







