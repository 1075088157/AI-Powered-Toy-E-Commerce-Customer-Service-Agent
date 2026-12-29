<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/csrf.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_type'] !== 'sales') {
    header('Location: index.php'); exit();
}
// 复核账号仍在激活状态
$stmt = $pdo->prepare("SELECT is_active FROM salespersons WHERE id = ?");
$stmt->execute([(int)$_SESSION['user_id']]);
if (!$stmt->fetchColumn()) {
    session_destroy(); header('Location: index.php'); exit();
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrf, ENT_QUOTES); ?>">
    <title>Sales Staff Dashboard - Smiles and Sunshine Toys</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<header>
    <div class="container">
        <h1>Smiles and Sunshine Toys</h1>
        <nav><ul>
            <li>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></li>
            <li><a href="index.php">Home</a></li>
            <li><a href="#" id="logoutBtn">Logout</a></li>
        </ul></nav>
    </div>
</header>

<main>
<div class="dashboard">
    <div class="sidebar">
        <h3>Sales Staff Dashboard</h3>
        <ul class="dashboard-nav">
            <li class="active"><a href="#" data-target="customer-orders">Customer Orders</a></li>
        </ul>
    </div>
    <div class="dashboard-content">
        <div id="customer-orders" class="section active">
            <h2>Customer Order Management</h2>
            <div id="customer-orders-container"></div>
        </div>
    </div>
</div>
</main>

<footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys Limited</p></div></footer>

<script>
window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
$(document).ready(function(){
    loadCustomerOrders();
    $('#logoutBtn').click(function(e){e.preventDefault();if(confirm('Log out?'))location.href='logout.php';});
});
function loadCustomerOrders(){
    $.ajax({url:'php/get_orders.php',type:'GET',cache: false,data:{userType:'sales'},
        success:function(r){$('#customer-orders-container').html(r);},
        error:function(){$('#customer-orders-container').html('<p>Error.</p>');}});
}
$(document).on('click','.update-order-status',function(){
    var oid=$(this).data('order-id');
    var st=$('#status-'+oid).val();
    var ed=$('#estimated-delivery-'+oid).val();
    $.ajax({url:'php/update_order_status.php',type:'POST',
        data:{orderId:oid,status:st,estimatedDelivery:ed,csrf_token:window.CSRF_TOKEN},
        dataType:'json',
        success:function(r){alert(r.success?'Order updated!':('Failed: '+r.message));if(r.success)loadCustomerOrders();},
        error:function(){alert('Error.');}});
});
</script>
</body>
</html>