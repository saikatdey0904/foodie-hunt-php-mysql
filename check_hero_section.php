<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "foodie_hunt";

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "Connected successfully to database: $database<br><br>";

// Function to check if table exists
function tableExists($conn, $tableName) {
    $sql = "SHOW TABLES LIKE '$tableName'";
    $result = mysqli_query($conn, $sql);
    return mysqli_num_rows($result) > 0;
}

// Check if hero_section table exists
if (!tableExists($conn, 'hero_section')) {
    echo "Table 'hero_section' does not exist. Creating table...<br>";
    
    // Create hero_section table
    $createTableSQL = "CREATE TABLE hero_section (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        subtitle TEXT,
        background_image VARCHAR(500),
        button_text VARCHAR(100) DEFAULT 'Order Now',
        button_link VARCHAR(255) DEFAULT 'Order.php',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($conn, $createTableSQL)) {
        echo "Table 'hero_section' created successfully!<br>";
        
        // Insert default hero section data
        $insertDefaultSQL = "INSERT INTO hero_section (title, subtitle, background_image) VALUES (
            'Welcome to Foodie Hunt',
            'Discover the finest culinary experiences with exceptional taste and quality ingredients.',
            'uploads/hero-bg.jpg'
        )";
        
        if (mysqli_query($conn, $insertDefaultSQL)) {
            echo "Default hero section data inserted successfully!<br><br>";
        } else {
            echo "Error inserting default data: " . mysqli_error($conn) . "<br><br>";
        }
    } else {
        echo "Error creating table: " . mysqli_error($conn) . "<br><br>";
    }
} else {
    echo "Table 'hero_section' already exists.<br><br>";
}

// Perform SELECT query as in original code
echo "Fetching hero section data...<br>";
$sql = "SELECT * FROM hero_section WHERE id = 1";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo "Error executing query: " . mysqli_error($conn) . "<br>";
} else {
    if (mysqli_num_rows($result) > 0) {
        $hero = mysqli_fetch_assoc($result);
        
        echo "<h3>Hero Section Data:</h3>";
        echo "<table border='1' cellpadding='10' cellspacing='0'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        
        foreach ($hero as $key => $value) {
            echo "<tr><td><strong>" . htmlspecialchars($key) . "</strong></td>";
            echo "<td>" . htmlspecialchars($value) . "</td></tr>";
        }
        
        echo "</table><br>";
        
        // Display how the data would be used in the original code
        echo "<h3>Usage Example (as in original code):</h3>";
        echo "<div style='border: 1px solid #ccc; padding: 15px; background-color: #f9f9f9;'>";
        echo "<p><strong>Background Image:</strong> " . htmlspecialchars($hero['background_image']) . "</p>";
        echo "<p><strong>Title:</strong> " . htmlspecialchars($hero['title']) . "</p>";
        echo "<p><strong>Subtitle:</strong> " . htmlspecialchars($hero['subtitle']) . "</p>";
        echo "</div>";
        
    } else {
        echo "No hero section data found with id = 1<br>";
        echo "You may need to insert data into the hero_section table.<br>";
    }
}

// Close connection
mysqli_close($conn);
echo "<br>Database connection closed.";
?>
