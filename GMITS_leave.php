<?php
session_start();

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Assuming session stores the logged-in user's organization
$organization_name = $_SESSION['organization']; // Or retrieve the org based on the user

// Fetch pending leave requests only for the GMITS organization
$query = "SELECT * FROM leave_requests WHERE status = 'pending' AND organization = 'GMITS'";

// Check if the query executes correctly
$requests = $conn->query($query);

if (!$requests) {
    die("Query failed: " . $conn->error); // Show error if the query fails
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Leave Requests</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Montserrat:wght@400;600&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
            color: #343a40;
        }

        h1 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 60px;
            margin-bottom: 20px;
            background-image: linear-gradient(to right, #DACE4E 20%, #cb6428 50%, #BC0000 100%);
            background-clip: text; 
            color: transparent;
            width: 600px;
        }

        .request {
            background-color: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .request p {
            margin: 10px 0;
            font-family: 'Roboto', sans-serif;
        }

        .request strong {
            font-weight: bold;
        }

        .request button {
            font-family: 'Montserrat', sans-serif;
            background-color: maroon;
            border: none;
            color: #fff;
            padding: 10px 15px;
            border-radius: 3px;
            cursor: pointer;
            margin-right: 10px;
            transition: background-color 0.3s;
        }

        .request button:hover {
            background-color: rgb(234, 255, 0);
        }

        hr {
            border: 0;
            height: 1px;
            background-color: #dee2e6;
            margin: 15px 0;
        }

        .no-requests {
            font-size: 20px;
            color: #dc3545;
            text-align: center;
        }
    </style>
</head>
<body>
    <h1>Leave Requests</h1>
    
    <?php if ($requests->num_rows > 0): ?>
        <?php while ($row = $requests->fetch_assoc()): ?>
            <div class="request">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($row['name']); ?></p>
                <p><strong>Reason:</strong> <?php echo htmlspecialchars($row['reason']); ?></p>
                <button onclick="approveRequest(<?php echo $row['id']; ?>)">Approve</button>
                <button onclick="rejectRequest(<?php echo $row['id']; ?>)">Reject</button>
            </div>
            <hr>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-requests">No pending leave requests for your organization.</p>
    <?php endif; ?>
    
    <script>
        function approveRequest(id) {
            fetch(`process_request.php?id=${id}&action=approve`).then(response => response.text())
                .then(data => {
                    alert(data);
                    location.reload();
                });
        }

        function rejectRequest(id) {
            fetch(`process_request.php?id=${id}&action=reject`).then(response => response.text())
                .then(data => {
                    alert(data);
                    location.reload();
                });
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>
