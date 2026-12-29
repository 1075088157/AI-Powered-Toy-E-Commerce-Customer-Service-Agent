<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/csrf.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    header('Location: index.php'); exit();
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrf, ENT_QUOTES); ?>">
    <title>Customer Dashboard - Smiles and Sunshine Toys</title>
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
        <h3>Customer Dashboard</h3>
        <ul class="dashboard-nav">
            <li class="active"><a href="#" data-target="toys">Browse Toys</a></li>
            <li><a href="#" data-target="wishlist">My Wishlist</a></li>
            <li><a href="#" data-target="orders">My Orders</a></li>
        </ul>
    </div>
    <div class="dashboard-content">
        <div id="toys" class="section active">
            <h2>Browse Toys</h2>
            <div class="search-filter" style="margin-bottom:20px; display:flex; align-items:center;">
                <div class="form-group" style="flex:1; margin-right:10px;">
                    <input type="text" id="searchInput" placeholder="Search toy name or description..." style="width:100%; padding:10px; border:1px solid #ddd; border-radius:5px;">
                </div>
                <button class="btn" id="searchBtn">Search</button>
                <button class="btn" id="clearSearchBtn" style="margin-left:10px; background-color:#6c757d;">Clear</button>
            </div>
            <div id="searchInfo" style="margin-bottom:15px; padding:10px; background-color:#f8f9fa; border-radius:5px; display:none;"></div>
            <div class="loading" id="toysLoading"><div class="spinner"></div><p>Loading...</p></div>
            <div class="toys-grid" id="toys-container"></div>
            <div class="pagination" id="pagination"></div>
        </div>
        <div id="wishlist" class="section">
            <h2>My Wishlist</h2>
            <div class="loading" id="wishlistLoading"><div class="spinner"></div><p>Loading...</p></div>
            <div id="wishlist-container"></div>
        </div>
        <div id="orders" class="section">
            <h2>My Orders</h2>
            <div class="loading" id="ordersLoading"><div class="spinner"></div><p>Loading...</p></div>
            <div id="orders-container"></div>
        </div>
    </div>
</div>
</main>

<footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys Limited</p></div></footer>

<!-- AI 客服悬浮气泡（与原方案一致，仅 csrf 变量无关） -->
<style>
  #ai-float-btn{position:fixed;right:24px;bottom:24px;width:56px;height:56px;border-radius:50%;background:#ff6600;color:#fff;border:none;font-size:24px;cursor:pointer;box-shadow:0 4px 14px rgba(255,102,0,.4);z-index:9999;transition:transform .15s;}
  #ai-float-btn:hover{transform:scale(1.08);}
  #ai-chat-panel{position:fixed;right:24px;bottom:92px;width:380px;height:560px;background:#fff;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.18);display:none;z-index:9998;overflow:hidden;flex-direction:column;}
  #ai-chat-panel.open{display:flex;}
  #ai-chat-panel .panel-head{background:#ffcc00;padding:10px 14px;font-weight:700;font-size:14px;color:#333;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;}
  #ai-chat-panel .panel-head button{background:transparent;border:none;font-size:18px;cursor:pointer;color:#333;padding:0 4px;}
  #ai-chat-panel iframe{flex:1;width:100%;border:none;}
</style>
<button id="ai-float-btn" title="AI 客服">💬</button>
<div id="ai-chat-panel">
  <div class="panel-head"><span>AI 客服</span><button id="ai-close-btn">×</button></div>
  <iframe id="ai-chat-frame" data-src="ai_chat.html?customer_id=<?php echo (int)$_SESSION['user_id']; ?>" loading="lazy"></iframe>
</div>

<script>
window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
</script>
<script>
/* 原有 dashboard inline 逻辑保持不变，只把 AJAX 加 CSRF */
var currentSearch = '';
$(document).ready(function() {
    loadToys(1);
    $('#logoutBtn').click(function(e){e.preventDefault();if(confirm('Log out?'))location.href='logout.php';});
    $('#searchBtn').click(function(){currentSearch=$('#searchInput').val().trim();loadToys(1);});
    $('#clearSearchBtn').click(function(){$('#searchInput').val('');currentSearch='';loadToys(1);});
    $('#searchInput').keypress(function(e){if(e.which===13){currentSearch=$('#searchInput').val().trim();loadToys(1);}});
    $('.dashboard-nav a').click(function(e){
        e.preventDefault();
        var t=$(this).data('target');
        $('.dashboard-nav li').removeClass('active');$(this).parent().addClass('active');
        $('.section').removeClass('active');$('#'+t).addClass('active');
        if(t==='toys')loadToys(1);
        else if(t==='wishlist')loadWishlist();
        else if(t==='orders')loadOrders();
    });
    /* AI 气泡 */
    var btn=document.getElementById('ai-float-btn'),panel=document.getElementById('ai-chat-panel'),
        closeBtn=document.getElementById('ai-close-btn'),frame=document.getElementById('ai-chat-frame'),loaded=false;
    btn.addEventListener('click',function(){
        var open=panel.classList.toggle('open');
        if(open&&!loaded){frame.src=frame.getAttribute('data-src');loaded=true;}
    });
    closeBtn.addEventListener('click',function(){panel.classList.remove('open');});
});

function loadToys(page){
    page=page||1;
    $('#toysLoading').addClass('active');$('#searchInfo').hide();
    $.ajax({
        url:'php/get_toys.php',type:'GET',
        data:{page:page,search:currentSearch},
        success:function(r){
            $('#toys-container').html(r);
            generatePagination(page);
            if(currentSearch)$('#searchInfo').html('Search results: "'+currentSearch+'"').show();
            $('#toysLoading').removeClass('active');
        },
        error:function(){
            $('#toys-container').html('<p style="color:#d9534f;text-align:center;">Error loading toys.</p>');
            $('#toysLoading').removeClass('active');
        }
    });
}
function generatePagination(current){
    var pd=$('#pagination-data'),total=parseInt(pd.data('total-pages'))||1;current=parseInt(current)||1;
    if(total<=1){$('#pagination').html('');return;}
    var h='';
    h+=(current>1)?'<button class="pagination-btn" onclick="loadToys('+(current-1)+')">Previous</button>':'<button class="pagination-btn" disabled>Previous</button>';
    h+='<span class="pagination-info">Page '+current+' of '+total+'</span>';
    h+=(current<total)?'<button class="pagination-btn" onclick="loadToys('+(current+1)+')">Next</button>':'<button class="pagination-btn" disabled>Next</button>';
    h+='<div style="display:inline-block;margin-left:20px;"><span>Jump</span>';
    h+='<input type="number" class="pagination-input" id="jumpPage" min="1" max="'+total+'" value="'+current+'">';
    h+='<button class="pagination-jump" onclick="jumpToPage()">Go</button></div>';
    $('#pagination').html(h);
    $('#jumpPage').keypress(function(e){if(e.which===13)jumpToPage();});
}
function jumpToPage(){
    var p=parseInt($('#jumpPage').val())||1,total=parseInt($('#pagination-data').data('total-pages'))||1;
    if(p<1)p=1;if(p>total)p=total;loadToys(p);
}
function loadWishlist(){
    $('#wishlistLoading').addClass('active');
    $.ajax({url:'php/get_wishlist.php',type:'GET',success:function(r){$('#wishlist-container').html(r);$('#wishlistLoading').removeClass('active');},error:function(){$('#wishlist-container').html('<p>Error.</p>');$('#wishlistLoading').removeClass('active');}});
}
function loadOrders(){
    $('#ordersLoading').addClass('active');
    $.ajax({url:'php/get_orders.php',type:'GET',cache: false,data:{userType:'customer'},success:function(r){$('#orders-container').html(r);$('#ordersLoading').removeClass('active');},error:function(){$('#orders-container').html('<p>Error.</p>');$('#ordersLoading').removeClass('active');}});
}
$(document).on('click','.add-to-wishlist',function(){
    var id=$(this).data('toy-id'),btn=$(this);
    btn.prop('disabled',true).text('Adding...');
    $.ajax({url:'php/add_to_wishlist.php',type:'POST',data:{toyId:id,csrf_token:window.CSRF_TOKEN},dataType:'json',
        success:function(r){alert(r.success?'Added to wishlist!':('Failed: '+r.message));btn.prop('disabled',false).text('Add to Wishlist');},
        error:function(){alert('Error.');btn.prop('disabled',false).text('Add to Wishlist');}});
});
$(document).on('click','.update-wishlist',function(){
    var id=$(this).data('wishlist-id'),btn=$(this);
    var q=$('#quantity-'+id).val(),c=$('#custom-details-'+id).val();
    btn.prop('disabled',true).text('Updating...');
    $.ajax({url:'php/update_wishlist.php',type:'POST',data:{wishlistId:id,quantity:q,customDetails:c,csrf_token:window.CSRF_TOKEN},dataType:'json',
        success:function(r){alert(r.success?'Updated!':('Failed: '+r.message));if(r.success)loadWishlist();btn.prop('disabled',false).text('Update Wishlist');},
        error:function(){alert('Error.');btn.prop('disabled',false).text('Update Wishlist');}});
});
$(document).on('click','.submit-order',function(){
    var id=$(this).data('wishlist-id'),pm=$('#payment-method-'+id).val(),btn=$(this);
    if(!pm){alert('Please select payment method');return;}
    btn.prop('disabled',true).text('Submitting...');
    $.ajax({url:'php/submit_order.php',type:'POST',data:{wishlistId:id,paymentMethod:pm,csrf_token:window.CSRF_TOKEN},dataType:'json',
        success:function(r){alert(r.success?'Order submitted!':('Failed: '+r.message));if(r.success){loadWishlist();loadOrders();}btn.prop('disabled',false).text('Submit Order');},
        error:function(){alert('Error.');btn.prop('disabled',false).text('Submit Order');}});
});
</script>
</body>
</html>