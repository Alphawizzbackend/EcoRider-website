<?php include "includes/admin_header.php";  ?>
<style>
    .view-info {
        font-size: 14px;
    }
</style>


<style>
    .message-bubble {
        padding: 10px 15px;
        border-radius: 18px;
        margin-bottom: 5px;
    }

    .user-bubble {
        background-color: #e3f2fd;
        border-bottom-left-radius: 5px;
    }

    .driver-bubble {
        background-color: #e8f5e8;
        border-bottom-right-radius: 5px;
    }

    .conversation-container {
        background-color: #f8f9fa;
    }

    .message-item:last-child {
        margin-bottom: 0 !important;
    }

    /* Scrollbar styling */
    .conversation-container::-webkit-scrollbar {
        width: 6px;
    }

    .conversation-container::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .conversation-container::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .conversation-container::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    #bookingList .address { white-space: normal; min-width: 200px; }

    table th, table td{
        padding: 10px;
    }
   
</style>
<!-- ============================================================== -->
<div class="page-wrapper">
    <!-- ============================================================== -->
    <!-- Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Rides</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Rides</li>
            </ol>
        </div>

    </div>
    <?php
    $cards = array(
        'all' => array('All Booking', array_sum(array_column($totals, 'bookings'))),
        'today' => array("Today's Booking", $today_count),
        'pending' => array('Pending Booking', $totals['pending']['bookings']),
        'start' => array('On Going Booking', $totals['ongoing']['bookings']),
        'complete' => array('Completed Booking', $totals['completed']['bookings']),
        'cancel' => array('Cancelled Booking', $totals['cancelled']['bookings']),
        'disputed' => array('Needs Review', $totals['disputed']['bookings']),
    );
    ?>
    <!-- ============================================================== -->
    <div class="container-fluid">
        <!-- ============================================================== -->
        <!-- Start Page Content -->
        <!-- ============================================================== -->
        <div class="card-group customCardBooking">
<?php
$card_on = $list['filters']['accept_reject']['value'];
$card_on = $card_on !== '' ? $card_on : ($list['filters']['day']['value'] ?: 'all');
foreach ($cards as $value => $card) { ?>
<div class="card<?= $value === $card_on ? ' is-on' : '' ?>" style="margin: 3px;">
<a href="<?= site_url('admin/pointview') . ($value === 'today' ? '?day=today' : '?accept_reject=' . $value) ?>">
<div class="card-body">
<h3><?= $card[1] ?></h3>
<h6 class="card-subtitle"><?= $card[0] ?></h6>
</div>
</a>
</div>
<?php } ?>
</div>
<!-- Row -->
        <div class="row admin_point">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div>
<?php $this->load->view('partials/booking_table', array('list' => $list, 'with_chat' => true)); ?>


                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="conversationModal" tabindex="-1" role="dialog" aria-labelledby="conversationModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="conversationModalLabel">
                            <i class="fa-solid fa-comments me-2"></i>
                            Conversation - Booking: <span class="bookingCode"></span>
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="conversation-info mb-3">
                            <div class="row">
                                <div class="col-md-3 d-flex justify-content-center">
                                    <strong><i class="fa-solid fa-user me-1"></i> User:</strong>
                                    <br>
                                    <span id="userName" class="fw-bold text-primary"></span>
                                </div>
                                <div class="col-md-3 d-flex justify-content-center justify-content-center">
                                    <strong><i class="fa-solid fa-id-card me-1"></i> Driver:</strong>
                                    <br>
                                    <span id="driverName" class="fw-bold text-success">Loading...</span>
                                </div>
                                <div class="col-md-2 d-flex justify-content-center">
                                    <strong><i class="fa-solid fa-hashtag me-1"></i> Trip ID:</strong>
                                    <br>
                                    <span class="fw-bold text-info bookingCode"></span>
                                </div>
                                <div class="col-md-4 d-flex justify-content-center">
                                    <strong><i class="fa-solid fa-calendar me-1"></i> Booking Date:</strong>
                                    <br>
                                    <span id="bookingDate"><?php echo date('d-m-Y'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="conversation-container" style="max-height: 400px; overflow-y: auto; border: 1px solid #e9ecef; border-radius: 5px; padding: 15px;">
                            <div id="conversationMessages">
                                <div class="text-center text-muted py-4">
                                    <i class="fa-solid fa-comments fa-2x mb-2"></i>
                                    <p>Loading conversation...</p>
                                </div>
                            </div>
                        </div>

                        <div id="noMessages" class="text-center text-muted py-4" style="display: none;">
                            <i class="fa-solid fa-comment-slash fa-2x mb-2"></i>
                            <p>No conversation found for this booking</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End PAge Content -->
</div>

<!-- This is data table -->
<!-- start - This is for export functionality only -->

<!-- end - This is for export functionality only -->
<script>
    $(function() {
        $(document).on('click', "#example1 .delete", function() {
            var r = confirm("Are you sure want to delete the Booking details ");
            if (r == true) {
                var th = $(this);
                var id = $(this).attr('title');


                $.ajax({
                    url: '<?php echo base_url(); ?>admin/bookingdelete',
                    type: 'post',
                    data: {
                        'id': id
                    },
                    success: function(cancel) {
                        console.log(cancel);
                        if (cancel == 1) {
                            th.hide();
                            location.reload();

                        } else {
                            alert("err");
                        }
                    }
                });
            }
        });

    });
</script>

<script>
    $(document).ready(function() {
        $('.view-conversation').on('click', function() {
            var bookingId = $(this).data('booking-id');
            var bookingCode = $(this).data('booking-code');
            var userName = $(this).data('user-name');
            var driverName = $(this).data('driver-name');

            $('#bookingCode').text(bookingCode);
            $('#userName').text(userName);
            $('#driverName').text(driverName);
            $('#bookingId').text(bookingId);
            $('.bookingCode').text(bookingId);

            $('#conversationMessages').html(`
            <div class="text-center text-muted py-4">
                <i class="fa-solid fa-spinner fa-spin fa-2x mb-2"></i>
                <p>Loading conversation...</p>
            </div>
        `);
            $('#noMessages').hide();
            $('#conversationMessages').show();

            $('#conversationModal').modal('show');

            fetchConversation(bookingId);
        });

        function fetchConversation(bookingId) {
            $.ajax({
                url: '<?php echo base_url("admin/get_booking_conversation"); ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    booking_id: bookingId
                },
                success: function(response) {
                    if (response.status) {
                        if (response.data.messages && response.data.messages.length > 0) {
                            displayMessages(response.data.messages);
                        } else {
                            showNoMessages();
                        }
                    } else {
                        showError('Failed to load conversation: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    showError('Error loading conversation: ' + error);
                }
            });
        }

        function displayMessages(messages) {
            var messagesHtml = '';

            messages.forEach(function(message) {
                var messageClass = message.sender_type === 'user' ? 'user-message' : 'driver-message';
                var senderBadge = message.sender_type === 'user' ? 'bg-primary' : 'bg-success';
                var senderLabel = message.sender_type === 'user' ? 'Customer' : 'Driver';

                messagesHtml += `
                <div class="message-item mb-3 ${messageClass}">
                    <div class="d-flex justify-content-${message.sender_type === 'user' ? 'start' : 'end'}">
                        <div class="message-bubble ${message.sender_type === 'user' ? 'user-bubble' : 'driver-bubble'}" style="max-width: 70%;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge text-white mr-2 ${senderBadge}" style="backgrounColor:#f33f22 !important">${senderLabel}</span>
                                <small class="text-muted">${formatTime(message.timestamp)}</small>
                            </div>
                            <p class="mb-0">${escapeHtml(message.message)}</p>
                            ${message.sender_name ? `<small class="text-muted" style="backgrounColor:#f33f22">by ${escapeHtml(message.sender_name)}</small>` : ''}
                        </div>
                    </div>
                </div>
            `;
            });

            $('#conversationMessages').html(messagesHtml);
            $('#conversationMessages').show();
            $('#noMessages').hide();

            var container = $('.conversation-container');
            container.scrollTop(container[0].scrollHeight);
        }

        function showNoMessages() {
            $('#conversationMessages').hide();
            $('#noMessages').show();
        }

        function showError(message) {
            $('#conversationMessages').html(`
            <div class="alert alert-danger text-center">
                <i class="fa-solid fa-exclamation-triangle me-2"></i>
                ${escapeHtml(message)}
            </div>
        `);
        }

        function formatTime(timestamp) {
            var date = new Date(timestamp);
            return date.toLocaleString();
        }

        function escapeHtml(unsafe) {
            return String(unsafe === null || unsafe === undefined ? '' : unsafe)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    });
</script>
<style type="text/css">

</style>
<?php include "includes/admin-footer.php";  ?>