<?php include '../includes/admin_header.php';
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['delete'])) {
            $id = (int)$_POST['airport_id'];
            $stmt = $conn->prepare("DELETE FROM airports WHERE airport_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $msg = 'Airport deleted.';
        } else {
            $code = strtoupper(trim($_POST['code']));
            $name = trim($_POST['name']);
            $city = trim($_POST['city']);
            $country = trim($_POST['country']);
            $lat = (float)$_POST['latitude'];
            $lng = (float)$_POST['longitude'];
            if (strlen($code) !== 3 || $name === '' || $city === '' || $country === '') {
                $err = 'Code must be 3 letters and all fields are required.';
            } else {
                $stmt = $conn->prepare("INSERT INTO airports (code, name, city, country, latitude, longitude) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param("ssssdd", $code, $name, $city, $country, $lat, $lng);
                $stmt->execute();
                $msg = 'Airport added.';
            }
        }
    } catch (mysqli_sql_exception $e) {
        $err = 'Could not complete this. The code may already exist, or the airport is used by a flight.';
    }
}
$airports = $conn->query("SELECT * FROM airports ORDER BY city");
?>
<h3 class="mb-3">Airports</h3>
<?php if ($msg) echo "<div class='alert alert-success'>$msg</div>"; ?>
<?php if ($err) echo "<div class='alert alert-danger'>$err</div>"; ?>

<div class="card shadow-sm p-3 mb-4">
  <form method="POST" class="row g-2">
    <div class="col-md-2"><input class="form-control" name="code" placeholder="Code (DEL)" maxlength="3" required></div>
    <div class="col-md-4"><input class="form-control" name="name" placeholder="Airport name" required></div>
    <div class="col-md-3"><input class="form-control" name="city" placeholder="City" required></div>
    <div class="col-md-3"><input class="form-control" name="country" placeholder="Country" required></div>
    <div class="col-md-3"><input class="form-control" type="number" step="any" name="latitude" placeholder="Latitude" required></div>
    <div class="col-md-3"><input class="form-control" type="number" step="any" name="longitude" placeholder="Longitude" required></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Add airport</button></div>
  </form>
</div>

<div class="table-responsive">
<table class="table table-bordered bg-white">
  <thead class="table-dark"><tr><th>Code</th><th>Name</th><th>City</th><th>Country</th><th>Lat</th><th>Lng</th><th></th></tr></thead>
  <tbody>
  <?php while ($a = $airports->fetch_assoc()): ?>
    <tr>
      <td><?php echo htmlspecialchars($a['code']); ?></td>
      <td><?php echo htmlspecialchars($a['name']); ?></td>
      <td><?php echo htmlspecialchars($a['city']); ?></td>
      <td><?php echo htmlspecialchars($a['country']); ?></td>
      <td><?php echo $a['latitude']; ?></td>
      <td><?php echo $a['longitude']; ?></td>
      <td>
        <form method="POST" onsubmit="return confirm('Delete this airport?');">
          <input type="hidden" name="airport_id" value="<?php echo $a['airport_id']; ?>">
          <button name="delete" class="btn btn-sm btn-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
  </tbody>
</table>
</div>
<?php include '../includes/admin_footer.php'; ?>