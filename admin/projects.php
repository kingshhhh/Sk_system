<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
check_login();
if(!is_admin()){ die("Access denied"); }

$projects = $conn->query("SELECT p.*, u.username FROM projects p JOIN users u ON p.user_id=u.id ORDER BY p.created_at DESC");
?>

<h2>All Projects</h2>
<table border="1">
<tr><th>ID</th><th>Name</th><th>Chairman</th><th>Budget</th><th>Status</th><th>Created At</th></tr>
<?php while($p=$projects->fetch_assoc()){ ?>
<tr>
<td><?= $p['id'] ?></td>
<td><?= $p['name'] ?></td>
<td><?= $p['username'] ?></td>
<td><?= number_format($p['allocated_budget'],2) ?></td>
<td><?= $p['status'] ?></td>
<td><?= $p['created_at'] ?></td>
</tr>
<?php } ?>
</table>
