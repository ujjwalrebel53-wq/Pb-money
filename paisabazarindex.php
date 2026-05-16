<?php
// index.php - Paisabazar Telegram Bot (Pure PHP)

// ============ CONFIGURATION ============
define('BOT_TOKEN', '8926131030:AAGkoTOJI_JsPBc77SIzvDRslkRZDx7UYfc
'); // @BotFather se token yahan paste karo
define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');

// Session start karo
session_start();

// ============ TELEGRAM WEBHOOK HANDLER ============
$content = file_get_contents('php://input');
$update = json_decode($content, true);

if ($update && isset($update['message'])) {
    handleMessage($update['message']);
}

// ============ FUNCTIONS ============

function handleMessage($message) {
    $chatId = $message['chat']['id'];
    $userId = $message['from']['id'];
    $text = trim($message['text'] ?? '');
    
    // Command handling
    if (strpos($text, '/') === 0) {
        handleCommand($chatId, $userId, $text);
    } else {
        handleUserInput($chatId, $userId, $text);
    }
}

function handleCommand($chatId, $userId, $command) {
    switch ($command) {
        case '/start':
            sendMessage($chatId, "🤖 *Paisabazar Bot*\n\nCommands:\n/paisa - PB Money Automation\n/status - Check Status\n/cancel - Cancel");
            break;
            
        case '/paisa':
            $_SESSION['user_' . $userId] = [
                'step' => 'waiting_phone',
                'chat_id' => $chatId
            ];
            sendMessage($chatId, "📱 *Please send your mobile number*\nExample: `03XXXXXXXXX`");
            break;
            
        case '/status':
            if (isset($_SESSION['user_' . $userId])) {
                $step = $_SESSION['user_' . $userId]['step'];
                sendMessage($chatId, "🟢 Session active\nStep: " . $step);
            } else {
                sendMessage($chatId, "🟡 No active session\nSend /paisa to start");
            }
            break;
            
        case '/cancel':
            unset($_SESSION['user_' . $userId]);
            sendMessage($chatId, "❌ Cancelled. Send /paisa to start over.");
            break;
            
        default:
            sendMessage($chatId, "Unknown command. Try /paisa");
    }
}

function handleUserInput($chatId, $userId, $input) {
    // Check if user has active session
    if (!isset($_SESSION['user_' . $userId])) {
        sendMessage($chatId, "No active session. Send /paisa to start.");
        return;
    }
    
    $step = $_SESSION['user_' . $userId]['step'];
    
    if ($step == 'waiting_phone') {
        // Validate Pakistani mobile number
        if (!preg_match('/^03[0-9]{9}$/', $input)) {
            sendMessage($chatId, "❌ *Invalid number!*\nSend 11 digits starting with 03\nExample: `03123456789`");
            return;
        }
        
        // Store phone number
        $_SESSION['user_' . $userId]['phone'] = $input;
        $_SESSION['user_' . $userId]['step'] = 'waiting_otp';
        
        // Call API to send OTP
        $otpSent = sendOtp($input);
        
        if ($otpSent) {
            sendMessage($chatId, "✅ *OTP sent to* `{$input}`\n\n📱 Send the 6-digit verification code:");
        } else {
            sendMessage($chatId, "❌ *Failed to send OTP*\nTry again with /paisa");
            unset($_SESSION['user_' . $userId]);
        }
        
    } elseif ($step == 'waiting_otp') {
        $phone = $_SESSION['user_' . $userId]['phone'];
        
        // Validate OTP (4-6 digits)
        if (!preg_match('/^[0-9]{4,6}$/', $input)) {
            sendMessage($chatId, "❌ *Invalid OTP!*\nSend 4-6 digits only.");
            return;
        }
        
        sendMessage($chatId, "🔄 *Verifying OTP and fetching PB Money data...*\nPlease wait 10-15 seconds.");
        
        // Verify OTP and get PB Money data
        $result = verifyOtpAndFetch($phone, $input);
        
        if ($result['success']) {
            $message = "✅ *Login Successful!*\n\n";
            $message .= "💰 *PB Money Balance:*\n" . ($result['balance'] ?? 'PKR 0') . "\n\n";
            
            if (!empty($result['banks'])) {
                $message .= "🏦 *Linked Banks:*\n";
                foreach ($result['banks'] as $bank) {
                    $message .= "• {$bank}\n";
                }
            }
            
            if (!empty($result['transactions'])) {
                $message .= "\n📊 *Recent Transactions:*\n";
                foreach ($result['transactions'] as $tx) {
                    $message .= "• {$tx}\n";
                }
            }
            
            sendMessage($chatId, $message);
        } else {
            sendMessage($chatId, "❌ *Login Failed*\n{$result['error']}\n\nSend /paisa to try again.");
        }
        
        // Clear session after completion
        unset($_SESSION['user_' . $userId]);
    }
}

// ============ PAISABAZAR API FUNCTIONS ============

function sendOtp($phone) {
    /**
     * TODO: Actual Paisabazar API endpoint yahan lagega
     * Abhi demo mode mein hai - always returns true
     */
    
    // Demo mode - always success
    return true;
    
    /* 
    // REAL API CALL (Jab endpoints pata chalenge to replace karna)
    $url = "https://paisabazar.com/api/send-otp";
    $data = json_encode(['mobile' => $phone]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode == 200;
    */
}

function verifyOtpAndFetch($phone, $otp) {
    /**
     * TODO: Actual Paisabazar API endpoints yahan lagega
     * Abhi demo response return kar raha hai
     */
    
    // Demo mode - mock data
    return [
        'success' => true,
        'balance' => 'PKR 12,500.00',
        'banks' => [
            'Meezan Bank (****1234)',
            'JazzCash (Mobile Account)',
            'Easypaisa (Linked)'
        ],
        'transactions' => [
            'Today - Received PKR 5,000 from John',
            'Yesterday - Sent PKR 2,500 for Mobile Load',
            'Mar 15 - Received PKR 10,000 for Salary'
        ]
    ];
    
    /* 
    // REAL API CALL - Jab endpoints pata chalenge to use karna
    
    // Step 1: Verify OTP
    $verifyUrl = "https://paisabazar.com/api/verify-otp";
    $verifyData = json_encode(['mobile' => $phone, 'otp' => $otp]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $verifyUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $verifyData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode != 200) {
        return ['success' => false, 'error' => 'Invalid OTP'];
    }
    
    $data = json_decode($response, true);
    $token = $data['token'] ?? '';
    
    // Step 2: Get PB Money Balance
    $balanceUrl = "https://paisabazar.com/api/pb-money/balance";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $balanceUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $balanceResp = curl_exec($ch);
    curl_close($ch);
    
    $balanceData = json_decode($balanceResp, true);
    
    // Step 3: Get Linked Banks
    $banksUrl = "https://paisabazar.com/api/pb-money/banks";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $banksUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $banksResp = curl_exec($ch);
    curl_close($ch);
    
    return [
        'success' => true,
        'balance' => $balanceData['balance'] ?? 'PKR 0',
        'banks' => json_decode($banksResp, true) ?? []
    ];
    */
}

// ============ TELEGRAM API FUNCTIONS ============

function sendMessage($chatId, $text, $parseMode = 'Markdown') {
    $url = API_URL . 'sendMessage';
    $data = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => $parseMode
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return $response;
}

// Optional: Webhook setup helper (run once)
// Uncomment and visit this file with ?setup in URL to set webhook
if (isset($_GET['setup'])) {
    $webhookUrl = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
    $url = API_URL . "setWebhook?url=" . urlencode($webhookUrl);
    $response = file_get_contents($url);
    echo "<pre>" . print_r(json_decode($response, true), true) . "</pre>";
    exit();
}

// Health check
if (isset($_GET['health'])) {
    echo "✅ Bot is running! " . date('Y-m-d H:i:s');
    exit();
}
?>