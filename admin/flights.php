<?php include '../includes/admin_header.php';
$msg = ''; $err = '';
$allowedStatus = ['scheduled','delayed','departed','arrived','cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['delete'])) {
            $id = (int)$_POST['flight_id'];
            $conn->begin_transaction();
            $stmt = $conn->prepare("DELETE FROM fares WHERE flight_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt = $conn->prepare("DELETE FROM flights WHERE flight_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $conn->commit();
            $msg = 'Flight deleted.';

        } elseif (isset($_POST['update_status'])) {
            $id = (int)$_POST['flight_id'];
            $status = $_POST['status'];
            if (in_array($status, $allowedStatus, true)) {
                $stmt = $conn->prepare("UPDATE flights SET status = ? WHERE flight_id = ?");
                $stmt->bind_param("si", $status, $id);
                $stmt->execute();
                $msg = 'Status updated.';
            }

        } elseif (isset($_POST['update_flight'])) {
            $fid = (int)$_POST['flight_id'];
            $flightNo = strtoupper(trim($_POST['flight_no']));
            $origin = (int)$_POST['origin'];
            $dest = (int)$_POST['destination'];
            $aid = (int)$_POST['aircraft_id'];
            $status = in_array($_POST['status'] ?? '', $allowedStatus, true) ? $_POST['status'] : 'scheduled';
            $dep = str_replace('T', ' ', $_POST['departure']);
            if (strlen($dep) === 16) $dep .= ':00';
            $arr = str_replace('T', ' ', $_POST['arrival']);
            if (strlen($arr) === 16) $arr .= ':00';

            $fares = [
                'economy'  => (float)($_POST['fare_economy'] ?? 0),
                'premium'  => (float)($_POST['fare_premium'] ?? 0),
                'business' => (float)($_POST['fare_business'] ?? 0),
            ];

            $stmt = $conn->prepare("SELECT DISTINCT class FROM seats WHERE aircraft_id = ?");
            $stmt->bind_param("i", $aid);
            $stmt->execute();
            $classes = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'class');

            $missing = [];
            foreach ($classes as $c) {
                if ($fares[$c] <= 0) $missing[] = $c;
            }

            if (!$fid || $flightNo === '' || !$origin || !$dest || !$aid) {
                $err = 'Fill all the fields.';
            } elseif ($origin === $dest) {
                $err = 'Origin and destination must be different.';
            } elseif (strtotime($arr) <= strtotime($dep)) {
                $err = 'Arrival must be after departure.';
            } elseif (!$classes) {
                $err = 'This aircraft has no seats.';
            } elseif ($missing) {
                $err = 'Enter a fare for: ' . implode(', ', $missing) . '.';
            } else {
                $conn->begin_transaction();
                $stmt = $conn->prepare("UPDATE flights SET flight_no = ?, origin_airport_id = ?, destination_airport_id = ?, aircraft_id = ?, departure_time = ?, arrival_time = ?, status = ? WHERE flight_id = ?");
                $stmt->bind_param("siiisssi", $flightNo, $origin, $dest, $aid, $dep, $arr, $status, $fid);
                $stmt->execute();

                // Update existing fare rows in place, insert missing ones, and remove unused classes
                $stmt = $conn->prepare("SELECT fare_id, class FROM fares WHERE flight_id = ?");
                $stmt->bind_param("i", $fid);
                $stmt->execute();
                $existingFares = [];
                foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                    $existingFares[$row['class']] = (int)$row['fare_id'];
                }

                $updFare = $conn->prepare("UPDATE fares SET base_price = ? WHERE fare_id = ?");
                $insFare = $conn->prepare("INSERT INTO fares (flight_id, class, base_price) VALUES (?,?,?)");
                foreach ($classes as $c) {
                    $price = $fares[$c];
                    if (isset($existingFares[$c])) {
                        $fareId = $existingFares[$c];
                        $updFare->bind_param("di", $price, $fareId);
                        $updFare->execute();
                        unset($existingFares[$c]);
                    } else {
                        $insFare->bind_param("isd", $fid, $c, $price);
                        $insFare->execute();
                    }
                }

                if (!empty($existingFares)) {
                    $delFare = $conn->prepare("DELETE FROM fares WHERE fare_id = ?");
                    foreach ($existingFares as $oldFareId) {
                        $delFare->bind_param("i", $oldFareId);
                        $delFare->execute();
                    }
                }

                $conn->commit();
                $msg = 'Flight details updated.';
            }

        } else {
            $flightNo = strtoupper(trim($_POST['flight_no']));
            $origin = (int)$_POST['origin'];
            $dest = (int)$_POST['destination'];
            $aid = (int)$_POST['aircraft_id'];
            $dep = str_replace('T', ' ', $_POST['departure']) . ':00';
            $arr = str_replace('T', ' ', $_POST['arrival']) . ':00';
            $fares = [
                'economy' => (float)$_POST['fare_economy'],
                'premium' => (float)$_POST['fare_premium'],
                'business' => (float)$_POST['fare_business'],
            ];

            $stmt = $conn->prepare("SELECT DISTINCT class FROM seats WHERE aircraft_id = ?");
            $stmt->bind_param("i", $aid);
            $stmt->execute();
            $classes = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'class');

            $missing = [];
            foreach ($classes as $c) { if ($fares[$c] <= 0) $missing[] = $c; }

            if ($flightNo === '' || !$origin || !$dest || !$aid) {
                $err = 'Fill all the fields.';
            } elseif ($origin === $dest) {
                $err = 'Origin and destination must be different.';
            } elseif (strtotime($arr) <= strtotime($dep)) {
                $err = 'Arrival must be after departure.';
            } elseif (!$classes) {
                $err = 'This aircraft has no seats.';
            } elseif ($missing) {
                $err = 'Enter a fare for: ' . implode(', ', $missing) . '.';
            } else {
                $conn->begin_transaction();
                $stmt = $conn->prepare("INSERT INTO flights (flight_no, origin_airport_id, destination_airport_id, aircraft_id, departure_time, arrival_time) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param("siiiss", $flightNo, $origin, $dest, $aid, $dep, $arr);
                $stmt->execute();
                $fid = $conn->insert_id;

                $stmt = $conn->prepare("INSERT INTO fares (flight_id, class, base_price) VALUES (?,?,?)");
                foreach ($classes as $c) {
                    $price = $fares[$c];
                    $stmt->bind_param("isd", $fid, $c, $price);
                    $stmt->execute();
                }
                $conn->commit();
                $msg = 'Flight added.';
            }
        }
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $err = 'Could not complete this. A flight with existing bookings cannot have booked cabin classes or the flight itself deleted.';
    }
}

$airports = $conn->query("SELECT airport_id, code, city FROM airports ORDER BY city")->fetch_all(MYSQLI_ASSOC);
$aircraftList = $conn->query("SELECT aircraft_id, model, total_seats FROM aircraft ORDER BY model")->fetch_all(MYSQLI_ASSOC);

$flights = $conn->query("
    SELECT f.*, o.code AS oc, d.code AS dc, a.model,
      (SELECT GROUP_CONCAT(CONCAT(class, ': ₹', base_price) SEPARATOR ', ')
         FROM fares WHERE flight_id = f.flight_id) AS fare_text,
      (SELECT base_price FROM fares WHERE flight_id = f.flight_id AND class = 'economy' LIMIT 1) AS fare_economy,
      (SELECT base_price FROM fares WHERE flight_id = f.flight_id AND class = 'premium' LIMIT 1) AS fare_premium,
      (SELECT base_price FROM fares WHERE flight_id = f.flight_id AND class = 'business' LIMIT 1) AS fare_business
    FROM flights f
    JOIN airports o ON f.origin_airport_id = o.airport_id
    JOIN airports d ON f.destination_airport_id = d.airport_id
    JOIN aircraft a ON f.aircraft_id = a.aircraft_id
    ORDER BY f.departure_time DESC");
$total_flights = $flights->num_rows;

$badge = [
    'scheduled' => 'background:#DBEAFE; color:#1E40AF;',
    'delayed'   => 'background:#FEF3C7; color:#B45309;',
    'departed'  => 'background:#E0F2FE; color:#0369A1;',
    'arrived'   => 'background:#DCFCE7; color:#15803D;',
    'cancelled' => 'background:#FEE2E2; color:#B91C1C;'
];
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
  .flight-code-pill {
    display: inline-block;
    background: #0B1F3A;
    color: #FFFFFF;
    font-weight: 800;
    font-size: 0.82rem;
    padding: 5px 10px;
    border-radius: 8px;
  }
  .btn-edit-soft {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
    font-weight: 600;
    border-radius: 8px;
    padding: 5px 12px;
    transition: all 0.18s ease;
  }
  .btn-edit-soft:hover {
    background: #1D4ED8;
    color: #FFFFFF;
    border-color: #1D4ED8;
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
    <h3>Flight Schedule</h3>
    <p>Schedule departures, assign fleet aircraft, and manage cabin fares.</p>
  </div>
  <div class="sky-count-pill">
    🗓 <?php echo $total_flights; ?> Scheduled Flight<?php echo $total_flights === 1 ? '' : 's'; ?>
  </div>
</div>

<?php if ($msg): ?>
  <div class="alert alert-success rounded-4 border-0 shadow-sm fw-semibold mb-4">✓ <?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger rounded-4 border-0 shadow-sm fw-semibold mb-4">⚠ <?php echo htmlspecialchars($err); ?></div>
<?php endif; ?>

<!-- Add Flight Glass Card -->
<div class="glass-panel p-4 mb-4">
  <div class="d-flex align-items-center gap-2 mb-3">
    <span style="width:32px;height:32px;border-radius:9px;background:#E8F1FD;color:#12489B;display:inline-flex;align-items:center;justify-content:center;font-weight:800;">+</span>
    <h5 class="mb-0 fw-bold" style="color:#0B1F3A;">Schedule New Flight</h5>
  </div>

  <form method="POST" class="row g-3">
    <div class="col-md-2">
      <label class="form-label-mini">Flight No</label>
      <input class="form-control text-uppercase fw-bold" name="flight_no" placeholder="AI101" required>
    </div>
    <div class="col-md-3">
      <label class="form-label-mini">Origin</label>
      <select class="form-select" name="origin" required>
        <option value="">Select origin</option>
        <?php foreach ($airports as $a): ?>
          <option value="<?php echo $a['airport_id']; ?>"><?php echo htmlspecialchars($a['city'] . ' (' . $a['code'] . ')'); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label-mini">Destination</label>
      <select class="form-select" name="destination" required>
        <option value="">Select destination</option>
        <?php foreach ($airports as $a): ?>
          <option value="<?php echo $a['airport_id']; ?>"><?php echo htmlspecialchars($a['city'] . ' (' . $a['code'] . ')'); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label-mini">Aircraft</label>
      <select class="form-select" name="aircraft_id" required>
        <option value="">Select aircraft</option>
        <?php foreach ($aircraftList as $a): ?>
          <option value="<?php echo $a['aircraft_id']; ?>"><?php echo htmlspecialchars($a['model'] . ' (' . $a['total_seats'] . ' seats)'); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label-mini">Departure</label>
      <input class="form-control" type="datetime-local" name="departure" required>
    </div>
    <div class="col-md-3">
      <label class="form-label-mini">Arrival</label>
      <input class="form-control" type="datetime-local" name="arrival" required>
    </div>
    <div class="col-md-2">
      <label class="form-label-mini">Economy ₹</label>
      <input class="form-control" type="number" step="0.01" min="0" name="fare_economy" placeholder="4500">
    </div>
    <div class="col-md-2">
      <label class="form-label-mini">Premium ₹</label>
      <input class="form-control" type="number" step="0.01" min="0" name="fare_premium" placeholder="7200">
    </div>
    <div class="col-md-2">
      <label class="form-label-mini">Business ₹</label>
      <input class="form-control" type="number" step="0.01" min="0" name="fare_business" placeholder="12500">
    </div>
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
      <small class="text-muted">Enter a fare for every class the aircraft has. Leave a class blank if the aircraft doesn't have it.</small>
      <button class="btn btn-primary px-4 py-2 fw-bold">➕ Add Flight</button>
    </div>
  </form>
</div>

<!-- Flights Table -->
<div class="glass-panel overflow-hidden">
  <div class="table-responsive">
    <table class="table sky-table align-middle">
      <thead>
        <tr>
          <th>Flight</th>
          <th>Route</th>
          <th>Departure</th>
          <th>Arrival</th>
          <th>Aircraft</th>
          <th>Fares</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($f = $flights->fetch_assoc()): ?>
        <tr>
          <td><span class="flight-code-pill"><?php echo htmlspecialchars($f['flight_no']); ?></span></td>
          <td class="fw-bold" style="color:#0B1F3A;">
            <?php echo htmlspecialchars($f['oc']); ?> <span style="color:#12489B;">✈</span> <?php echo htmlspecialchars($f['dc']); ?>
          </td>
          <td class="small fw-semibold"><?php echo date('d M Y, H:i', strtotime($f['departure_time'])); ?></td>
          <td class="small text-muted"><?php echo date('d M Y, H:i', strtotime($f['arrival_time'])); ?></td>
          <td class="small fw-medium"><?php echo htmlspecialchars($f['model']); ?></td>
          <td class="small text-muted"><?php echo htmlspecialchars($f['fare_text'] ?? ''); ?></td>
          <td>
            <form method="POST" class="d-flex gap-1 mb-1">
              <input type="hidden" name="flight_id" value="<?php echo $f['flight_id']; ?>">
              <select name="status" class="form-select form-select-sm" style="min-width:110px;">
                <?php foreach ($allowedStatus as $s): ?>
                  <option value="<?php echo $s; ?>" <?php echo $f['status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                <?php endforeach; ?>
              </select>
              <button name="update_status" class="btn btn-sm btn-primary px-2">Save</button>
            </form>
            <span class="badge rounded-pill px-2.5" style="<?php echo $badge[$f['status']]; ?>"><?php echo ucfirst($f['status']); ?></span>
          </td>
          <td class="text-end text-nowrap">
            <button type="button"
                    class="btn btn-sm btn-edit-soft me-1 edit-flight-btn"
                    data-id="<?php echo $f['flight_id']; ?>"
                    data-flight-no="<?php echo htmlspecialchars($f['flight_no']); ?>"
                    data-origin="<?php echo $f['origin_airport_id']; ?>"
                    data-destination="<?php echo $f['destination_airport_id']; ?>"
                    data-aircraft="<?php echo $f['aircraft_id']; ?>"
                    data-departure="<?php echo date('Y-m-d\TH:i', strtotime($f['departure_time'])); ?>"
                    data-arrival="<?php echo date('Y-m-d\TH:i', strtotime($f['arrival_time'])); ?>"
                    data-status="<?php echo htmlspecialchars($f['status']); ?>"
                    data-economy="<?php echo htmlspecialchars($f['fare_economy'] ?? ''); ?>"
                    data-premium="<?php echo htmlspecialchars($f['fare_premium'] ?? ''); ?>"
                    data-business="<?php echo htmlspecialchars($f['fare_business'] ?? ''); ?>">
              Edit
            </button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this flight?');">
              <input type="hidden" name="flight_id" value="<?php echo $f['flight_id']; ?>">
              <button name="delete" class="btn btn-sm btn-delete-soft">Delete</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Flight Modal -->
<div class="modal fade" id="editFlightModal" tabindex="-1" aria-labelledby="editFlightModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom-0 pb-0 px-4 pt-4">
        <div class="d-flex align-items-center gap-2">
          <span style="width:32px;height:32px;border-radius:9px;background:#E8F1FD;color:#12489B;display:inline-flex;align-items:center;justify-content:center;font-weight:800;">✎</span>
          <h5 class="modal-title fw-bold mb-0" id="editFlightModalLabel" style="color:#0B1F3A;">Edit Flight Details</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="flight_id" id="edit_flight_id">
        <div class="modal-body px-4 py-3">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label-mini">Flight No</label>
              <input class="form-control text-uppercase fw-bold" name="flight_no" id="edit_flight_no" required>
            </div>
            <div class="col-md-5">
              <label class="form-label-mini">Aircraft</label>
              <select class="form-select" name="aircraft_id" id="edit_aircraft_id" required>
                <option value="">Select aircraft</option>
                <?php foreach ($aircraftList as $a): ?>
                  <option value="<?php echo $a['aircraft_id']; ?>"><?php echo htmlspecialchars($a['model'] . ' (' . $a['total_seats'] . ' seats)'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label-mini">Status</label>
              <select class="form-select" name="status" id="edit_status" required>
                <?php foreach ($allowedStatus as $s): ?>
                  <option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-mini">Origin</label>
              <select class="form-select" name="origin" id="edit_origin" required>
                <option value="">Select origin</option>
                <?php foreach ($airports as $a): ?>
                  <option value="<?php echo $a['airport_id']; ?>"><?php echo htmlspecialchars($a['city'] . ' (' . $a['code'] . ')'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-mini">Destination</label>
              <select class="form-select" name="destination" id="edit_destination" required>
                <option value="">Select destination</option>
                <?php foreach ($airports as $a): ?>
                  <option value="<?php echo $a['airport_id']; ?>"><?php echo htmlspecialchars($a['city'] . ' (' . $a['code'] . ')'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-mini">Departure</label>
              <input class="form-control" type="datetime-local" name="departure" id="edit_departure" required>
            </div>
            <div class="col-md-6">
              <label class="form-label-mini">Arrival</label>
              <input class="form-control" type="datetime-local" name="arrival" id="edit_arrival" required>
            </div>
            <div class="col-md-4">
              <label class="form-label-mini">Economy ₹</label>
              <input class="form-control" type="number" step="0.01" min="0" name="fare_economy" id="edit_fare_economy">
            </div>
            <div class="col-md-4">
              <label class="form-label-mini">Premium ₹</label>
              <input class="form-control" type="number" step="0.01" min="0" name="fare_premium" id="edit_fare_premium">
            </div>
            <div class="col-md-4">
              <label class="form-label-mini">Business ₹</label>
              <input class="form-control" type="number" step="0.01" min="0" name="fare_business" id="edit_fare_business">
            </div>
            <div class="col-12">
              <small class="text-muted">Enter a fare for every class the aircraft has. Leave a class blank if the aircraft doesn't have it.</small>
            </div>
          </div>
        </div>
        <div class="modal-footer border-top-0 px-4 pb-4 pt-1">
          <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="update_flight" class="btn btn-primary px-4 fw-bold">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.edit-flight-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.getElementById('edit_flight_id').value = this.dataset.id;
    document.getElementById('edit_flight_no').value = this.dataset.flightNo;
    document.getElementById('edit_origin').value = this.dataset.origin;
    document.getElementById('edit_destination').value = this.dataset.destination;
    document.getElementById('edit_aircraft_id').value = this.dataset.aircraft;
    document.getElementById('edit_departure').value = this.dataset.departure;
    document.getElementById('edit_arrival').value = this.dataset.arrival;
    document.getElementById('edit_status').value = this.dataset.status;
    document.getElementById('edit_fare_economy').value = this.dataset.economy;
    document.getElementById('edit_fare_premium').value = this.dataset.premium;
    document.getElementById('edit_fare_business').value = this.dataset.business;

    var modalEl = document.getElementById('editFlightModal');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
  });
});
</script>

<?php include '../includes/admin_footer.php'; ?>