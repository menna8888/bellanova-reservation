<?php
$dsn = "mysql:host=localhost;dbname=BellaNova;charset=utf8mb4";
$user = "root";
$pass = "";

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$message = "";
$messageType = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {

        $customer_name = trim($_POST["customer_name"]);
        $customer_phone = trim($_POST["customer_phone"]);
        $customer_address = trim($_POST["customer_address"]);
        $table_id = $_POST["table_id"];
        $res_date = $_POST["res_date"];
        $res_time = $_POST["res_time"];

        if (!$customer_name || !$customer_phone || !$customer_address) {
            throw new Exception("Please fill all fields correctly.");
        }

        /* ===============================
           🧠 BUSINESS RULES
        =============================== */

        $opening_time = "10:00";
        $closing_time = "23:00";
        $closed_day = "Monday";

        $day_name = date("l", strtotime($res_date));

        // check closed day
        if ($day_name === $closed_day) {
            throw new Exception("Sorry, the restaurant is closed on Mondays.");
        }

        // FIXED TIME CHECK (REAL COMPARISON)
        $open = strtotime($opening_time);
        $close = strtotime($closing_time);
        $time = strtotime($res_time);

        if ($time < $open || $time > $close) {
            throw new Exception("Invalid time ❌ Please choose between 10:00 AM and 11:00 PM.");
        }

        /* ===============================
           DB TRANSACTION
        =============================== */

        $pdo->beginTransaction();

        // prevent duplicate booking same table/time
        $check = $pdo->prepare("
            SELECT COUNT(*) 
            FROM reservations 
            WHERE table_id = ? 
            AND res_date = ? 
            AND res_time = ?
        ");
        $check->execute([$table_id, $res_date, $res_time]);

        if ($check->fetchColumn() > 0) {
            throw new Exception("This table is already booked at this time.");
        }

        // insert customer
        $stmt = $pdo->prepare("
            INSERT INTO customers (customer_name, customer_phone, customer_address)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$customer_name, $customer_phone, $customer_address]);

        $customer_id = $pdo->lastInsertId();

        // insert reservation
        $stmt = $pdo->prepare("
            INSERT INTO reservations (customer_id, table_id, res_date, res_time)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$customer_id, $table_id, $res_date, $res_time]);

        $pdo->commit();

        $message = "Reservation created successfully 🎉";
        $messageType = "success";

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = "Database error. Please try again.";
        $messageType = "error";

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = $e->getMessage();
        $messageType = "error";
    }
}

/* ===============================
   FETCH AVAILABLE TABLES
=============================== */
$tables = $pdo->query("
    SELECT table_id, capacity
    FROM restaurant_tables
    WHERE tables_status = 'Available'
")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>BellaNova Restaurant</title>

    <style>
        body {
            margin: 0;
            font-family: Arial;
            background: url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4') no-repeat center center fixed;
            background-size: cover;
        }

        .overlay {
            background: rgba(0,0,0,0.75);
            min-height: 100vh;
            padding: 30px;
            color: white;
        }

        h1 {
            text-align: center;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            background: #ff9800;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }

        .btn:hover {
            background: #e68900;
        }

        .card {
            background: white;
            color: black;
            max-width: 500px;
            margin: 20px auto;
            padding: 20px;
            border-radius: 12px;
            display: none;
            overflow: hidden
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin: 5px 0 10px;
        }

        .message {
            text-align: center;
            padding: 12px;
            width: 60%;
            margin: 10px auto;
            border-radius: 10px;
            font-weight: bold;
        }

        .success {
            background: #4CAF50;
            color: white;
        }

        .error {
            background: #f44336;
            color: white;
        }

        .notice {
            background: #fff3cd;
            color: #856404;
            padding: 12px;
            border-radius: 10px;
            margin: 15px auto;
            width: 60%;
            font-size: 14px;
        }
    </style>

    <script>
        function toggleForm() {
            let f = document.getElementById("reserve");
            f.style.display = (f.style.display === "block") ? "none" : "block";
        }
    </script>
</head>

<body>

<div class="overlay">

    <h1>🍽 BellaNova Restaurant</h1>

    <div style="text-align:center;">
        <button class="btn" onclick="toggleForm()">Book Table</button>
    </div>

    <!-- NOTICE -->
    <div class="notice">
        ⏰ Working Hours: 10:00 AM → 11:00 PM <br>
        📅 Closed Day: Monday <br>
        ⚠️ Reservations outside working hours will be rejected automatically
    </div>

    <?php if ($message): ?>
        <div class="message <?= $messageType ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div id="reserve" class="card">

        <h2>Reserve a Table</h2>

        <form method="POST">

            <label>Name</label>
            <input type="text" name="customer_name" required>

            <label>Phone</label>
            <input type="text" name="customer_phone" required>

            <label>Address</label>
            <input type="text" name="customer_address" required>

            <label>Table</label>
            <select name="table_id" required>
                <option value="">Select table</option>
                <?php foreach ($tables as $t): ?>
                    <option value="<?= $t['table_id'] ?>">
                        Table <?= $t['table_id'] ?> (<?= $t['capacity'] ?> people)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Date</label>
            <input type="date" name="res_date" min="<?= date('Y-m-d') ?>" required>

            <label>Time</label>
            <input type="time" name="res_time" required>

            <button class="btn" type="submit">Confirm Reservation</button>

        </form>
    </div>

</div>

</body>
</html>