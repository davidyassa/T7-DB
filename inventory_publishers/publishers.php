<?php
require '../accounts_cart/auth.php';
require_login('admin');

$msg = '';
$fields = ['name' => 'Name', 'address' => 'Address', 'phone' => 'Phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['publisher_id'] ?? 0);
    $v = [];
    foreach ($fields as $key => $label) {
        $v[$key] = trim($_POST[$key] ?? '');
    }

    if (in_array('', $v, true)) {
        $msg = 'All fields are required.';
    } elseif (!preg_match('/^[0-9+\- ]{7,20}$/', $v['phone'])) {
        $msg = 'Phone must be 7-20 digits (+, - and spaces allowed).';
    } elseif ($id > 0) {
        query("UPDATE Publisher SET name=?, address=?, phone=? WHERE publisher_id=?",
              $v['name'], $v['address'], $v['phone'], $id);
        $msg = 'Publisher updated.';
    } else {
        query("INSERT INTO Publisher (name, address, phone) VALUES (?,?,?)",
              $v['name'], $v['address'], $v['phone']);
        $msg = 'Publisher added.';
    }
}

$edit_id = (int) ($_GET['edit'] ?? 0);
$edit = ['name' => '', 'address' => '', 'phone' => ''];
if ($edit_id > 0) {
    $row = query("SELECT name, address, phone FROM Publisher WHERE publisher_id=?", $edit_id)->fetch_assoc();
    if ($row) {
        $edit = $row;
    } else {
        $edit_id = 0;
    }
}

$publishers = query("SELECT publisher_id, name, address, phone FROM Publisher ORDER BY name")
              ->fetch_all(MYSQLI_ASSOC);

page_top('Publishers');
echo "<link rel='stylesheet' href='../accounts_cart/extra.css'>";
echo "<p>" . e($msg) . "</p>";

echo "<h3>" . ($edit_id ? "Edit publisher #$edit_id" : "Add publisher") . "</h3>
<form method='post' action='publishers.php'>
<input type='hidden' name='publisher_id' value='$edit_id'>";
foreach ($fields as $key => $label) {
    echo "<label>$label</label><input name='$key' value='" . e($edit[$key]) . "' required>";
}
echo "<button>" . ($edit_id ? "Save changes" : "Add publisher") . "</button>";
if ($edit_id) {
    echo " <a href='publishers.php'>Cancel</a>";
}
echo "</form>";

if (!$publishers) {
    echo "<p>No publishers yet.</p>";
} else {
    echo "<table class='order-table'>
          <tr><th>ID</th><th>Name</th><th>Address</th><th>Phone</th><th></th></tr>";
    foreach ($publishers as $p) {
        echo "<tr>
              <td>{$p['publisher_id']}</td>
              <td>" . e($p['name']) . "</td>
              <td>" . e($p['address']) . "</td>
              <td>" . e($p['phone']) . "</td>
              <td><a href='publishers.php?edit={$p['publisher_id']}'>Edit</a></td>
              </tr>";
    }
    echo "</table>";
}
page_bottom();