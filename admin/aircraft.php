<?php include '../includes/admin_header.php';
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['delete'])) {
            $id = (int)$_POST['aircraft_id'];
            $conn->begin_transaction();
            $stmt = $conn->prepare("DELETE FROM seats WHERE aircraft_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt = $conn->prepare("DELETE FROM aircraft WHERE aircraft_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $conn->commit();
            $msg = 'Aircraft deleted.';
        } else {
            $model = trim($_POST['model']);
            $rows = (int)$_POST['rows'];
            $layout = $_POST['layout'];
            $biz = (int)$_POST['business_rows'];
            $prem = (int)$_POST['premium_rows'];
            $perRow = array_sum(explode('-', $layout));

            if ($model === '' || $rows < 1 || $rows > 60 || $biz < 0 || $prem < 0 || $biz + $prem > $rows) {
                $err = 'Check the values. Business + premium rows cannot exceed total rows.';
            } else {
                $total = $rows * $perRow;
                $letters = substr('ABCDEFGHIJ', 0, $perRow);
                $conn->begin_transaction();
                $stmt = $conn->prepare("INSERT INTO aircraft (model, total_seats, seat_layout) VALUES (?,?,?)");
                $stmt->bind_param("sis", $model, $total, $layout);
                $stmt->execute();
                $aid = $conn->insert_id;

                $stmt = $conn->prepare("INSERT INTO seats (aircraft_id, seat_no, class) VALUES (?,?,?)");
                for ($r = 1; $r <= $rows; $r++) {
                    $class = $r <= $biz ? 'business' : ($r <= $biz + $prem ? 'premium' : 'economy');
                    for ($i = 0; $i < $perRow; $i++) {
                        $seatNo = $r . $letters[$i];
                        $stmt->bind_param("iss", $aid, $seatNo, $class);
                        $stmt->execute();
                    }
                }
                $conn->commit();
                $msg = "Aircraft added with $total seats.";
            }
        }
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $err = 'Could not complete this. The aircraft may be used by a flight.';
    }
}
$list = $conn->query("SELECT * FROM aircraft ORDER BY aircraft_id DESC");
$total_aircraft = $list->num_rows;
?>

<style>
  .form-label-mini {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748B;
    margin-bottom: 5px;
  }
  .layout-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.82rem;
    font-weight: 700;
    background: #E8F1FD;
    color: #12489B;
    padding: 4px 10px;
    border-radius: 7px;
  }
  .seat-count-badge {
    font-weight: 700;
    color: #0B1F3A;
    background: #F1F5F9;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 0.84rem;
  }
  .btn-delete-soft {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
    font-weight: 600;
    border-radius: 8px;
    padding: 5px 12px;
    transition: all 0.18s ease;
  }
  .btn-delete-soft:hover {
    background: #DC2626;
    color: #FFFFFF;
    border-color: #DC2626;
  }
</style>

<!-- Aviation Page Header -->
<div class="page-sky-header">
  <div>
    <h3>Fleet &amp; Aircraft</h3>
    <p>Configure cabin layouts, seating capacity, and class row allocations.</p>
  </div>
  <div class="sky-count-pill">
    ✈ <?php echo $total_aircraft; ?> Aircraft in Fleet
  </div>
</div>

<?php if ($msg): ?>
  <div class="alert alert-success rounded-4 border-0 shadow-sm fw-semibold mb-4">✓ <?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger rounded-4 border-0 shadow-sm fw-semibold mb-4">⚠ <?php echo htmlspecialchars($err); ?></div>
<?php endif; ?>

<!-- Add Aircraft Glass Card -->
<div class="glass-panel p-4 mb-4">
  <div class="d-flex align-items-center gap-2 mb-3">
    <span style="width:32px;height:32px;border-radius:9px;background:#E8F1FD;color:#12489B;display:inline-flex;align-items:center;justify-content:center;font-weight:800;">+</span>
    <h5 class="mb-0 fw-bold" style="color:#0B1F3A;">Add New Aircraft</h5>
  </div>

  <form method="POST" class="row g-3 align-items-end">
    <div class="col-md-3">
      <label class="form-label-mini">Aircraft Model</label>
      <input class="form-control" name="model" placeholder="Airbus A320" required>
    </div>
    <div class="col-md-2">
      <label class="form-label-mini">Total Rows</label>
      <input class="form-control" type="number" name="rows" placeholder="30" min="1" max="60" required>
    </div>
    <div class="col-md-3">
      <label class="form-label-mini">Cabin Layout</label>
      <select class="form-select" name="layout">
        <option value="3-3">3-3 (A B C | D E F)</option>
        <option value="2-2">2-2 (A B | C D)</option>
        <option value="2-4-2">2-4-2 (Wide body)</option>
        <option value="3-4-3">3-4-3 (Wide body)</option>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label-mini">Business Rows</label>
      <input class="form-control" type="number" name="business_rows" min="0" value="0" required>
    </div>
    <div class="col-md-2">
      <label class="form-label-mini">Premium Rows</label>
      <input class="form-control" type="number" name="premium_rows" min="0" value="0" required>
    </div>
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
      <small class="text-muted">Example: 30 rows, 3-3, 3 business rows, 4 premium rows gives 180 seats, and the rest are economy.</small>
      <button class="btn btn-primary px-4 py-2 fw-bold">➕ Add Aircraft</button>
    </div>
  </form>
</div>

<!-- Fleet Table -->
<div class="glass-panel overflow-hidden">
  <div class="table-responsive">
    <table class="table sky-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Aircraft Model</th>
          <th>Seat Layout</th>
          <th>Total Capacity</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($a = $list->fetch_assoc()): ?>
        <tr>
          <td class="text-muted fw-semibold">#<?php echo $a['aircraft_id']; ?></td>
          <td class="fw-bold" style="color:#0B1F3A;">✈ <?php echo htmlspecialchars($a['model']); ?></td>
          <td><span class="layout-pill"><?php echo htmlspecialchars($a['seat_layout']); ?></span></td>
          <td><span class="seat-count-badge"><?php echo $a['total_seats']; ?> seats</span></td>
          <td class="text-end">
            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this aircraft and its seats?');">
              <input type="hidden" name="aircraft_id" value="<?php echo $a['aircraft_id']; ?>">
              <button name="delete" class="btn btn-sm btn-delete-soft">Delete</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>