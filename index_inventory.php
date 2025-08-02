<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// DB Config
$servername = "127.0.0.1";
$username = "root";
$password = "";
$database = "pos_new";

// DB Connection
$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Set response type
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    header('Content-Type: application/json');

    switch ($action) {
        // 🔹 Fetch unique categories
        case 'get_categories':
            $result = $conn->query("SELECT DISTINCT category FROM inventory");
            $categories = [];

            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['category'];
            }

            echo json_encode($categories);
            break;

        // 🔹 Fetch items (all or by category)
        case 'get_items':
            $category = $_GET['category'] ?? '';

            if (!empty($category)) {
                $stmt = $conn->prepare("SELECT * FROM inventory WHERE category = ?");
                $stmt->bind_param("s", $category);
            } else {
                $stmt = $conn->prepare("SELECT * FROM inventory");
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $items = [];

            while ($row = $result->fetch_assoc()) {
                $items[] = [
                    'id' => $row['id'],
                    'category' => $row['category'],
                    'name' => $row['name'],
                    'price' => $row['price'],
                    'image_path' => $row['image_path']
                ];
            }

            echo json_encode($items);
            $stmt->close();
            break;

        default:
            echo json_encode(["error" => "❌ Invalid or missing action."]);
            break;
    }
}
elseif ($method === 'POST' && $action === 'insert_item') {
    header('Content-Type: text/plain');

    // 🔒 Validate inputs
    if (
        !isset($_POST['category']) || empty(trim($_POST['category'])) ||
        !isset($_POST['name']) || empty(trim($_POST['name'])) ||
        !isset($_POST['price']) || !is_numeric($_POST['price']) ||
        !isset($_FILES['image'])
    ) {
        echo "❌ Invalid input. Please fill all fields.";
        exit;
    }

    // Clean inputs
    $category = htmlspecialchars(trim($_POST['category']));
    $name = htmlspecialchars(trim($_POST['name']));
    $price = floatval($_POST['price']);

    // File handling
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $image = $_FILES['image'];
    $fileExt = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($fileExt, $allowedExt)) {
        echo "❌ Only JPG, JPEG, PNG, and GIF are allowed.";
        exit;
    }

    if ($image['size'] > 2 * 1024 * 1024) {
        echo "❌ Image must be under 2MB.";
        exit;
    }

    $newFileName = uniqid('img_', true) . '.' . $fileExt;
    $imagePath = $uploadDir . $newFileName;

    if (!move_uploaded_file($image['tmp_name'], $imagePath)) {
        echo "❌ Failed to upload image.";
        exit;
    }

    // Insert into DB
    $stmt = $conn->prepare("INSERT INTO inventory (category, name, price, image_path) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssds", $category, $name, $price, $imagePath);
        if ($stmt->execute()) {
            echo "✅ Item inserted successfully!";
        } else {
            echo "❌ Insert error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "❌ DB prepare failed: " . $conn->error;
    }
}
else {
    header('Content-Type: application/json');
    echo json_encode(["error" => "❌ Invalid method or missing action."]);
}

$conn->close();
?>
