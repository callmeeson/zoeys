<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'])) {
    http_response_code(403);
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

/* --- Backend Validation & Error Handling --- */
function validate_input($data, string $type = 'string') {
    $data = trim((string)$data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    if ($type === 'int' && !filter_var($data, FILTER_VALIDATE_INT)) {
        throw new Exception('Invalid integer input.');
    }
    if ($type === 'float' && !filter_var($data, FILTER_VALIDATE_FLOAT)) {
        throw new Exception('Invalid numeric input.');
    }
    if ($type === 'date' && !strtotime($data)) {
        throw new Exception('Invalid date format.');
    }
    return $data;
}

try {
    $data = $_POST;

    /* REQUIRED FIELDS */
    $required = [
        'table_id',
        'reservation_date',
        'time_in',
        'duration_minutes',
        'player_1'
    ];

    foreach ($required as $field) {
        if (empty($data[$field])) {
            throw new Exception('Missing required field: ' . $field);
        }
    }

    /* ALLOWED DURATIONS */
    $allowedDurations = [60, 90, 120, 150, 180];
    $durationMinutes = (int)validate_input($data['duration_minutes'], 'int');

    if (!in_array($durationMinutes, $allowedDurations, true)) {
        throw new Exception('Invalid duration selected.');
    }

    /* GET TABLE PRICING */
    $stmt = $pdo->prepare(
        "SELECT t.supports_ktv, t.name, p.regular_price, p.ktv_price
        FROM tables t
        JOIN table_prices p ON p.table_id = t.table_id
        WHERE t.table_id = :table_id
        LIMIT 1"
    );
    $stmt->execute(['table_id' => validate_input($data['table_id'], 'int')]);
    $price = $stmt->fetch();

    if (!$price) {
        throw new Exception('Invalid table selected.');
    }

    /* TIME CALCULATION */
    $startTimestamp = strtotime(
        $data['reservation_date'] . ' ' . $data['time_in']
    );

    if ($startTimestamp === false) {
        throw new Exception('Invalid start time.');
    }

    /* AUTO-CALCULATE TIME OUT */
    $endTimestamp = $startTimestamp + ($durationMinutes * 60);
    $timeIn  = date('H:i:s', $startTimestamp);
    $timeOut = date('H:i:s', $endTimestamp);

    /* ✅ CHECK FOR TIME OVERLAP (robust midnight-safe logic) */
/* ✅ CHECK FOR TIME OVERLAP (MariaDB-safe + no HY093 error) */

// compute start & end datetime
$startDateTime = new DateTime("{$data['reservation_date']} {$data['time_in']}");
$endDateTime   = clone $startDateTime;
$endDateTime->modify("+{$durationMinutes} minutes");

// handle midnight crossing
if ($endDateTime < $startDateTime) {
    $endDateTime->modify('+1 day');
}

$newStart = $startDateTime->format('Y-m-d H:i:s');
$newEnd   = $endDateTime->format('Y-m-d H:i:s');

$overlapQuery = $pdo->prepare("
    SELECT reservation_id
    FROM reservations
    WHERE table_id = ?
      AND status = 'active'
      AND (
        (
          STR_TO_DATE(CONCAT(reservation_date, ' ', time_in), '%Y-%m-%d %H:%i:%s') < ?
          AND
          STR_TO_DATE(
            CONCAT(
              DATE_FORMAT(
                IF(time_out < time_in,
                   DATE_ADD(reservation_date, INTERVAL 1 DAY),
                   reservation_date
                ),
              '%Y-%m-%d'), ' ', time_out
            ), '%Y-%m-%d %H:%i:%s'
          ) > ?
        )
      )
      AND NOT (
          STR_TO_DATE(
            CONCAT(
              DATE_FORMAT(
                IF(time_out < time_in,
                   DATE_ADD(reservation_date, INTERVAL 1 DAY),
                   reservation_date
                ),
              '%Y-%m-%d'), ' ', time_out
            ), '%Y-%m-%d %H:%i:%s'
          ) = ?
      )
    LIMIT 1
");

$overlapQuery->execute([
    $data['table_id'],
    $newEnd,
    $newStart,
    $newStart
]);

if ($overlapQuery->fetch()) {
    throw new Exception('This table is already reserved during the selected time range.');
}



    /* PRICE LOGIC */
    $useKtv = isset($data['ktv_enabled']) && $price['supports_ktv'];
    $ratePerHour = ($useKtv && $price['ktv_price'] !== null)
        ? (float)$price['ktv_price']
        : (float)$price['regular_price'];
    $totalCost = round(($durationMinutes / 60) * $ratePerHour, 2);

    /* INSERT RESERVATION */
    $insert = $pdo->prepare(
        "INSERT INTO reservations (
            table_id, table_name_snapshot, reservation_date, time_in, time_out, duration_minutes,
            total_cost, ktv_enabled, downpayment,
            player_1, player_2, player_3, player_4, status, created_by
        ) VALUES (
            :table_id, :table_name_snapshot, :reservation_date, :time_in, :time_out, :duration_minutes,
            :total_cost, :ktv_enabled, :downpayment,
            :player_1, :player_2, :player_3, :player_4, :status, :created_by
        )"
    );

    $insert->execute([
        'table_id'         => $data['table_id'],
        'table_name_snapshot' => $price['name'],
        'reservation_date' => $data['reservation_date'],
        'time_in'          => $timeIn,
        'time_out'         => $timeOut,
        'duration_minutes' => $durationMinutes,
        'total_cost'       => $totalCost,
        'ktv_enabled'      => $useKtv ? 1 : 0,
        'downpayment'      => $data['downpayment'] ?? 0,
        'player_1'         => $data['player_1'],
        'player_2'         => $data['player_2'] ?? null,
        'player_3'         => $data['player_3'] ?? null,
        'player_4'         => $data['player_4'] ?? null,
        'status'           => 'active',
        'created_by'       => $_SESSION['user_id']
    ]);

    header('Location: ' . base_url('public/staff/reservation.php?success=' . urlencode('Reservation added successfully!')));
    exit;
} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/reservation.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>

<!-- Frontend validation and toast messages -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  // Toast container
  const container = document.createElement("div");
  container.id = "toast-container";
  Object.assign(container.style, {
    position: "fixed",
    top: "20px",
    right: "20px",
    zIndex: "9999"
  });
  document.body.appendChild(container);

  function showToast(message, type = "info") {
    const colors = { success: "#4CAF50", error: "#f44336", info: "#2196F3", warning: "#ff9800" };
    const toast = document.createElement("div");
    toast.textContent = message;
    Object.assign(toast.style, {
      background: colors[type] || colors.info,
      color: "#fff",
      padding: "10px 20px",
      marginTop: "10px",
      borderRadius: "4px",
      boxShadow: "0 2px 6px rgba(0,0,0,0.2)",
      opacity: "1",
      transition: "opacity 0.5s ease-out"
    });
    container.appendChild(toast);
    setTimeout(() => { toast.style.opacity = "0"; setTimeout(() => toast.remove(), 500); }, 3000);
  }

  // Handle backend messages via URL params
  const params = new URLSearchParams(window.location.search);
  if (params.has("success")) showToast(params.get("success"), "success");
  if (params.has("error")) showToast(params.get("error"), "error");

  // Frontend form validation (example - adapt field names to your form)
  const form = document.querySelector("form");
  if (form) {
    form.addEventListener("submit", (e) => {
      const required = ["table_id", "reservation_date", "time_in", "duration_minutes", "player_1"];
      for (const field of required) {
        const input = form.querySelector(`[name="${field}"]`);
        if (!input || !input.value.trim()) {
          e.preventDefault();
          showToast(`Please fill in the ${field.replace('_', ' ')} field.`, "error");
          input?.focus();
          return false;
        }
      }
    });
  }
});
</script>
