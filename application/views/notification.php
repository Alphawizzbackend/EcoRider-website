<?php include "includes/admin_header.php"; ?>

<style>
    #aap {
        opacity: 1;
        transition: opacity 1000ms;
        background-color: #9ad890;
        color: white;
    }

    #aap.waa {
        opacity: 0;
    }

    .notification-type {
        border: 1px solid #ddd;
        padding: 15px;
        margin-bottom: 15px;
        border-radius: 5px;
    }

    #specificUserSection {
        border: 1px solid #e0e0e0;
        padding: 15px;
        border-radius: 5px;
        background-color: #f9f9f9;
    }

    .user-option {
        margin-bottom: 8px;
        padding: 8px;
        border: 1px solid #e0e0e0;
        border-radius: 4px;
        background: white;
    }

    .user-option:hover {
        background-color: #f0f8ff;
    }

    .selected-user {
        background-color: #e3f2fd !important;
        border-color: #2196f3 !important;
    }

    .user-badge {
        font-size: 12px;
        margin-left: 10px;
    }

    .dataTables_filter {
        top: 25px;
    }

    .bg-info {
        background-color: #0080ff !important;
        color: #fff;
    }

    #usersList {
        display: flex;
        justify-content: space-between;
    }

    .user-category {
        width: 49%;
        height: 300px;
        overflow-y: auto;
    }

    .bg-primary {
        background-color: #5c4ac7 !important;
        color: #fff;
    }

    .bg-success {
        background-color: #f33f22 !important;
        color: #fff;
    }
</style>

<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Notifications</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Notifications</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Flash Message -->
        <?php if (($this->session->flashdata('item'))) {
            $message = $this->session->flashdata('item'); ?>
            <div id="flash-alert" class="alert alert-success alert-dismissible fade show" role="alert" style="margin-bottom:15px;">
                <?php echo strip_tags($message['message'], '<br>'); ?>
                <button type="button" id="flash-close" class="close" style="float:right;font-size:1.4rem;font-weight:700;line-height:1;background:none;border:none;cursor:pointer;" aria-label="Close">&times;</button>
            </div>
        <?php } ?>


        <!-- Send Notification Form -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form role="form" id="NotificationForm" method="post" action="<?php echo base_url('admin/send_notification'); ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>Title</label>
                                        <input name="title" type="text" class="form-control" placeholder="Enter notification title" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Message</label>
                                        <textarea name="message" class="form-control" rows="3" placeholder="Enter notification message" required></textarea>
                                    </div>

                                    <!-- Notification Type Selection -->
                                    <div class="notification-type">
                                        <label class="form-label"><strong>Send To:</strong></label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="send_to" id="all_users" value="all" checked>
                                            <label class="form-check-label" for="all_users">
                                                <i class="fas fa-users"></i> All Users (Passengers + Drivers)
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="send_to" id="passengers_only" value="passengers">
                                            <label class="form-check-label" for="passengers_only">
                                                <i class="fas fa-user"></i> Passengers Only
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="send_to" id="drivers_only" value="drivers">
                                            <label class="form-check-label" for="drivers_only">
                                                <i class="fas fa-car"></i> Drivers Only
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="send_to" id="specific_user" value="specific">
                                            <label class="form-check-label" for="specific_user">
                                                <i class="fas fa-user-circle"></i> Specific Users (Multiple Selection)
                                            </label>
                                        </div>
                                    </div>

                                    <div id="specificUserSection" class="form-group" style="display: none;">
                                        <label><strong>Select Users (Click to select multiple):</strong></label>
                                        <div class="mb-2">
                                            <small class="text-muted">Selected: <span id="selectedCount">0</span> users</small>
                                            <button type="button" class="btn btn-sm btn-outline-secondary float-end" onclick="clearSelection()">
                                                <i class="fas fa-times"></i> Clear All
                                            </button>
                                        </div>

                                        <div class="form-group mb-3">
                                            <input type="text" id="userSearch" class="form-control" placeholder="Search users by name or phone...">
                                        </div>

                                        <small class="text-muted d-block mb-2">Up to 20 passengers and 20 drivers are shown. Type a name or phone number to find others.</small>

                                        <div id="usersList" style=" overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: white;">
                                            <div class="user-category">
                                                <h6 class="text-primary">
                                                    <i class="fas fa-user"></i> Passengers
                                                    <small class="text-muted">(<span id="passengerCount">0</span>)</small>
                                                </h6>
                                                <div id="passengersContainer" class="people" data-type="passenger"></div>
                                            </div>

                                            <div class="user-category">
                                                <h6 class="text-warning">
                                                    <i class="fas fa-car"></i> Drivers
                                                    <small class="text-muted">(<span id="driverCount">0</span>)</small>
                                                </h6>
                                                <div id="driversContainer" class="people" data-type="driver"></div>
                                            </div>
                                        </div>

                                        <div id="selectedUsersPreview" class="mt-3" style="display: none;">
                                            <label><strong>Selected Users:</strong></label>
                                            <div id="selectedUsersList" class="d-flex flex-wrap gap-2 p-2 border rounded bg-light">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group mt-3">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-paper-plane"></i> Send Notification
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifications List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="notificationList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">ID</th>
<th class="ui-main">Title</th>
<th class="ui-main">Message</th>
<th class="ui-main">Sent To</th>
<th>Recipients</th>
<th class="ui-main">Sent Date</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['title']) ?></td>
<td style="white-space: normal; min-width: 240px;"><?= Admin_list::e($row1['message']) ?></td>
<td class="center"><?= $row1['send_to'] ? Admin_list::e(ucfirst($row1['send_to'])) : 'Automatic' ?></td>
<td class="center">
<?php if ($row1['drivers']) { ?><span class="ui-status">Drivers: <?= (int) $row1['drivers'] ?></span><?php } ?>
<?php if ($row1['passengers']) { ?><span class="ui-status">Passengers: <?= (int) $row1['passengers'] ?></span><?php } ?>
<?php if (!$row1['drivers'] && !$row1['passengers']) { ?>No recipients<?php } ?>
</td>
<td class="center"><?= $row1['added_notify_date'] ? date('M j, Y H:i', strtotime($row1['added_notify_date'])) : 'N/A' ?></td>
<td class="center"><span class="badge bg-success">Sent</span></td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="7" class="text-center">No records match.</td></tr>
<?php } ?>
</tbody>
</table>
</div>
<?php $this->load->view('partials/list_pager', array('list' => $list)); ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('input[name="send_to"]').change(function() {
            if ($(this).val() === 'specific') {
                $('#specificUserSection').show();
                findPeople();
            } else {
                $('#specificUserSection').hide();
                clearSelection();
            }
        });

        $('#usersList').on('click', '.user-option', function() {
            const id = $(this).data('user-id');
            if (selected.has(id)) {
                selected.delete(id);
            } else {
                selected.set(id, {name: $(this).data('name'), phone: $(this).data('phone'), type: $(this).data('type')});
            }
            showSelection();
        });

        $('#userSearch').on('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(findPeople, 300);
        });

        $("#NotificationForm").validate({
            rules: {
                title: "required",
                message: "required"
            },
            submitHandler: function(form) {
                if ($('input[name="send_to"]:checked').val() === 'specific' && selected.size === 0) {
                    alert('Please select at least one user.');
                    return;
                }
                const submitBtn = $(form).find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Sending...').prop('disabled', true);

                form.submit();
            }
        });

        // Flash message: auto-dismiss after 4 seconds, manual close via × button
        if ($('#flash-alert').length) {
            var flashTimer = setTimeout(function() {
                $('#flash-alert').fadeOut(600, function() { $(this).remove(); });
            }, 4000);
            $('#flash-close').on('click', function() {
                clearTimeout(flashTimer);
                $('#flash-alert').fadeOut(300, function() { $(this).remove(); });
            });
        }
    });

    // The chosen people stay here while the list shows other search results
    const selected = new Map();
    let searchTimer = null;
    let lastSearch = 0;

    function findPeople() {
        const search = ++lastSearch;
        $.getJSON('<?php echo base_url('admin/notification'); ?>', {people: $('#userSearch').val()}).done(function(found) {
            if (search !== lastSearch) {
                return; // a newer search is on its way
            }
            $('.people').each(function() {
                const type = $(this).data('type');
                const people = found[type];
                $('#' + type + 'Count').text(people.length);
                $(this).empty().append(people.map(function(person) {
                    return $('<div class="user-option" style="cursor: pointer;">')
                        .data({'user-id': type + '_' + person.id, type: type, name: person.name || '', phone: person.phone || ''})
                        .append($('<strong>').text(person.name || ''), ' ', $('<span class="text-muted">').text('(' + (person.phone || '') + ')'));
                }));
            });
            showSelection();
        }).fail(function() {
            alert('The people could not be loaded. Please try again.');
        });
    }

    function showSelection() {
        $('.user-option').each(function() {
            $(this).toggleClass('selected-user', selected.has($(this).data('user-id')));
        });
        $('#selectedCount').text(selected.size);
        $('#selectedUsersPreview').toggle(selected.size > 0);
        $('#selectedUsersList').empty();
        selected.forEach(function(person, id) {
            $('<span class="badge p-2">').addClass(person.type === 'passenger' ? 'bg-info' : 'bg-warning')
                .text(person.name + ' (' + person.phone + ') ')
                .append($('<input type="hidden" name="specific_users[]">').val(id))
                .append($('<button type="button" class="border-0 bg-transparent" aria-label="Remove">&times;</button>').on('click', function() {
                    selected.delete(id);
                    showSelection();
                }))
                .appendTo('#selectedUsersList');
        });
    }

    function clearSelection() {
        selected.clear();
        $('#userSearch').val('');
        if ($('#specific_user').prop('checked')) {
            findPeople();
        }
        showSelection();
    }
</script>




<?php include "includes/admin-footer.php"; ?>