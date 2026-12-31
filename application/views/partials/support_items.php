<?php
foreach ($list['rows'] as $message) {
    $preview = (string) ($message['latest_reply'] ?: $message['description']);
    $type = $message['user_type'] ?: 'user'; ?>
    <div class="support-item" data-id="<?= (int) $message['id'] ?>" data-email="<?= Admin_list::e($message['email']) ?>"
        data-name="<?= Admin_list::e($message['name']) ?>" data-user-type="<?= Admin_list::e($type) ?>">
        <div class="d-flex justify-content-between align-items-start">
            <div class="flex-grow-1">
                <div class="user-info">
                    <?= Admin_list::e($message['name']) ?>
                    <span class="badge <?= $type === 'driver' ? 'badge-info' : 'badge-primary' ?> badge-sm ml-1"><?= Admin_list::e(ucfirst($type)) ?></span>
                </div>
                <div class="preview-message"><?= Admin_list::e(mb_strlen($preview, 'UTF-8') > 50 ? mb_substr($preview, 0, 50, 'UTF-8') . '...' : $preview) ?></div>
                <div class="message-date">
                    <?= date('M j, g:i A', strtotime($message['latest_reply_date'] ?: $message['created_at'])) ?>
                    <?= $message['reply_count'] > 0 ? '• ' . (int) $message['reply_count'] . ($message['reply_count'] == 1 ? ' reply' : ' replies') : '' ?>
                </div>
            </div>
            <div class="text-right"><span class="badge badge-<?= $message['unanswered'] ? 'warning' : 'success' ?>"><?= $message['unanswered'] ? ($message['reply_count'] > 0 ? 'Unanswered' : 'New') : 'Replied' ?></span></div>
        </div>
    </div>
<?php }
if (!$list['rows']) { ?>
    <div class="support-item text-center text-muted">
        <i class="fa fa-comments-o fa-2x mb-2"></i>
        <p>No support messages found</p>
    </div>
<?php } ?>
