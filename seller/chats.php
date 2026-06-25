<?php
require_once '../includes/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$shop_id = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : (isset($_POST['shop_id']) ? (int)$_POST['shop_id'] : 0);
$user_id = $_SESSION['user_id'];
$is_shopkeeper = $_SESSION['role'] === 'shopkeeper';

// If shopkeeper, they can view chats with customers. For customers, they chat with shop owner.
if ($is_shopkeeper) {
    // Shopkeeper view: get list of customers who chatted with them
    $customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
    
    // Validate shop ownership
    $stmtShop = $pdo->prepare("SELECT id FROM shops WHERE owner_id = ? LIMIT 1");
    $stmtShop->execute([$user_id]);
    $my_shop = $stmtShop->fetch();
    
    if (!$my_shop) {
        die("You don't own any shops.");
    }
    $shop_id = $my_shop['id'];
} else {
    // Customer view: fetch shop details to chat with
    $stmtShop = $pdo->prepare("SELECT s.*, u.id as owner_id FROM shops s JOIN users u ON s.owner_id = u.id WHERE s.id = ?");
    $stmtShop->execute([$shop_id]);
    $shop = $stmtShop->fetch();
    if (!$shop) {
        header("Location: ../login.php");
        exit;
    }
    $receiver_id = $shop['owner_id'];
    $customer_id = $user_id; // For the query
}

// Handle AJAX Request for fetching messages
if (isset($_GET['ajax']) && $_GET['ajax'] === 'fetch') {
    if ($is_shopkeeper && !$customer_id) {
        echo json_encode([]);
        exit;
    }
    
    $stmtMsgs = $pdo->prepare("
        SELECT m.*, u.name as sender_name 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.shop_id = ? AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
        ORDER BY m.created_at ASC
    ");
    
    if ($is_shopkeeper) {
        $other_user = $customer_id;
    } else {
        $other_user = $receiver_id;
    }
    
    $stmtMsgs->execute([$shop_id, $user_id, $other_user, $other_user, $user_id]);
    $messages = $stmtMsgs->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark as read
    $stmtUpdate = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND shop_id = ?");
    $stmtUpdate->execute([$user_id, $other_user, $shop_id]);
    
    echo json_encode($messages);
    exit;
}

// Handle POST Request for sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    enforce_csrf();
    $message = trim($_POST['message']);
    
    if ($is_shopkeeper) {
        $customer_id = (int)$_POST['customer_id'];
        $receiver_id = $customer_id;
    } else {
        $receiver_id = $shop['owner_id'];
    }
    
    if (!empty($message) && $receiver_id) {
        $stmtInsert = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, shop_id, message) VALUES (?, ?, ?, ?)");
        $stmtInsert->execute([$user_id, $receiver_id, $shop_id, $message]);
    }
    
    if (isset($_POST['ajax'])) {
        echo json_encode(['success' => true]);
        exit;
    }
    header("Location: chat.php?" . ($is_shopkeeper ? "customer_id=$customer_id" : "shop_id=$shop_id"));
    exit;
}

require_once 'includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 animate-fade-in mb-20 h-[80vh] flex flex-col">
    <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-gray-200 dark:border-gray-700 flex flex-1 overflow-hidden">
        
        <?php if($is_shopkeeper): ?>
            <!-- Shopkeeper Sidebar (List of customers) -->
            <div class="w-1/3 border-r border-gray-200 dark:border-gray-700 flex flex-col bg-gray-50 dark:bg-slate-900/50">
                <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-users text-primary"></i> Customers
                    </h2>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <?php
                        $stmtCust = $pdo->prepare("
                            SELECT DISTINCT u.id, u.name, 
                            (SELECT message FROM messages WHERE (sender_id = u.id OR receiver_id = u.id) AND shop_id = ? ORDER BY created_at DESC LIMIT 1) as last_msg,
                            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread
                            FROM users u
                            JOIN messages m ON (m.sender_id = u.id OR m.receiver_id = u.id)
                            WHERE m.shop_id = ? AND u.id != ?
                        ");
                        $stmtCust->execute([$shop_id, $user_id, $shop_id, $user_id]);
                        $customers = $stmtCust->fetchAll();
                    ?>
                    <?php if(count($customers) > 0): ?>
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            <?php foreach($customers as $c): ?>
                                <li>
                                    <a href="chat.php?customer_id=<?= $c['id'] ?>" class="block p-4 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors <?= $customer_id == $c['id'] ? 'bg-primary/5 border-l-4 border-primary' : '' ?>">
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($c['name']) ?></span>
                                            <?php if($c['unread'] > 0): ?>
                                                <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $c['unread'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($c['last_msg']) ?></p>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="p-6 text-center text-gray-500 text-sm">No conversations yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Chat Area -->
        <div class="flex-1 flex flex-col bg-white dark:bg-slate-800 relative">
            <?php if($is_shopkeeper && !$customer_id): ?>
                <div class="flex-1 flex items-center justify-center text-gray-400 flex-col gap-4">
                    <i class="fa-solid fa-comments text-5xl"></i>
                    <p>Select a customer to start chatting</p>
                </div>
            <?php else: ?>
                <!-- Chat Header -->
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-white dark:bg-slate-800 z-10 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold">
                            <?php 
                                if($is_shopkeeper) {
                                    $stmtC = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                                    $stmtC->execute([$customer_id]);
                                    $cname = $stmtC->fetchColumn();
                                    echo strtoupper(substr($cname, 0, 1));
                                } else {
                                    echo strtoupper(substr($shop['name'], 0, 1));
                                }
                            ?>
                        </div>
                        <div>
                            <h2 class="font-bold text-gray-900 dark:text-white">
                                <?php if($is_shopkeeper): ?>
                                    <?= htmlspecialchars($cname) ?>
                                <?php else: ?>
                                    <a href="shop.php?id=<?= $shop['id'] ?>" class="hover:text-primary"><?= htmlspecialchars($shop['name']) ?></a>
                                <?php endif; ?>
                            </h2>
                            <p class="text-xs text-green-500 font-medium"><i class="fa-solid fa-circle text-[8px] mr-1"></i> Online</p>
                        </div>
                    </div>
                </div>

                <!-- Messages container -->
                <div id="chatMessages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-gray-50 dark:bg-slate-900/50">
                    <!-- Messages will be loaded here via AJAX -->
                    <div class="text-center text-gray-400 text-sm"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>
                </div>

                <!-- Input Area -->
                <div class="p-4 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-slate-800">
                    <form id="chatForm" class="flex gap-2" onsubmit="sendMessage(event)">
                        <?php csrf_field(); ?>
                        <input type="text" id="msgInput" class="flex-1 px-4 py-3 bg-gray-100 dark:bg-slate-700 border-none rounded-xl focus:ring-2 focus:ring-primary outline-none dark:text-white" placeholder="Type your message..." required autocomplete="off">
                        <button type="submit" class="bg-primary hover:bg-primary-hover text-white w-12 h-12 rounded-xl flex items-center justify-center transition-colors hover-scale">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const currentUserId = <?= $user_id ?>;
    const isShopkeeper = <?= $is_shopkeeper ? 'true' : 'false' ?>;
    const shopId = <?= $shop_id ?>;
    const customerId = <?= $customer_id ?? 0 ?>;
    
    const chatMessages = document.getElementById('chatMessages');
    const msgInput = document.getElementById('msgInput');
    
    function scrollToBottom() {
        if(chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    function formatTime(dateStr) {
        const d = new Date(dateStr);
        let hours = d.getHours();
        let minutes = d.getMinutes();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12; 
        minutes = minutes < 10 ? '0'+minutes : minutes;
        return hours + ':' + minutes + ' ' + ampm;
    }

    function fetchMessages() {
        if (!chatMessages) return;
        
        let url = `chat.php?ajax=fetch&shop_id=${shopId}`;
        if (isShopkeeper) {
            if (!customerId) return;
            url += `&customer_id=${customerId}`;
        }
        
        fetch(url)
            .then(res => res.json())
            .then(data => {
                chatMessages.innerHTML = '';
                if(data.length === 0) {
                    chatMessages.innerHTML = '<div class="text-center py-8 text-gray-400 text-sm">No messages yet. Send a message to start the conversation!</div>';
                    return;
                }
                
                let html = '';
                let lastDate = '';
                
                data.forEach(msg => {
                    const dateObj = new Date(msg.created_at);
                    const dateStr = dateObj.toLocaleDateString();
                    
                    if (dateStr !== lastDate) {
                        html += `<div class="flex justify-center my-4"><span class="bg-gray-200 dark:bg-slate-700 text-gray-500 dark:text-gray-300 text-xs px-3 py-1 rounded-full font-medium">${dateStr}</span></div>`;
                        lastDate = dateStr;
                    }
                    
                    const isMe = msg.sender_id == currentUserId;
                    
                    if (isMe) {
                        html += `
                        <div class="flex justify-end animate-fade-in">
                            <div class="bg-primary text-white rounded-2xl rounded-tr-sm px-4 py-2 max-w-[75%] shadow-sm">
                                <p class="text-sm">${msg.message}</p>
                                <p class="text-[10px] text-blue-100 text-right mt-1">${formatTime(msg.created_at)} ${msg.is_read ? '<i class="fa-solid fa-check-double text-blue-200"></i>' : '<i class="fa-solid fa-check text-blue-200"></i>'}</p>
                            </div>
                        </div>`;
                    } else {
                        html += `
                        <div class="flex justify-start animate-fade-in">
                            <div class="bg-white dark:bg-slate-700 border border-gray-100 dark:border-gray-600 rounded-2xl rounded-tl-sm px-4 py-2 max-w-[75%] shadow-sm">
                                <p class="text-sm text-gray-900 dark:text-white">${msg.message}</p>
                                <p class="text-[10px] text-gray-400 mt-1">${formatTime(msg.created_at)}</p>
                            </div>
                        </div>`;
                    }
                });
                
                const wasScrolledToBottom = chatMessages.scrollHeight - chatMessages.clientHeight <= chatMessages.scrollTop + 50;
                chatMessages.innerHTML = html;
                if (wasScrolledToBottom) scrollToBottom();
            });
    }

    function sendMessage(e) {
        e.preventDefault();
        const msg = msgInput.value.trim();
        if(!msg) return;
        
        const csrfToken = document.querySelector('input[name="csrf_token"]').value;
        const formData = new URLSearchParams();
        formData.append('csrf_token', csrfToken);
        formData.append('message', msg);
        formData.append('ajax', '1');
        
        if (isShopkeeper) {
            formData.append('customer_id', customerId);
        } else {
            formData.append('shop_id', shopId);
        }
        
        msgInput.value = '';
        
        // Optimistic UI update
        const timeNow = new Date().toISOString();
        const optimisticHtml = `
        <div class="flex justify-end animate-fade-in opacity-50">
            <div class="bg-primary text-white rounded-2xl rounded-tr-sm px-4 py-2 max-w-[75%] shadow-sm">
                <p class="text-sm">${msg}</p>
                <p class="text-[10px] text-blue-100 text-right mt-1">${formatTime(timeNow)} <i class="fa-regular fa-clock"></i></p>
            </div>
        </div>`;
        chatMessages.insertAdjacentHTML('beforeend', optimisticHtml);
        scrollToBottom();

        fetch('chat.php', {
            method: 'POST',
            body: formData,
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            }
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                fetchMessages();
            }
        });
    }

    if (chatMessages) {
        fetchMessages();
        setInterval(fetchMessages, 3000); // Poll every 3 seconds
        setTimeout(scrollToBottom, 500);
    }
</script>

<?php require_once 'includes/footer.php'; ?>
