
<?php
session_start();
include '../config/database.php';

$message = "";

if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message'];
    unset($_SESSION['admin_message']);
}

// ADD FOOD ITEM
if (isset($_POST['add_food'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $category = trim($_POST['category']);
    $image = trim($_POST['image']);

    $duplicate_check = $conn->prepare(
        "SELECT id FROM food_items
         WHERE name = ?
           AND COALESCE(description, '') = ?
           AND price = ?
           AND COALESCE(category, '') = ?
           AND COALESCE(image, '') = ?
         LIMIT 1"
    );
    $duplicate_check->bind_param("ssdss", $name, $description, $price, $category, $image);
    $duplicate_check->execute();

    if ($duplicate_check->get_result()->num_rows > 0) {
        $message = "This food item already exists.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO food_items (name, description, price, category, image)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param("ssdss", $name, $description, $price, $category, $image);

        if ($stmt->execute()) {
            $message = "Food item added successfully!";
        } else {
            $message = "Error adding food item.";
        }
    }

    $_SESSION['admin_message'] = $message;
    header("Location: index.php");
    exit;
}

// DELETE FOOD ITEM
if (isset($_POST['delete_food'])) {
    $id = (int) $_POST['food_id'];

    $stmt = $conn->prepare("DELETE FROM food_items WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Food item deleted successfully!";
    }
}

// UPDATE FOOD ITEM
if (isset($_POST['update_food'])) {
    $id = (int) $_POST['food_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $category = trim($_POST['category']);
    $image = trim($_POST['image']);

    $stmt = $conn->prepare(
        "UPDATE food_items
         SET name=?, description=?, price=?, category=?, image=?
         WHERE id=?"
    );

    $stmt->bind_param("ssdssi", $name, $description, $price, $category, $image, $id);

    if ($stmt->execute()) {
        $message = "Food item updated successfully!";
    }
}

// GET FOOD ITEM FOR EDITING
$edit_food = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM food_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit_food = $stmt->get_result()->fetch_assoc();
}

// GET ALL FOOD ITEMS
$result = $conn->query("SELECT * FROM food_items ORDER BY id DESC");

// GET RECENT ORDERS WITH THEIR FOOD ITEMS
$orders_result = $conn->query("SELECT o.id, o.order_date, o.total_amount, o.status,
        GROUP_CONCAT(CONCAT(COALESCE(f.name, 'Removed item'), ' × ', oi.quantity)
                     ORDER BY oi.id SEPARATOR ', ') AS items
    FROM orders AS o
    LEFT JOIN order_items AS oi ON oi.order_id = o.id
    LEFT JOIN food_items AS f ON f.id = oi.food_id
    GROUP BY o.id, o.order_date, o.total_amount, o.status
    ORDER BY o.order_date DESC, o.id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMMUNE Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
        .admin-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 25px;
        }

        .admin-form {
            background: #252525;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 35px;
        }

        .admin-form input,
        .admin-form textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: none;
            border-radius: 5px;
        }

        .admin-form button,
        .action-btn {
            padding: 10px 18px;
            background: #e6a23c;
            color: #111;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: #252525;
        }

        .admin-table th,
        .admin-table td {
            padding: 13px;
            border: 1px solid #444;
            text-align: left;
        }

        .admin-table th {
            color: #e6a23c;
        }

        .admin-table a {
            color: #e6a23c;
        }

        .delete-btn {
            background: #c0392b;
            color: white;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 4px;
        }

        .message {
            color: #e6a23c;
            margin-bottom: 20px;
        }

        .orders-table-wrap {
            overflow-x: auto;
            margin-bottom: 30px;
        }
    </style>
</head>

<body>

<div class="admin-container">

    <h1 style="color:#e6a23c;">IMMUNE Restaurant Admin</h1>
    <p>Manage your restaurant food menu.</p>

    <br>

    <?php if ($message != "") { ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <div class="admin-form">

        <h2>
            <?php echo $edit_food ? "Edit Food Item" : "Add New Food Item"; ?>
        </h2>

        <form method="POST">

            <?php if ($edit_food) { ?>
                <input type="hidden" name="food_id"
                       value="<?php echo $edit_food['id']; ?>">
            <?php } ?>

            <input type="text" name="name"
                   placeholder="Food Name"
                   value="<?php echo htmlspecialchars($edit_food['name'] ?? ''); ?>"
                   required>

            <textarea name="description"
                      placeholder="Food Description"
                      required><?php echo htmlspecialchars($edit_food['description'] ?? ''); ?></textarea>

            <input type="number" name="price"
                   placeholder="Price"
                   min="0.01" step="0.01"
                   value="<?php echo htmlspecialchars($edit_food['price'] ?? ''); ?>"
                   required>

            <input type="text" name="category"
                   placeholder="Category"
                   value="<?php echo htmlspecialchars($edit_food['category'] ?? ''); ?>"
                   required>

            <input type="text" name="image"
                   placeholder="Image filename (example: dish-food-flatlay.jpg)"
                   value="<?php echo htmlspecialchars($edit_food['image'] ?? ''); ?>"
                   required>

            <?php if ($edit_food) { ?>
                <button type="submit" name="update_food">
                    Update Food
                </button>
                <a href="index.php">Cancel</a>
            <?php } else { ?>
                <button type="submit" name="add_food">
                    Add Food
                </button>
            <?php } ?>

        </form>
    </div>

    <h2 style="color:#e6a23c;">Food Items</h2>

    <br>

    <table class="admin-table">

        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Price</th>
            <th>Category</th>
            <th>Actions</th>
        </tr>

        <?php while ($food = $result->fetch_assoc()) { ?>

            <tr>
                <td><?php echo $food['id']; ?></td>

                <td>
                    <?php echo htmlspecialchars($food['name']); ?>
                </td>

                <td>
                    ₹<?php echo number_format($food['price'], 2); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($food['category']); ?>
                </td>

                <td>
                    <a href="index.php?edit=<?php echo $food['id']; ?>">
                        Edit
                    </a>

                    <form method="POST" style="display:inline;"
                          onsubmit="return confirm('Delete this food item?');">

                        <input type="hidden" name="food_id"
                               value="<?php echo $food['id']; ?>">

                        <button type="submit" name="delete_food"
                                class="delete-btn">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>

        <?php } ?>

    </table>

    <br>
    <h2 style="color:#e6a23c;">Customer Orders</h2>
    <br>

    <div class="orders-table-wrap">
        <table class="admin-table">
            <tr>
                <th>Order #</th>
                <th>Date</th>
                <th>Items</th>
                <th>Total</th>
                <th>Status</th>
            </tr>

            <?php if ($orders_result->num_rows > 0) { ?>
                <?php while ($order = $orders_result->fetch_assoc()) { ?>
                    <tr>
                        <td>#<?php echo (int) $order['id']; ?></td>
                        <td><?php echo htmlspecialchars($order['order_date'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($order['items'] ?: 'No item details'); ?></td>
                        <td>₹<?php echo number_format((float) $order['total_amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($order['status'] ?? 'Pending'); ?></td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="5">No orders have been placed yet.</td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <br>
    <a href="../index.php" style="color:#e6a23c;">
        Back to Website
    </a>

</div>

</body>
</html>
