<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../src/middleware/auth.php';

if (!in_array($_SESSION['role'], ['staff','admin'], true)) {
    http_response_code(403);
    exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$pdo = require __DIR__ . '/../../../src/config/database.php';

/* --- Secure Input Validation & Error Handling --- */
function validate_input($data, string $type = 'int') {
    $data = trim((string)$data);
    if ($type === 'int' && (!is_numeric($data) || (int)$data <= 0)) {
        throw new Exception('Invalid or missing reservation ID.');
    }
    return (int)$data;
}

try {
    if (empty($_POST['reservation_id'])) {
        throw new Exception('Missing reservation ID.');
    }

    $resId = validate_input($_POST['reservation_id'], 'int');

    /* LOAD RESERVATION */
    $stmt = $pdo->prepare("
        SELECT total_cost, downpayment, status
        FROM reservations
        WHERE reservation_id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $resId]);
    $res = $stmt->fetch();

    if (!$res) {
        throw new Exception('Reservation not found.');
    }

    if ($res['status'] !== 'active') {
        throw new Exception('Reservation is not active.');
    }

    /* CALCULATE BALANCE */
    $balance = max(0, (float)$res['total_cost'] - (float)$res['downpayment']);


    /* SAVE TRANSACTION */
    $insert = $pdo->prepare("
        INSERT INTO reservation_transactions (
            reservation_id,
            amount_paid,
            created_by,
            cashier_name_snapshot
        ) VALUES (
            :rid,
            :amount,
            :by,
            :name
        )
    ");
    $insert->execute([
        'rid'    => $resId,
        'amount' => $balance,
        'by'     => $_SESSION['user_id'],
        'name'   => ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')
    ]);

    /* MARK AS BILLED */
    $pdo->prepare("
        UPDATE reservations
        SET status = 'billed'
        WHERE reservation_id = :id
    ")->execute(['id' => $resId]);

    header('Location: ' . base_url('public/staff/reservation.php?success=' . urlencode('Reservation successfully billed.')));
    exit;

} catch (Exception $e) {
    header('Location: ' . base_url('public/staff/reservation.php?error=' . urlencode($e->getMessage())));
    exit;
}
?>

<!-- Vanilla JS Toast System -->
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

  // Trigger toasts based on query params
  const params = new URLSearchParams(window.location.search);
  if (params.has("success")) showToast(params.get("success"), "success");
  if (params.has("error")) showToast(params.get("error"), "error");

  // Optional: Frontend validation (if a form submits to this script)
  const form = document.querySelector("form");
  if (form) {
    form.addEventListener("submit", (e) => {
      const reservationInput = form.querySelector("[name='reservation_id']");
      if (!reservationInput || !reservationInput.value.trim()) {
        e.preventDefault();
        showToast("Please provide a valid Reservation ID.", "error");
        reservationInput?.focus();
      }
    });
  }
});
</script>
