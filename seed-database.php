<?php
/**
 * Database Seeding Script
 * Adds minimal but realistic data to all tables
 * Run once to populate the database
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db-init.php';

echo "🌱 Starting database seeding...\n\n";

try {
    // 1. SEED USERS TABLE
    echo "📝 Seeding users...\n";
    
    // Admin user
    $adminPassword = 'Admin@123';
    $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password, role, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute(['Administrator', 'admin@processingchamber.com', $adminHash, 'admin']);
        echo "  ✓ Admin user created\n";
        echo "     Email: admin@processingchamber.com\n";
        echo "     Password: Admin@123\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'unique') !== false) {
            echo "  ~ Admin user already exists\n";
        } else {
            throw $e;
        }
    }
    
    // Sample customer users
    $customers = [
        ['John Doe', 'john@example.com', 'customer'],
        ['Jane Smith', 'jane@example.com', 'customer'],
    ];
    
    foreach ($customers as [$name, $email, $role]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, role, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $customerPass = password_hash('Password123', PASSWORD_DEFAULT);
            $stmt->execute([$name, $email, $customerPass, $role]);
            echo "  ✓ Customer: $email\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "  ~ Customer $email already exists\n";
            }
        }
    }
    
    // 2. SEED CATEGORIES TABLE
    echo "\n📁 Seeding categories...\n";
    
    $categories = [
        ['Processors', 'CPU processors from Intel and AMD', null],
        ['Motherboards', 'High performance motherboards', null],
        ['Memory', 'RAM modules for gaming and workstations', null],
        ['Storage', 'SSDs and HDDs', null],
        ['Graphics Cards', 'NVIDIA and AMD GPUs', null],
        ['Power Supplies', 'Reliable PSU units', null],
        ['Cooling', 'CPU and case cooling solutions', null],
        ['Monitors', 'Gaming and professional monitors', null],
        ['Peripherals', 'Keyboards, mice, and headsets', null],
        ['Cases', 'PC cases and chassis', null],
    ];
    
    $categoryIds = [];
    foreach ($categories as [$name, $desc, $parent]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO categories (name, description, parent_id, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $desc, $parent]);
            $categoryIds[$name] = $pdo->lastInsertId();
            echo "  ✓ $name\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                $stmt->execute([$name]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $categoryIds[$name] = $row['id'];
                echo "  ~ $name (already exists)\n";
            }
        }
    }
    
    // 3. SEED PRODUCTS TABLE
    echo "\n🛒 Seeding products...\n";
    
    $products = [
        ['Intel Core i9-13900K', 'High-end gaming and workstation processor', 68999, 'Processors', 15, 'https://via.placeholder.com/300x300?text=i9-13900K', 1],
        ['AMD Ryzen 7 7700X', 'Excellent multi-core performance', 34999, 'Processors', 12, 'https://via.placeholder.com/300x300?text=Ryzen7', 1],
        ['ASUS ROG STRIX Z790', 'Premium gaming motherboard', 42999, 'Motherboards', 8, 'https://via.placeholder.com/300x300?text=Z790', 0],
        ['Kingston Fury Beast 32GB', '32GB DDR5 RAM kit', 12999, 'Memory', 25, 'https://via.placeholder.com/300x300?text=RAM32GB', 1],
        ['Samsung 990 Pro 2TB', 'Ultra-fast NVMe SSD', 22999, 'Storage', 18, 'https://via.placeholder.com/300x300?text=990Pro', 1],
        ['NVIDIA RTX 4070 Ti', 'High-end gaming GPU', 89999, 'Graphics Cards', 5, 'https://via.placeholder.com/300x300?text=4070Ti', 1],
        ['Corsair RM1000e 1000W', 'Gold-rated modular PSU', 16999, 'Power Supplies', 20, 'https://via.placeholder.com/300x300?text=RM1000e', 0],
        ['Noctua NH-D15', 'Premium air cooler', 8999, 'Cooling', 30, 'https://via.placeholder.com/300x300?text=NH-D15', 1],
        ['LG 27GP850', '27" 1440p 144Hz Gaming Monitor', 26999, 'Monitors', 12, 'https://via.placeholder.com/300x300?text=27GP850', 0],
        ['Logitech G Pro X', 'Gaming mouse and keyboard combo', 9999, 'Peripherals', 50, 'https://via.placeholder.com/300x300?text=ProX', 1],
    ];
    
    foreach ($products as [$name, $desc, $price, $catName, $stock, $img, $featured]) {
        try {
            $catId = $categoryIds[$catName] ?? 1;
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, price, category_id, stock, image_url, featured, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $desc, $price, $catId, $stock, $img, $featured]);
            echo "  ✓ $name (₹$price)\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "  ~ $name (already exists)\n";
            } else {
                throw $e;
            }
        }
    }
    
    // 4. SEED ACCESSORIES TABLE
    echo "\n🎮 Seeding accessories...\n";
    
    $accessories = [
        ['Cable Management', 'Cables, connectors, and management solutions'],
        ['Thermal Paste', 'High-quality thermal paste for cooling'],
        ['Adapters', 'Various computer adapters and converters'],
    ];
    
    $accessoryIds = [];
    foreach ($accessories as [$name, $desc]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO accessories (name, description, created_at) 
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$name, $desc]);
            $accessoryIds[$name] = $pdo->lastInsertId();
            echo "  ✓ $name\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $stmt = $pdo->prepare("SELECT id FROM accessories WHERE name = ?");
                $stmt->execute([$name]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $accessoryIds[$name] = $row['id'];
                echo "  ~ $name (already exists)\n";
            }
        }
    }
    
    // 5. SEED ACCESSORY PRODUCTS
    echo "\n📦 Seeding accessory products...\n";
    
    $accProducts = [
        [1, 'HDMI 2.1 Cable 3m', 899, 10, 'https://via.placeholder.com/300x300?text=HDMI'],
        [1, 'USB-C Cable 2m', 499, 15, 'https://via.placeholder.com/300x300?text=USB-C'],
        [2, 'Arctic MX-6 Thermal Paste', 599, 20, 'https://via.placeholder.com/300x300?text=ThermalPaste'],
        [3, 'DisplayPort to HDMI Adapter', 1299, 8, 'https://via.placeholder.com/300x300?text=Adapter'],
    ];
    
    foreach ($accProducts as [$accId, $name, $price, $stock, $img]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO accessory_products (accessory_id, name, price, stock, image_url, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$accId, $name, $price, $stock, $img]);
            echo "  ✓ $name (₹$price)\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "  ~ $name (already exists)\n";
            }
        }
    }
    
    // 6. SEED EMAIL TEMPLATES
    echo "\n✉️  Seeding email templates...\n";
    
    $templates = [
        [
            'OTP Verification',
            'Your Verification Code',
            '<p>Hi {{name}},</p><p>Your verification code for <strong>{{site_name}}</strong> is:</p><p><h2>{{otp}}</h2></p><p>This code expires in 10 minutes.</p>'
        ],
        [
            'Welcome Email',
            'Welcome to ' . SITE_NAME,
            '<p>Hi {{name}},</p><p>Welcome to <strong>{{site_name}}</strong>! We are excited to have you on board.</p><p>Start shopping today and enjoy amazing deals on computer hardware.</p>'
        ],
        [
            'Password Reset',
            'Reset Your Password',
            '<p>Hi {{name}},</p><p>Click the link below to reset your password:</p><p><a href="{{reset_link}}">Reset Password</a></p><p>This link expires in 1 hour.</p>'
        ],
    ];
    
    foreach ($templates as [$name, $subject, $body]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO email_templates (template_key, subject, html_body, text_body, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([strtolower(str_replace(' ', '_', $name)), $subject, $body, $body]);
            echo "  ✓ $name\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "  ~ $name (already exists)\n";
            } else {
                throw $e;
            }
        }
    }
    
    // 7. SEED OFFERS
    echo "\n🎁 Seeding offers...\n";
    
    $offers = [
        ['Black Friday Sale', 'Get up to 30% off on selected items', 30, 'percentage', null, null],
        ['New Year Special', 'Flat 15% discount on all products', 15, 'percentage', null, null],
        ['Student Discount', '10% off for all students', 10, 'percentage', null, null],
    ];
    
    foreach ($offers as [$name, $desc, $value, $type, $start, $end]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO offers (name, description, discount_value, discount_type, start_date, end_date, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $desc, $value, $type, $start, $end]);
            echo "  ✓ $name ($value% off)\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "  ~ $name (already exists)\n";
            }
        }
    }
    
    // 8. SEED DELIVERY LOCATIONS
    echo "\n🚚 Seeding delivery locations...\n";
    
    $states = [
        ['Maharashtra', 'Mumbai', '400001', true],
        ['Maharashtra', 'Pune', '411001', true],
        ['Karnataka', 'Bangalore', '560001', true],
        ['Delhi', 'Delhi', '110001', true],
        ['Uttar Pradesh', 'Noida', '201301', true],
        ['Telangana', 'Hyderabad', '500001', true],
    ];
    
    foreach ($states as [$state, $city, $pincode, $deliverable]) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO delivery_locations (state, city, pincode, deliverable, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$state, $city, $pincode, $deliverable ? 1 : 0]);
            echo "  ✓ $city, $state ($pincode)\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "  ~ $city, $state (already exists)\n";
            }
        }
    }
    
    echo "\n✅ Database seeding completed successfully!\n\n";
    
    echo "🔐 DEFAULT ADMIN CREDENTIALS:\n";
    echo "   Email: admin@processingchamber.com\n";
    echo "   Password: Admin@123\n\n";
    
    echo "📊 Sample data added:\n";
    echo "   ✓ 1 Admin user\n";
    echo "   ✓ 2 Customer users\n";
    echo "   ✓ 10 Product categories\n";
    echo "   ✓ 10 Products\n";
    echo "   ✓ 3 Accessories with 4 accessory products\n";
    echo "   ✓ 3 Email templates\n";
    echo "   ✓ 3 Offers\n";
    echo "   ✓ 6 Delivery locations\n\n";
    
} catch (Exception $e) {
    echo "❌ Seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}
