<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$conversations = $conversations ?? [];
$unreadCount = $unreadCount ?? 0;
$isParentAccount = str_contains(strtolower((string)($user['role_name'] ?? '')), 'parent');
$isLinkedParent = $isLinkedParent ?? !$isParentAccount;
$appBasePath = rtrim((string)parse_url((string)($_ENV['APP_URL'] ?? ''), PHP_URL_PATH), '/');
?>
<div class="page-wrap"><div class="page-content" style="display:grid;grid-template-columns:340px 1fr;gap:1rem;max-width:1400px;margin:0 auto;height:calc(100vh - 120px);">

<!-- Conversations List Sidebar -->
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;display:flex;flex-direction:column;overflow:hidden;">
    <div style="padding:1.25rem;border-bottom:1px solid #d1e8dc;">
        <h2 style="font-size:1rem;font-weight:700;color:#087A48;margin:0 0 1rem 0;">Messages
            <?php if ($unreadCount > 0): ?>
            <span style="background:#ef4444;color:#fff;font-size:.7rem;padding:2px 6px;border-radius:12px;margin-left:.5rem;"><?= $unreadCount ?></span>
            <?php endif; ?>
        </h2>
        <div style="display:flex;gap:.5rem;">
            <input type="text" id="searchConv" placeholder="Search..." style="flex:1;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <button onclick="showNewMessageDialog()" <?= $isLinkedParent ? '' : 'disabled title="Ask the school to link this login to a guardian email on the student record."' ?> style="background:#087A48;color:#fff;padding:.5rem 1rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.875rem;<?= $isLinkedParent ? '' : 'opacity:.5;cursor:not-allowed;' ?>">
                <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </button>
        </div>
    </div>

    <!-- Conversations List -->
    <div id="conversationsList" style="flex:1;overflow-y:auto;">
        <?php if (empty($conversations)): ?>
        <div style="padding:2rem 1rem;text-align:center;color:#aaa;font-size:.85rem;">
            <svg style="width:32px;height:32px;margin:0 auto 1rem;opacity:.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <?php if ($isParentAccount && !$isLinkedParent): ?>
            <p>This login is not linked to a student guardian email.<br>Ask the school to update the guardian email or link your parent account.</p>
            <?php else: ?>
            <p>No conversations yet.<br>Use + to contact <?= $isParentAccount ? 'school staff' : 'staff or linked parents' ?>.</p>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <?php foreach ($conversations as $conv): ?>
        <div class="conversation-item" data-conv-id="<?= $conv['id'] ?>" onclick="loadConversation(<?= $conv['id'] ?>, this)" 
            style="padding:1rem;border-bottom:1px solid #f0f0f0;cursor:pointer;transition:background .2s;background:#fff;">
            <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:.25rem;">
                <p style="font-weight:700;color:#087A48;margin:0;font-size:.9rem;"><?= htmlspecialchars($conv['other_user_name']) ?></p>
                <?php if ($conv['unread_count'] > 0): ?>
                <span style="background:#ef4444;color:#fff;font-size:.65rem;padding:1px 5px;border-radius:10px;font-weight:600;"><?= $conv['unread_count'] ?></span>
                <?php endif; ?>
            </div>
            <p style="font-size:.75rem;color:#888;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?php if ($conv['last_message_sender_id'] == $user['id']): ?>
                <strong>You:</strong> 
                <?php endif; ?>
                <?= htmlspecialchars(substr($conv['last_message'] ?? 'No messages', 0, 50)) ?>
            </p>
            <p style="font-size:.7rem;color:#aaa;margin:0.25rem 0 0 0;">
                <?php if ($conv['last_message_at']): ?>
                    <?= date('d M, H:i', strtotime($conv['last_message_at'])) ?>
                <?php endif; ?>
            </p>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Chat Area -->
<div id="chatArea" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;display:flex;flex-direction:column;overflow:hidden;">
    <!-- No Conversation Selected -->
    <div id="noConvSelected" style="flex:1;display:flex;align-items:center;justify-content:center;text-align:center;color:#aaa;">
        <div>
            <svg style="width:64px;height:64px;margin:0 auto 1rem;opacity:.3;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <p style="font-size:1.1rem;font-weight:600;color:#888;margin:0;margin-bottom:0.5rem;">Select a conversation</p>
            <p style="font-size:.9rem;color:#aaa;margin:0;">to start messaging</p>
        </div>
    </div>

    <!-- Active Conversation -->
    <div id="activeConv" style="display:none;flex:1;display:flex;flex-direction:column;overflow:hidden;">
        <!-- Conversation Header -->
        <div style="padding:1.25rem;border-bottom:1px solid #d1e8dc;display:flex;justify-content:space-between;align-items:center;">
            <div>
                <h3 id="convUserName" style="font-size:.95rem;font-weight:700;color:#087A48;margin:0;"></h3>
                <p id="convUserEmail" style="font-size:.75rem;color:#888;margin:0.25rem 0 0 0;"></p>
            </div>
            <button onclick="deleteCurrentConversation()" style="background:#f3f4f6;color:#666;padding:.5rem .75rem;border:1px solid #d1e8dc;border-radius:6px;cursor:pointer;font-size:.8rem;font-weight:600;" title="Delete conversation">
                <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </div>

        <!-- Messages Area -->
        <div id="messagesContainer" style="flex:1;overflow-y:auto;padding:1.25rem;display:flex;flex-direction:column;gap:1rem;background:#f9faf9;">
            <!-- Messages will be loaded here -->
        </div>

        <!-- Message Input -->
        <div style="padding:1.25rem;border-top:1px solid #d1e8dc;background:#fff;">
            <form id="sendMessageForm" onsubmit="sendMessage(event)" style="display:flex;gap:.5rem;">
                <textarea id="messageBody" placeholder="Type a message..." rows="2" 
                    style="flex:1;padding:.75rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.85rem;resize:vertical;font-family:inherit;" required></textarea>
                <button type="submit" style="background:#087A48;color:#fff;padding:.75rem 1.5rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.875rem;height:56px;display:flex;align-items:center;gap:.5rem;white-space:nowrap;">
                    <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Send
                </button>
            </form>
        </div>
    </div>
</div>

</div></div>

<!-- New Message Modal -->
<div id="newMessageModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:8px;padding:2rem;width:90%;max-width:400px;box-shadow:0 10px 40px rgba(0,0,0,.1);">
        <h3 style="font-size:1rem;font-weight:700;color:#087A48;margin:0 0 1rem 0;">Start New Conversation</h3>
        <div style="margin-bottom:1rem;">
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:.5rem;">Select User</label>
            <input type="text" id="userSearchInput" placeholder="Search by name or email..." 
                style="width:100%;padding:.75rem;border:1px solid #d1e8dc;border-radius:6px;font-size:.85rem;" 
                oninput="searchUsers(this.value)">
            <div id="userSearchResults" style="margin-top:.5rem;max-height:200px;overflow-y:auto;"></div>
        </div>
        <div style="display:flex;gap:.5rem;justify-content:flex-end;">
            <button onclick="closeNewMessageDialog()" style="background:#f3f4f6;color:#666;padding:.5rem 1.25rem;border:1px solid #d1e8dc;border-radius:6px;cursor:pointer;font-size:.85rem;font-weight:600;">Cancel</button>
            <button id="startConvBtn" onclick="startNewConversation()" style="background:#087A48;color:#fff;padding:.5rem 1.25rem;border:none;border-radius:6px;cursor:pointer;font-size:.85rem;font-weight:600;" disabled>Start</button>
        </div>
    </div>
</div>

<script>
let currentConversationId = null;
let currentRecipientId = null;
const csrfToken = '<?= $_SESSION['csrf_token'] ?? '' ?>';
const appBasePath = <?= json_encode($appBasePath, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function appPath(path) {
    return appBasePath + path;
}

function loadConversation(convId, element) {
    currentConversationId = convId;
    
    // Update UI
    document.querySelectorAll('.conversation-item').forEach(el => el.style.background = '#fff');
    element.style.background = '#e6f4ee';
    document.getElementById('noConvSelected').style.display = 'none';
    document.getElementById('activeConv').style.display = 'flex';

    // Fetch conversation details and messages
    fetch(`${appPath('/api/messages/conversations')}?conversation_id=${convId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.messages) {
                renderMessages(data.messages);
                // Get other user from conversation
                const item = element.querySelector('p:first-of-type');
                document.getElementById('convUserName').textContent = item?.textContent || 'User';
            }
        })
        .catch(e => console.error('Error loading conversation:', e));
}

function renderMessages(messages) {
    const container = document.getElementById('messagesContainer');
    container.innerHTML = '';
    
    if (!messages.length) {
        container.innerHTML = '<p style="text-align:center;color:#aaa;font-size:.85rem;">No messages yet. Start the conversation!</p>';
        return;
    }

    const currentUserId = <?= $user['id'] ?>;
    
    messages.forEach(msg => {
        const isOwn = msg.sender_id === currentUserId;
        const div = document.createElement('div');
        div.style.cssText = `
            display:flex;
            justify-content:${isOwn ? 'flex-end' : 'flex-start'};
            margin-bottom:.5rem;
        `;
        
        div.innerHTML = `
            <div style="
                max-width:60%;
                background:${isOwn ? '#087A48' : '#f0f0f0'};
                color:${isOwn ? '#fff' : '#333'};
                padding:.75rem 1rem;
                border-radius:12px;
                font-size:.85rem;
            ">
                <p style="margin:0;word-break:break-word;">${htmlEscape(msg.body)}</p>
                <p style="margin:.25rem 0 0 0;font-size:.7rem;opacity:.7;">${msg.time_only}</p>
            </div>
        `;
        container.appendChild(div);
    });
    
    // Scroll to bottom
    container.scrollTop = container.scrollHeight;
}

function sendMessage(e) {
    e.preventDefault();
    const body = document.getElementById('messageBody').value.trim();
    
    if (!body || !currentConversationId) return;

    fetch(appPath('/api/messages/send'), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `conversation_id=${currentConversationId}&body=${encodeURIComponent(body)}&csrf_token=${csrfToken}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('messageBody').value = '';
            // Reload conversation to show new message
            const item = document.querySelector(`[data-conv-id="${currentConversationId}"]`);
            if (item) loadConversation(currentConversationId, item);
        } else {
            alert('Error: ' + (data.error || 'Failed to send message'));
        }
    })
    .catch(e => alert('Error sending message: ' + e.message));
}

function showNewMessageDialog() {
    document.getElementById('newMessageModal').style.display = 'flex';
    document.getElementById('userSearchInput').focus();
}

function closeNewMessageDialog() {
    document.getElementById('newMessageModal').style.display = 'none';
    document.getElementById('userSearchInput').value = '';
    document.getElementById('userSearchResults').innerHTML = '';
    currentRecipientId = null;
}

function searchUsers(query) {
    if (!query || query.length < 2) {
        document.getElementById('userSearchResults').innerHTML = '';
        return;
    }

    const currentUserId = <?= $user['id'] ?>;
    
    // Simple search from all users
    fetch(`${appPath('/api/users/search')}?q=${encodeURIComponent(query)}&except=${currentUserId}`)
        .then(r => r.json())
        .then(data => {
            const resultsDiv = document.getElementById('userSearchResults');
            resultsDiv.innerHTML = '';
            
            if (data.users && data.users.length) {
                data.users.forEach(user => {
                    const div = document.createElement('div');
                    div.style.cssText = 'padding:.5rem;border:1px solid #d1e8dc;border-radius:6px;margin-bottom:.5rem;cursor:pointer;transition:background .2s;';
                    div.innerHTML = `<strong>${htmlEscape(user.first_name + ' ' + user.last_name)}</strong><span style="float:right;background:#eaf6ee;color:#277346;border-radius:99px;padding:2px 7px;font-size:.65rem;font-weight:700;">${htmlEscape(user.role_name || 'School account')}</span><br><small style="color:#888;">${htmlEscape(user.email)}</small>`;
                    div.onmouseover = () => div.style.background = '#f0f0f0';
                    div.onmouseout = () => div.style.background = '#fff';
                    div.onclick = () => selectUser(user.id, user.first_name + ' ' + user.last_name);
                    resultsDiv.appendChild(div);
                });
            } else {
                resultsDiv.innerHTML = '<p style="color:#aaa;font-size:.85rem;text-align:center;">No users found</p>';
            }
        })
        .catch(e => console.error('Error searching users:', e));
}

function selectUser(userId, userName) {
    currentRecipientId = userId;
    document.getElementById('userSearchInput').value = userName;
    document.getElementById('userSearchResults').innerHTML = '';
    document.getElementById('startConvBtn').disabled = false;
}

function startNewConversation() {
    if (!currentRecipientId) return;
    
    fetch(appPath('/api/messages/start-conversation'), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `user_id=${currentRecipientId}&csrf_token=${csrfToken}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            closeNewMessageDialog();
            location.reload(); // Reload to show new conversation
        } else {
            alert('Error: ' + (data.error || 'Failed to start conversation'));
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

function deleteCurrentConversation() {
    if (!currentConversationId) return;
    if (!confirm('Delete this conversation? This cannot be undone.')) return;
    
    fetch(appPath('/api/messages/delete-conversation'), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `conversation_id=${currentConversationId}&csrf_token=${csrfToken}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to delete conversation'));
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

function htmlEscape(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// Search conversations
document.getElementById('searchConv')?.addEventListener('input', (e) => {
    const query = e.target.value.toLowerCase();
    document.querySelectorAll('.conversation-item').forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(query) ? 'block' : 'none';
    });
});

// Auto-load first conversation if available
window.addEventListener('load', () => {
    const firstConv = document.querySelector('.conversation-item');
    if (firstConv) {
        // Optionally auto-load: firstConv.click();
    }
});
</script>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
