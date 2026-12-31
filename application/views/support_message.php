<?php include "includes/admin_header.php"; ?>

<link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.6.3/css/bootstrap-select.min.css" />
<script src="<?php echo base_url(); ?>assets/jquery-timepicker-min.js"></script>
<style>
    .support-filter .list-filter {
        background: #fff;
        border: 0;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .support-item .badge-success {
        background: #2e9e5b;
    }

    .chat-container {
        max-width: 100%;
        margin: 0 auto;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        height: 100%;
    }

    .chat-header {
        background: #f8f9fa;
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        border-radius: 10px 10px 0 0;
    }

    .chat-messages {
        height: 400px;
        overflow-y: auto;
        padding: 20px;
    }

    .message {
        margin-bottom: 15px;
        display: flex;
        align-items: flex-start;
    }

    .message.user-message {
        justify-content: flex-start;
        flex-direction: column;
    }

    .message.admin-message {
        flex-direction: column;
        align-items: end;
    }

    .message-bubble {
        max-width: 70%;
        padding: 12px 16px;
        border-radius: 18px;
        position: relative;
        word-wrap: break-word;
    }

    .user-message .message-bubble {
        background: #f33f22;
        color: #ffffffff;
        border-bottom-left-radius: 5px;
    }

    .admin-message .message-bubble {
        background: #f33f22;
        color: white;
        border-bottom-right-radius: 5px;
    }

    .message-time {
        font-size: 11px;
        color: #000;
        margin-top: 5px;
        text-align: right;
    }

    .user-message .message-time {
        text-align: left;
    }

    .chat-input {
        padding: 20px;
        border-top: 1px solid #eee;
        background: #fff;
        border-radius: 0 0 10px 10px;
    }

    .support-list .support-items {
        overflow-y: auto;
        height: 440px;
    }

    .support-search {
        height: 60px;
        padding: 11px 20px;
        border-bottom: 1px solid #eee;
    }

    .support-search .form-control {
        height: 38px;
        min-height: 38px;
    }

    .support-list {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 0;
    }

    .support-item {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        cursor: pointer;
        transition: background 0.3s;
    }

    .support-item:hover {
        background: #f8f9fa;
    }

    .support-item.active {
        background: #f33f2242;
        border-left: 4px solid #f33f22;
    }

    .support-item:last-child {
        border-bottom: none;
    }

    .user-info {
        font-weight: 600;
        color: #333;
    }

    .preview-message {
        color: #666;
        font-size: 13px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .message-date {
        font-size: 12px;
        color: #999;
    }

    .unread-badge {
        background: #ff4757;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: auto;
    }
</style>

<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Chat support</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Chat support</li>
            </ol>
        </div>
        <div class="">
            <button class="right-side-toggle waves-effect waves-light btn-inverse btn btn-circle btn-sm pull-right m-l-10">
                <i class="ti-settings text-white"></i>
            </button>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <?php if (($this->session->flashdata('item'))) {
                    $message = $this->session->flashdata('item'); ?>
                    <div id="mess" class="alert alert-<?php echo $message['class']; ?>" role="alert">
                        <?php echo $message['message']; ?>
                    </div>
                <?php } ?>

                <div class="support-filter">
                    <?php $this->load->view('partials/list_filter', array('list' => $list, 'hide_per_page' => true)); ?>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="support-list">
                            <div class="chat-header">
                                <h5 class="mb-0">Support Conversations</h5>
                            </div>
                            <div class="support-items">
                                <?php $this->load->view('partials/support_items', array('list' => $list)); ?>
                            </div>
                        </div>
                    </div>


                    <!-- Chat Area -->
                    <div class="col-md-8">
                        <div class="chat-container">
                            <div class="chat-header">
                                <h5 class="mb-0" id="chat-with">Select a conversation to start chatting</h5>
                            </div>

                            <div class="chat-messages" id="chat-messages">
                                <div class="text-center text-muted mt-5">
                                    <i class="fa fa-comments-o fa-3x mb-3"></i>
                                    <p>Select a conversation from the left to view messages</p>
                                </div>
                            </div>

                            <div class="chat-input" id="chat-input" style="display: none;">
                                <form action="<?= base_url('admin/send_reply') ?>" method="post" id="send_reply_form">
                                    <input type="hidden" name="id" id="message_id">
                                    <input type="hidden" name="email" id="message_email">
                                    <input type="hidden" name="name" id="message_name">
                                    <input type="hidden" name="user_type" id="user_type" value="user">

                                    <div class="input-group">
                                        <textarea name="reply_message" class="form-control"
                                            placeholder="Type your reply..." rows="2"
                                            style="resize: none;"></textarea>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-paper-plane"></i> Send
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php $this->load->view('partials/list_pager', array('list' => $list)); ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/validation.js') ?>"></script>


<script>
    $(document).ready(function() {
        let currentMessageId = null;
        let refreshInterval = null;

        $('.support-item').on('click', function() {
            $('.support-item').removeClass('active');
            $(this).addClass('active');

            const messageId = $(this).data('id');
            const email = $(this).data('email');
            const name = $(this).data('name');
            const userType = $(this).data('user-type') || 'user';

            currentMessageId = messageId;
            localStorage.setItem('activeChatId', messageId);

            $('#chat-with').text(`Chat with ${name} (${userType})`);

            $('#message_id').val(messageId);
            $('#message_email').val(email);
            $('#message_name').val(name);
            $('#user_type').val(userType);

            $('#chat-input').show();
            loadMessages(messageId);

            // Start auto-refresh for this conversation
            startAutoRefresh();
        });

        // Filter the conversation list by name, email, message preview, user type or status
        function loadMessages(messageId) {
            if (!messageId) return;

            $.ajax({
                url: '<?= base_url("admin/get_conversation") ?>/' + messageId,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayMessages(response.data);
                    } else {
                        showAlert('Error loading messages: ' + (response.message || 'Unknown error'), 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading messages:', error);
                    showAlert('Error loading messages. Please try again.', 'error');
                }
            });
        }

        function displayMessages(data) {
            const chatMessages = $('#chat-messages');
            chatMessages.html('');

            if (!data.original) {
                chatMessages.html('<div class="text-center text-muted">No messages found</div>');
                return;
            }

            // Display original user message
            const originalMsg = `
                <div class="message user-message">
                    <div class="message-bubble">
                        <div class="message-text">${escapeHtml(data.original.description)}</div>
                    </div>
                    <div class="message-time">${formatDate(data.original.created_at)}</div>
                </div>
            `;
            chatMessages.append(originalMsg);

            // Display all replies
            if (data.replies && data.replies.length > 0) {
                data.replies.forEach(reply => {
                    const isAdminMessage = reply.user_type === 'admin';
                    const messageClass = isAdminMessage ? 'admin-message' : 'user-message';
                    const senderName = isAdminMessage ? 'You (Admin)' : (data.original?.name || 'User');

                    const replyMsg = `
                        <div class="message ${messageClass}">
                            <div class="message-bubble">
                                <div class="message-sender" style="font-weight: bold; font-size: 12px; margin-bottom: 5px;">
                                    ${escapeHtml(senderName)}
                                </div>
                                <div class="message-text">${escapeHtml(reply.reply_message)}</div>
                            </div>
                            <div class="message-time">${formatDate(reply.created_at)}</div>
                        </div>
                    `;
                    chatMessages.append(replyMsg);
                });
            }

            // Scroll to bottom
            chatMessages.scrollTop(chatMessages[0].scrollHeight);
        }

        $('#send_reply_form').on('submit', function(e) {
            e.preventDefault();

            const formData = $(this).serialize();
            const messageId = $('#message_id').val();
            const replyText = $('textarea[name="reply_message"]').val().trim();

            if (!replyText) {
                showAlert('Please enter a message!', 'error');
                return;
            }

            if (!messageId) {
                showAlert('No conversation selected!', 'error');
                return;
            }

            const sendBtn = $(this).find('button[type="submit"]');
            const originalText = sendBtn.html();

            sendBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Sending...');

            $.ajax({
                type: "POST",
                url: $(this).attr('action'),
                data: formData,
                dataType: "json",
                success: function(response) {


                    console.log('response', response);

                    if (response.success) {
                        // Clear input
                        $('textarea[name="reply_message"]').val('');

                        // Reload messages to get the actual server timestamp
                        loadMessages(messageId);

                        // Refresh the chat list to show updated status
                        refreshChatList();

                        showAlert('Reply sent successfully!', 'success');
                    } else {
                        showAlert('Error: ' + (response.message || 'Failed to send reply'), 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Send message error:', error);
                    showAlert('Network error! Please check your connection and try again.', 'error');
                },
                complete: function() {
                    sendBtn.prop('disabled', false).html(originalText);
                }
            });
        });

        function refreshChatList() {
            $.ajax({
                url: '<?= base_url("admin/refresh_chat_list") ?>' + window.location.search,
                type: 'GET',
                dataType: 'html',
                success: function(html) {
                    $('.support-items').html(html);

                    // Re-attach click events to new items
                    $('.support-item').on('click', function() {
                        $('.support-item').removeClass('active');
                        $(this).addClass('active');

                        const messageId = $(this).data('id');
                        const email = $(this).data('email');
                        const name = $(this).data('name');
                        const userType = $(this).data('user-type') || 'user';

                        currentMessageId = messageId;
                        localStorage.setItem('activeChatId', messageId);

                        $('#chat-with').text(`Chat with ${name} (${userType})`);
                        $('#message_id').val(messageId);
                        $('#message_email').val(email);
                        $('#message_name').val(name);
                        $('#user_type').val(userType);
                        $('#chat-input').show();

                        loadMessages(messageId);
                    });

                    // Restore active state
                    if (currentMessageId) {
                        $(`.support-item[data-id="${currentMessageId}"]`).addClass('active');
                    }
                }
            });
        }

        function startAutoRefresh() {
            // Clear existing interval
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }

            // Refresh every 10 seconds
            refreshInterval = setInterval(() => {
                if (currentMessageId) {
                    loadMessages(currentMessageId);
                }
                refreshChatList();
            }, 10000);
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: 'numeric',
                hour12: true
            });
        }

        function escapeHtml(unsafe) {
            return String(unsafe === null || unsafe === undefined ? '' : unsafe)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function showAlert(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const alertHtml = `
                <div class="alert ${alertClass} alert-dismissible fade show mt-2" role="alert">
                    ${message}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            `;
            $('#mess').remove();
            $('.col-md-12').prepend(alertHtml);

            setTimeout(() => {
                $('.alert').alert('close');
            }, 5000);
        }

        // Restore active chat from localStorage
        const savedChatId = localStorage.getItem('activeChatId');
        if (savedChatId) {
            const chatItem = $(`.support-item[data-id="${savedChatId}"]`);
            if (chatItem.length) {
                chatItem.trigger('click');
            }
        }

        // Initialize auto-refresh
        startAutoRefresh();
    });
</script>


<script src="//cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.6.3/js/bootstrap-select.min.js"></script>
<?php include "includes/admin-footer.php"; ?>