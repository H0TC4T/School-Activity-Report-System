<?php
/**
 * Password Hash Generator for School Activity Report System
 * This file creates a properly hashed password for use in the teachers table.
 */

// Set default password or get from query string if provided
$password = isset($_GET['password']) ? $_GET['password'] : "admin123";
$teacher_id = isset($_GET['teacher_id']) ? $_GET['teacher_id'] : "ADMIN001";
$first_name = isset($_GET['first_name']) ? $_GET['first_name'] : "Admin";
$last_name = isset($_GET['last_name']) ? $_GET['last_name'] : "User";
$email = isset($_GET['email']) ? $_GET['email'] : "admin@example.com";
$is_admin = isset($_GET['is_admin']) ? (int)$_GET['is_admin'] : 1;

// Generate password hash using PASSWORD_DEFAULT algorithm
$hash = password_hash($password, PASSWORD_DEFAULT);

// Prepare the SQL query
$sql = "INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) VALUES ('$teacher_id', '$first_name', '$last_name', '$email', '$hash', $is_admin);";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 20px;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .container {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
        }
        h1 {
            color: #4e73df;
        }
        .info-item {
            margin-bottom: 10px;
        }
        .label {
            font-weight: bold;
        }
        .sql-box {
            background-color: #f8f9fc;
            border: 1px solid #e3e6f0;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 15px 0;
        }
        .password-form {
            margin-top: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="email"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .radio-group {
            margin: 10px 0;
        }
        .submit-btn {
            background-color: #4e73df;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .submit-btn:hover {
            background-color: #2e59d9;
        }
    </style>
</head>
<body>
    <h1>Password Hash Generator</h1>
    <p>This tool generates a proper password hash for use in the School Activity Report System.</p>
    
    <div class="container">
        <div class="info-item">
            <span class="label">Teacher ID:</span> <?php echo htmlspecialchars($teacher_id); ?>
        </div>
        <div class="info-item">
            <span class="label">Name:</span> <?php echo htmlspecialchars("$first_name $last_name"); ?>
        </div>
        <div class="info-item">
            <span class="label">Email:</span> <?php echo htmlspecialchars($email); ?>
        </div>
        <div class="info-item">
            <span class="label">Password:</span> <?php echo htmlspecialchars($password); ?>
        </div>
        <div class="info-item">
            <span class="label">Role:</span> <?php echo $is_admin ? 'Administrator' : 'Teacher'; ?>
        </div>
        <div class="info-item">
            <span class="label">Generated Hash:</span>
            <div class="sql-box"><?php echo htmlspecialchars($hash); ?></div>
        </div>
        <div class="info-item">
            <span class="label">SQL Query:</span>
            <div class="sql-box"><?php echo htmlspecialchars($sql); ?></div>
        </div>
        <p><strong>Instructions:</strong> Copy the SQL query above and run it in phpMyAdmin to create a new user.</p>
    </div>
    
    <div class="password-form">
        <h2>Create Custom User</h2>
        <p>Use this form to generate a hash for a custom user:</p>
        
        <form method="get" action="create_hash.php">
            <div class="form-group">
                <label for="teacher_id">Teacher ID:</label>
                <input type="text" id="teacher_id" name="teacher_id" value="<?php echo htmlspecialchars($teacher_id); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="first_name">First Name:</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="last_name">Last Name:</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="text" id="password" name="password" value="<?php echo htmlspecialchars($password); ?>" required>
            </div>
            
            <div class="form-group">
                <label>User Role:</label>
                <div class="radio-group">
                    <input type="radio" id="admin" name="is_admin" value="1" <?php echo $is_admin ? 'checked' : ''; ?>>
                    <label for="admin" style="display: inline;">Administrator</label>
                    &nbsp;&nbsp;&nbsp;
                    <input type="radio" id="teacher" name="is_admin" value="0" <?php echo !$is_admin ? 'checked' : ''; ?>>
                    <label for="teacher" style="display: inline;">Teacher</label>
                </div>
            </div>
            
            <button type="submit" class="submit-btn">Generate Hash</button>
        </form>
    </div>
</body>
</html>
