<?php
require '../accounts_cart/auth.php';   // login Nour
require_login('customer');             // eli mesh logged in, BARA!

$user_id = (int) $_SESSION['user_id'];
$message = "";
$order_done = isset($_SESSION['order_done']); 
unset($_SESSION['order_done']);
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $card_number = $_POST['card_number'];
    $expiry = $_POST['expiry'];  //m3mola ka year-month

    //Card validation, hal 16 digit? (el standard)
    if (!preg_match('/^[0-9]{16}$/', $card_number)) {
        $message = "Card number must be 16 digits.";
    }
    //Expiry date validation (hal fel past? da eli yehmne)
    elseif (!preg_match('/\A[0-9]{4}-(0[1-9]|1[0-2])\z/', $expiry) || $expiry < date('Y-m')) {
        $message = "Card is expired.";
    }
    //Kolo tmam? RUN EL SQL
    else {
        try {
            mysqli_query($connection, "CALL Checkout($user_id)");
            $_SESSION['order_done'] = true; 
            header("Location: checkout.php");   // reload the page ka normal visit, fa Back/reload mesh hat-resend el form
            exit;
        } catch (mysqli_sql_exception $error) {
            $message = "Checkout failed: " . $error->getMessage();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout</title>
    <link rel="icon" type="image/png" href="../favicon.png">
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
</head>
<body>
    <div class="checkout-box">
        <?php renderBookstorePageHeader('Checkout'); ?>

        <?php
        $card_error = ($message == "Card number must be 16 digits.") ? $message : "";
        $expiry_error = ($message == "Card is expired.") ? $message : "";
        ?>

        <?php if ($message != "" && $card_error == "" && $expiry_error == "") { ?>
            <div class="message <?php echo ($message == "Order successful!") ? 'success' : 'failed'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="post">
            <label>Card number</label>
            <?php if ($card_error != "") { ?>
                <div class="error"><?php echo htmlspecialchars($card_error); ?></div>
            <?php } ?>
            <input type="text" name="card_number" maxlength="16">

            <label>Expiry date</label>
            <?php if ($expiry_error != "") { ?>
                <div class="error"><?php echo htmlspecialchars($expiry_error); ?></div>
            <?php } ?>
            <input type="month" name="expiry">

            <input type="submit" value="Validate" class="validate-button">
        </form>
    </div>

    <?php if ($order_done) { ?>
        <div class="modal-overlay">
            <div class="modal-box">
                <h3>Order successful!</h3>
                <p>Thank you for your purchase.</p>
                <a href="order_history.php" class="modal-button">Check past orders</a>
                <a href="../accounts_cart/books.php" class="modal-button modal-button-light">Return to main page</a>
            </div>
        </div>
    <?php } ?>
</body>
</html>