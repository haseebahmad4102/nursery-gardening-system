<?php
/**
 * One-click installer: creates the database, tables and demo data.
 * Safe to run multiple times (existing data is kept).
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'nursery_db');
define('DB_USER', 'root');
define('DB_PASS', '');

$messages = [];
$error = null;

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    $messages[] = 'Database "' . DB_NAME . '" is ready.';

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('customer','admin','expert') NOT NULL DEFAULT 'customer',
        phone VARCHAR(30) DEFAULT NULL,
        address VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(60) NOT NULL,
        description TEXT,
        care_guide TEXT,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        stock INT NOT NULL DEFAULT 0,
        image VARCHAR(10) NOT NULL DEFAULT '🌱',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total DECIMAL(10,2) NOT NULL DEFAULT 0,
        status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
        address VARCHAR(255) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT DEFAULT NULL,
        product_name VARCHAR(150) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        quantity INT NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        subject VARCHAR(200) NOT NULL,
        question TEXT NOT NULL,
        answer TEXT DEFAULT NULL,
        expert_id INT DEFAULT NULL,
        answered_at TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (expert_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS articles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        expert_id INT DEFAULT NULL,
        title VARCHAR(200) NOT NULL,
        category VARCHAR(60) NOT NULL DEFAULT 'Gardening Tips',
        content TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (expert_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $messages[] = 'All tables created successfully.';

    // ---- Seed demo data (only when the users table is empty) ----
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, address) VALUES (?,?,?,?,?,?)');
        $stmt->execute(['System Admin', 'admin@nursery.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin', '0300-0000001', 'GreenNest Head Office']);
        $adminId = (int)$pdo->lastInsertId();
        $stmt->execute(['Dr. Sara Khan', 'expert@nursery.com', password_hash('expert123', PASSWORD_DEFAULT), 'expert', '0300-0000002', 'GreenNest Research Wing']);
        $expertId = (int)$pdo->lastInsertId();
        $stmt->execute(['Ali Customer', 'customer@nursery.com', password_hash('customer123', PASSWORD_DEFAULT), 'customer', '0300-0000003', 'House 12, Garden Town, Lahore']);
        $customerId = (int)$pdo->lastInsertId();

        $products = [
            // name, category, description, care guide, price, stock, emoji
            ['Snake Plant',        'Indoor Plants',    'A hardy, air-purifying indoor plant that thrives on neglect. Perfect for beginners, offices and bedrooms.', 'Water once every 2-3 weeks. Tolerates low light but grows best in indirect bright light. Avoid over-watering.', 850, 25, '🌵'],
            ['Money Plant (Pothos)','Indoor Plants',   'Popular trailing plant believed to bring good luck. Grows easily in soil or water.', 'Keep in bright indirect light. Water when the top inch of soil is dry. Trim regularly for bushy growth.', 450, 40, '🌿'],
            ['Peace Lily',         'Indoor Plants',    'Elegant white blooms with glossy dark leaves. Excellent natural air purifier.', 'Keep soil slightly moist. Prefers shade or indirect light. Mist leaves in dry weather.', 950, 18, '🌼'],
            ['Rose Plant (Red)',   'Flowering Plants', 'Classic red rose bush that blooms throughout the season with fragrant flowers.', 'Needs 5-6 hours of direct sunlight daily. Water deeply twice a week. Prune after each flowering cycle.', 600, 30, '🌹'],
            ['Sunflower Plant',    'Flowering Plants', 'Bright, cheerful sunflowers that can grow up to 6 feet tall. Great for gardens and borders.', 'Full sun required. Water regularly and support tall stems with stakes.', 350, 22, '🌻'],
            ['Tulip Bulbs (5 pack)','Flowering Plants','Premium tulip bulbs in mixed colours, ready to plant for spring blooms.', 'Plant bulbs 15cm deep in autumn. Water after planting and keep soil well drained.', 750, 35, '🌷'],
            ['Hibiscus Plant',     'Outdoor Plants',   'Tropical flowering shrub with large vibrant blooms. Attracts butterflies.', 'Full sun to partial shade. Water daily in summer. Feed monthly with potassium-rich fertilizer.', 550, 20, '🌺'],
            ['Areca Palm',         'Outdoor Plants',   'Graceful feathery palm ideal for patios, lounges and entrances.', 'Bright filtered light. Keep soil lightly moist. Wipe fronds to remove dust.', 1500, 12, '🌴'],
            ['Bonsai Ficus',       'Outdoor Plants',   'Beautifully shaped miniature ficus tree, 3 years old, in a ceramic pot.', 'Bright indirect light. Water when topsoil is dry. Prune new shoots to maintain shape.', 3500, 8, '🌳'],
            ['Tomato Seeds',       'Seeds',            'High-yield hybrid tomato seeds. Approx. 50 seeds per packet.', 'Sow 0.5cm deep in seed trays. Germinates in 7-10 days. Transplant after 4 weeks.', 150, 100, '🍅'],
            ['Coriander Seeds',    'Seeds',            'Fast-growing aromatic herb seeds for kitchen gardens. 100g packet.', 'Sow directly in soil. Keep moist. Ready to harvest in 3-4 weeks.', 120, 80, '🌱'],
            ['Chilli Seeds',       'Seeds',            'Spicy green chilli seeds with excellent germination rate. Approx. 60 seeds.', 'Sow in warm soil. Needs full sun. Water moderately; avoid waterlogging.', 130, 90, '🌶️'],
            ['Basil (Tulsi) Plant', 'Herbs',           'Sacred basil plant known for its medicinal and culinary uses.', 'Needs 4-5 hours of sunlight. Water daily in summer, alternate days in winter. Pinch flowers to encourage leaves.', 250, 45, '🍃'],
            ['Mint Plant',         'Herbs',            'Fresh aromatic mint, perfect for chutneys, teas and drinks. Spreads quickly.', 'Partial shade. Keep soil consistently moist. Harvest regularly to promote growth.', 200, 50, '🌿'],
            ['Gardening Tool Kit', 'Gardening Tools',  '5-piece kit: trowel, pruner, weeder, cultivator and gloves in a carry bag.', 'Clean and dry tools after every use. Oil moving parts of the pruner monthly.', 1800, 15, '🧰'],
            ['Organic Compost 5kg','Gardening Tools',  '100% organic compost enriched with nutrients for healthy plant growth.', 'Mix 1 part compost with 3 parts soil. Reapply every 2-3 months.', 500, 60, '🍂'],
        ];
        $stmt = $pdo->prepare('INSERT INTO products (name, category, description, care_guide, price, stock, image) VALUES (?,?,?,?,?,?,?)');
        foreach ($products as $p) {
            $stmt->execute($p);
        }

        $articles = [
            ['10 Gardening Tips Every Beginner Should Know', 'Gardening Tips',
             "1. Start small - a few pots are easier to manage than a full garden.\n2. Know your sunlight: observe which spots get 6+ hours of sun.\n3. Water in the morning to reduce evaporation and fungal disease.\n4. Always check soil moisture before watering - overwatering kills more plants than underwatering.\n5. Use well-draining soil; add sand or perlite for potted plants.\n6. Feed plants monthly during the growing season.\n7. Remove dead leaves and flowers regularly (deadheading).\n8. Rotate indoor plants weekly so all sides get light.\n9. Learn your plant's native environment and try to mimic it.\n10. Be patient - plants take time, and every gardener loses a few!"],
            ['Summer Gardening Guide: Protecting Plants from Heat', 'Seasonal Guide',
             "Intense summer heat can stress even hardy plants. Here is how to protect your garden:\n\n- Water deeply early in the morning or after sunset. Avoid mid-day watering.\n- Apply a 2-3 inch layer of mulch to keep roots cool and retain moisture.\n- Move potted plants to shaded spots during heat waves.\n- Use a green shade net (40-50%) over delicate plants and vegetables.\n- Do not fertilize during extreme heat - plants cannot absorb nutrients when stressed.\n- Mist leafy plants in the evening to raise humidity.\n- Harvest vegetables promptly; heat makes them bitter if left too long."],
            ['How to Care for Indoor Plants', 'Plant Care',
             "Indoor plants brighten your home and purify the air. Keep them thriving with these basics:\n\nLight: Most houseplants prefer bright, indirect light. Direct sun through glass can scorch leaves.\n\nWatering: Push your finger one inch into the soil - water only if it feels dry. Ensure pots have drainage holes.\n\nHumidity: Kitchens and bathrooms suit humidity-loving plants. Elsewhere, mist leaves or use a pebble tray.\n\nCleaning: Dust blocks light absorption. Wipe leaves gently with a damp cloth every two weeks.\n\nRepotting: When roots emerge from drainage holes, repot into a container 2 inches wider with fresh potting mix."],
            ['Growing Your Own Kitchen Garden from Seeds', 'Gardening Tips',
             "Nothing beats cooking with vegetables and herbs you grew yourself.\n\n1. Choose easy crops first: coriander, mint, chillies, and tomatoes are ideal for beginners.\n2. Use seed trays or small pots with a light seed-starting mix.\n3. Sow seeds at a depth of roughly twice their size.\n4. Keep the soil moist (not soggy) until germination.\n5. Once seedlings have 4-6 true leaves, transplant them to bigger pots or beds.\n6. Feed with organic compost every 3-4 weeks.\n7. Harvest herbs frequently - the more you pick, the more they grow!"],
        ];
        $stmt = $pdo->prepare('INSERT INTO articles (expert_id, title, category, content) VALUES (?,?,?,?)');
        foreach ($articles as $a) {
            $stmt->execute([$expertId, $a[0], $a[1], $a[2]]);
        }

        // Sample answered question
        $pdo->prepare('INSERT INTO questions (user_id, subject, question, answer, expert_id, answered_at) VALUES (?,?,?,?,?,NOW())')
            ->execute([
                $customerId,
                'Yellow leaves on my money plant',
                'The leaves of my money plant are turning yellow and some are falling off. I water it every day. What am I doing wrong?',
                "Daily watering is the problem - money plants only need water when the top inch of soil is dry (usually once or twice a week). Yellow leaves are a classic sign of over-watering. Let the soil dry out completely, trim the yellow leaves, and make sure the pot has a drainage hole. It should recover in 2-3 weeks.",
                $expertId,
            ]);

        $messages[] = 'Demo data inserted (products, articles, sample users).';
    } else {
        $messages[] = 'Existing data found - seeding skipped.';
    }
} catch (PDOException $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installer - GreenNest Nursery</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:640px">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-3">🌿 GreenNest Nursery - Setup</h1>
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <strong>Installation failed:</strong> <?php echo htmlspecialchars($error); ?>
                    <hr>
                    Make sure MySQL is running in the XAMPP Control Panel, then refresh this page.
                </div>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <div class="alert alert-success py-2 mb-2">✔ <?php echo htmlspecialchars($m); ?></div>
                <?php endforeach; ?>
                <h2 class="h6 mt-4">Demo Accounts</h2>
                <table class="table table-bordered table-sm">
                    <thead class="table-light"><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead>
                    <tbody>
                        <tr><td>Admin</td><td>admin@nursery.com</td><td>admin123</td></tr>
                        <tr><td>Expert</td><td>expert@nursery.com</td><td>expert123</td></tr>
                        <tr><td>Customer</td><td>customer@nursery.com</td><td>customer123</td></tr>
                    </tbody>
                </table>
                <a class="btn btn-success w-100" href="index.php">Go to Website →</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
