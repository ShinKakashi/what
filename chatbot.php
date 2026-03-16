<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

// Your XAMPP DB connection
require_once 'config/db_connect.php';

$message = $_POST['message'] ?? '';
$response = '';
if ($message) {
    // Example: Fetch stats data (customize to your DB tables)
    $stats_query = "SELECT AVG(grade) as avg_grade, section FROM students GROUP BY section"; // Adapt to your schema
    $stats_result = mysqli_query($conn, $stats_query);
    $stats_data = [];
    while ($row = mysqli_fetch_assoc($stats_result)) {
        $stats_data[] = $row;
    }
    
    // Grok API Call (replace YOUR_API_KEY)
    $api_key = 'YOUR_GROK_API_KEY_HERE';
    $data_string = json_encode(['message' => $message, 'stats' => $stats_data]);
    
    $ch = curl_init('https://api.x.ai/v1/chat/completions'); // Grok endpoint
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model' => 'grok-beta',
        'messages' => [['role' => 'user', 'content' => $data_string]]
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $api_key,
        'Content-Type: application/json'
    ]);
    
    $api_response = curl_exec($ch);
    curl_close($ch);
    
    $decoded = json_decode($api_response, true);
    $response = $decoded['choices'][0]['message']['content'] ?? 'Error: Check API key.';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>AI Stats Chatbot</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="chat-container" style="max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;">
        <h2>🤖 AI Analyst: Statistics & Analysis</h2>
        <div id="chat-history" style="height: 300px; overflow-y: scroll; border: 1px solid #ccc; padding: 10px; margin-bottom: 10px;">
            <p><strong>AI:</strong> Hi! Ask me about stats, schedules, grades (e.g., "Analyze average grades per section" or "Suggest schedule improvements").</p>
            <?php if ($response): ?>
                <p><strong>AI:</strong> <span style="color: #007bff;"><?= htmlspecialchars($response) ?></span></p>
            <?php endif; ?>
        </div>
        <form method="POST" style="display: flex;">
            <input type="text" name="message" placeholder="Type your stats query..." required style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
            <button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Send</button>
        </form>
        <p style="font-size: 12px; color: #666; margin-top: 10px;"><strong>Tip:</strong> Get API key at <a href="https://console.x.ai" target="_blank">console.x.ai</a> and replace YOUR_GROK_API_KEY_HERE.</p>
    </div>
</body>
</html>
