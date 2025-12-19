<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff', 'admin', 'super_admin'], true)) {
    http_response_code(403);
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

/* --- Backend Validation + Error Handling --- */
function validate_input($data, string $type = 'int') {
    $data = trim((string)$data);
    if ($type === 'int' && (!is_numeric($data) || (int)$data <= 0)) {
        throw new Exception('Invalid reservation ID.');
    }
    return (int)$data;
}

try {
    if (empty($_POST['reservation_id'])) {
        throw new Exception('Missing reservation ID.');
    }

    $reservationId = validate_input($_POST['reservation_id'], 'int');

    /* LOAD RESERVATION + PRICING */
    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,
            r.time_out,
            r.duration_minutes,
            r.ktv_enabled,
            r.status,
            p.regular_price,
            p.ktv_price
        FROM reservations r
        JOIN tables t ON t.table_id = r.table_id
        JOIN table_prices p ON p.table_id = t.table_id
        WHERE r.reservation_id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $reservationId]);
    $res = $stmt->fetch();

    if (!$res) {
        throw new Exception('Reservation not found.');
    }

    if ($res['status'] !== 'active') {
        throw new Exception('Only active reservations can be extended.');
    }

    /* EXTEND TIME */
    $oldEnd = strtotime($res['time_out']);
    if ($oldEnd === false) {
        throw new Exception('Invalid time_out format.');
    }

    $newEnd = $oldEnd + (30 * 60); // extend by 30 minutes
    $newDuration = (int)$res['duration_minutes'] + 30;

    /* PRICE CALCULATION */
    $ratePerHour = ($res['ktv_enabled'] && $res['ktv_price'] !== null)
        ? (float)$res['ktv_price']
        : (float)$res['regular_price'];

    $newTotal = round(($newDuration / 60) * $ratePerHour, 2);

    /* UPDATE RESERVATION */
    $update = $pdo->prepare("
        UPDATE reservations
        SET
            time_out = :time_out,
            duration_minutes = :duration,
            total_cost = :total_cost
        WHERE reservation_id = :id
    ");
    $update->execute([
        'time_out'   => date('H:i:s', $newEnd),
        'duration'   => $newDuration,
        'total_cost' => $newTotal,
        'id'         => $reservationId
    ]);

    header('Location: ' . base_url('public/staff/reservation.php?success=' . urlencode('Reservation extended successfully!')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/reservation.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>

<!-- Vanilla JS Toast + Optional Form Validation -->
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

  // Trigger toast from URL params
  const params = new URLSearchParams(window.location.search);
  if (params.has("success")) showToast(params.get("success"), "success");
  if (params.has("error")) showToast(params.get("error"), "error");

  // Optional: Frontend validation (if a form exists)
  const form = document.querySelector("form");
  if (form) {
    form.addEventListener("submit", (e) => {
      const reservationInput = form.querySelector("[name='reservation_id']");
      if (!reservationInput || !reservationInput.value.trim()) {
        e.preventDefault();
        showToast("Please enter a valid Reservation ID.", "error");
        reservationInput?.focus();
      }
    });
  }
});
</script>
