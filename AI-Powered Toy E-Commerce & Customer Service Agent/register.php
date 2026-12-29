<?php
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/csrf.php';
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES); ?>">
    <title>Register - Smiles and Sunshine Toys</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <header>
        <div class="container">
            <h1>Smiles and Sunshine Toys</h1>
            <nav><ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="register.php">Register</a></li>
                <li><a href="#" id="loginLink">Login</a></li>
            </ul></nav>
        </div>
    </header>

    <main>
        <section class="registration">
            <h2>Create Account</h2>

            <div id="customer" class="tab-content active">
                <form id="customerForm">
                    <div class="form-group">
                        <label for="customerName">Name:</label>
                        <input type="text" id="customerName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="customerEmail">Email:</label>
                        <input type="email" id="customerEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="customerPhone">Phone Number:</label>
                        <input type="tel" id="customerPhone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="customerPassword">Password (≥ 8 chars):</label>
                        <input type="password" id="customerPassword" name="password" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password:</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" required minlength="8">
                    </div>

                    <div class="form-group checkbox-group">
                        <label class="custom-checkbox" for="customerTerms">
                            <input type="checkbox" id="customerTerms" name="terms" required>
                            <span>I agree to the terms and conditions</span>
                        </label>
                    </div>

                    <button type="submit" class="btn">Register</button>
                </form>

                <p style="margin-top:1.5rem; font-size:0.9rem; color:#666;">
                    Already registered but not verified?
                    <a href="#" id="resendLink">Resend verification email</a>
                </p>
            </div>
        </section>
    </main>

    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Login</h2>
            <form id="loginForm">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="userType">User Type:</label>
                    <select id="userType" name="userType" required>
                        <option value="customer">Customer</option>
                        <option value="sales">Sales Staff</option>
                    </select>
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
        </div>
    </div>

    <footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys Limited</p></div></footer>

    <script>
        window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

        $(document).ready(function() {
            $('#loginLink').click(function(e) { e.preventDefault(); $('#loginModal').show(); });
            $('.close').click(function() { $('#loginModal').hide(); });
            $(window).click(function(e) { if ($(e.target).is('#loginModal')) $('#loginModal').hide(); });

            $('#customerForm').submit(function(e) {
                e.preventDefault();
                if ($('#customerPassword').val() !== $('#confirmPassword').val()) {
                    alert('Passwords do not match!'); return;
                }
                if (!$('#customerTerms').is(':checked')) {
                    alert('Please agree to the terms and conditions!'); return;
                }

                var $btn = $(this).find('button[type="submit"]');
                if ($btn.prop('disabled')) return;
                $btn.prop('disabled', true).text('Registering...');

                $.ajax({
                    url: 'php/register.php',
                    type: 'POST',
                    data: $(this).serialize() + '&csrf_token=' + encodeURIComponent(window.CSRF_TOKEN),
                    dataType: 'json',
                    success: function(res) {
                        alert(res.message);
                        if (res.success) {
                            window.location.href = 'index.php';
                        }
                    },
                    error: function() {
                        alert('Registration error.');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('Register');
                    }
                });
            });

            $('#resendLink').click(function(e) {
                e.preventDefault();
                var email = prompt('Enter your registered email:');
                if (!email) return;
                $.ajax({
                    url: 'php/resend_verification.php',
                    type: 'POST',
                    data: { email: email, csrf_token: window.CSRF_TOKEN },
                    dataType: 'json',
                    success: function(r) { alert(r.message); }
                });
            });

            $('#loginForm').submit(function(e) {
                e.preventDefault();
                $.ajax({
                    url: 'php/login.php',
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(r) {
                        if (r.success) {
                            alert('Login successful!');
                            window.location.href = r.userType === 'customer' ? 'customer_dashboard.php' : 'sales_dashboard.php';
                        } else if (r.needs_verification) {
                            if (confirm(r.message + '\n\nResend verification email now?')) {
                                $.ajax({
                                    url: 'php/resend_verification.php',
                                    type: 'POST',
                                    data: { email: $('#email').val(), csrf_token: window.CSRF_TOKEN },
                                    success: function(x) { alert(x.message); }
                                });
                            }
                        } else {
                            alert('Login failed: ' + r.message);
                        }
                    },
                    error: function() { alert('Login error.'); }
                });
            });
        });
    </script>
</body>
</html>
