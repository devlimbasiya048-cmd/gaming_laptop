<?php
require_once 'db_connection.php';

try {
    // Create page_content table
    $sql_pages = "CREATE TABLE IF NOT EXISTS page_content (
        id INT PRIMARY KEY AUTO_INCREMENT,
        page_slug VARCHAR(50) UNIQUE NOT NULL,
        page_title VARCHAR(255) NOT NULL,
        page_content LONGTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql_pages)) {
        echo "✅ page_content table created/exists<br>";
    } else {
        echo "❌ Error creating page_content: " . $conn->error . "<br>";
    }

    // Create sliders table
    $sql_sliders = "CREATE TABLE IF NOT EXISTS sliders (
        id INT PRIMARY KEY AUTO_INCREMENT,
        image_path VARCHAR(255) NOT NULL,
        image_title VARCHAR(255),
        is_active BOOLEAN DEFAULT TRUE,
        order_position INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql_sliders)) {
        echo "✅ sliders table created/exists<br>";
    } else {
        echo "❌ Error creating sliders: " . $conn->error . "<br>";
    }

    // Create contact_messages table
    $sql_contacts = "CREATE TABLE IF NOT EXISTS contact_messages (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        message LONGTEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql_contacts)) {
        echo "✅ contact_messages table created/exists<br>";
    } else {
        echo "❌ Error creating contact_messages: " . $conn->error . "<br>";
    }

    // Create site_settings table
    $sql_settings = "CREATE TABLE IF NOT EXISTS site_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value LONGTEXT,
        setting_type VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql_settings)) {
        echo "✅ site_settings table created/exists<br>";
    } else {
        echo "❌ Error creating site_settings: " . $conn->error . "<br>";
    }

    // Insert default content if not exists
    $check_about = $conn->query("SELECT id FROM page_content WHERE page_slug = 'about'");
    if ($check_about->num_rows == 0) {
        $conn->query("INSERT INTO page_content (page_slug, page_title, page_content) VALUES 
        ('about', 'About Us', 'Welcome to Gaming PC. We are dedicated to providing high-quality gaming laptops and accessories to gamers worldwide.')");
        echo "✅ Default About Us content inserted<br>";
    }

    $check_mission = $conn->query("SELECT id FROM page_content WHERE page_slug = 'mission'");
    if ($check_mission->num_rows == 0) {
        $conn->query("INSERT INTO page_content (page_slug, page_title, page_content) VALUES 
        ('mission', 'Our Mission', 'Our mission is to deliver exceptional gaming laptops with cutting-edge technology and outstanding customer service.')");
        echo "✅ Default Mission content inserted<br>";
    }

    $check_vision = $conn->query("SELECT id FROM page_content WHERE page_slug = 'vision'");
    if ($check_vision->num_rows == 0) {
        $conn->query("INSERT INTO page_content (page_slug, page_title, page_content) VALUES 
        ('vision', 'Our Vision', 'To be the leading provider of gaming laptops, enabling gamers to experience peak performance and innovation.')");
        echo "✅ Default Vision content inserted<br>";
    }

    // Insert default contact settings
    $check_contact = $conn->query("SELECT id FROM site_settings WHERE setting_key = 'contact_email'");
    if ($check_contact->num_rows == 0) {
        $conn->query("INSERT INTO site_settings (setting_key, setting_value, setting_type) VALUES 
        ('contact_email', 'support@gamingpc.com', 'text')");
        $conn->query("INSERT INTO site_settings (setting_key, setting_value, setting_type) VALUES 
        ('contact_phone', '+1-800-GAMING-1', 'text')");
        $conn->query("INSERT INTO site_settings (setting_key, setting_value, setting_type) VALUES 
        ('contact_address', '2nd Floor, near Indira circle, Rajkot, Gujarat', 'text')");
        echo "✅ Default contact settings inserted<br>";
    }

    echo "<br><strong style='color: green;'>✅ Migration completed successfully!</strong><br>";
    echo "You can now delete this file.";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
