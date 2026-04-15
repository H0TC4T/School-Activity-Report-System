<?php
/**
 * Database Check Script
 * This script verifies the database connection and setup
 */

echo "<h1>Database Connection Test</h1>";

// Database configuration - should match includes/db_connection.php
$host = "localhost";
$username = "root";
$password = "";
$database = "school_activity_system";

echo "<h2>Testing Connection</h2>";

// Try to connect to the database
try {
    $conn = new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        die("<p style='color:red'>Connection failed: " . $conn->connect_error . "</p>");
    }
    
    echo "<p style='color:green'>Connected to MySQL successfully!</p>";
    
    // Check if database exists
    echo "<h2>Checking Database</h2>";
    
    $result = $conn->query("SHOW DATABASES LIKE '$database'");
    
    if ($result->num_rows > 0) {
        echo "<p style='color:green'>Database '$database' exists!</p>";
        
        // Select the database
        $conn->select_db($database);
        
        // Check tables
        echo "<h2>Checking Tables</h2>";
        
        $tables = $conn->query("SHOW TABLES");
        
        if ($tables->num_rows > 0) {
            echo "<p>Found " . $tables->num_rows . " tables:</p>";
            echo "<ul>";
            
            while ($row = $tables->fetch_row()) {
                echo "<li>" . $row[0] . "</li>";
            }
            
            echo "</ul>";
            
            // Check for teachers table
            $teachers = $conn->query("SHOW TABLES LIKE 'teachers'");
            
            if ($teachers->num_rows > 0) {
                echo "<h2>Checking Teachers Table</h2>";
                
                // Check if any teachers exist
                $count = $conn->query("SELECT COUNT(*) as count FROM teachers");
                $count_row = $count->fetch_assoc();
                
                if ($count_row['count'] > 0) {
                    echo "<p style='color:green'>Found " . $count_row['count'] . " teacher records.</p>";
                    
                    // Show teachers
                    $teachers_data = $conn->query("SELECT id, teacher_id, email, first_name, last_name, is_admin FROM teachers");
                    
                    echo "<table border='1' cellpadding='5'>";
                    echo "<tr><th>ID</th><th>Teacher ID</th><th>Email</th><th>Name</th><th>Is Admin</th></tr>";
                    
                    while ($row = $teachers_data->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row['id'] . "</td>";
                        echo "<td>" . $row['teacher_id'] . "</td>";
                        echo "<td>" . $row['email'] . "</td>";
                        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
                        echo "<td>" . ($row['is_admin'] ? 'Yes' : 'No') . "</td>";
                        echo "</tr>";
                    }
                    
                    echo "</table>";
                } else {
                    echo "<p style='color:red'>No teachers found in the teachers table!</p>";
                    echo "<p>You need to import the admin_user.sql file to create user accounts.</p>";
                }
            } else {
                echo "<p style='color:red'>Teachers table doesn't exist!</p>";
                echo "<p>You need to import the database schema from database/schema.sql</p>";
            }
        } else {
            echo "<p style='color:red'>No tables found in the database!</p>";
            echo "<p>You need to import the database schema from database/schema.sql</p>";
        }
    } else {
        echo "<p style='color:red'>Database '$database' does not exist!</p>";
        echo "<p>You need to create the database and import the schema.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Make sure the database exists: <code>CREATE DATABASE IF NOT EXISTS school_activity_system;</code></li>";
echo "<li>Import the schema: <code>mysql -u root -pxinhong1234 school_activity_system < database/schema.sql</code></li>";
echo "<li>Import user data: <code>mysql -u root -pxinhong1234 school_activity_system < admin_user.sql</code></li>";
echo "</ol>";

?> 