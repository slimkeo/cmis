<div class="row">
    <div class="col-md-12">

        <div class="panel">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-users"></i> Member SMS Communique
                </h3>
            </div>
        </div>

        <div class="tabs">
            <ul class="nav nav-tabs">
                <li class="active">
                    <a href="#list" data-toggle="tab"><i class="fa fa-list"></i> SMS List</a>
                </li>
                <li>
                    <a href="#compose" data-toggle="tab"><i class="fa fa-plus-circle"></i> New Message</a>
                </li>
            </ul>

            <div class="tab-content">
                <br>

                <div class="tab-pane box active" id="list">
                    <div class="row" style="margin-bottom: 10px;">
                        <div class="col-md-12 text-right">
                            <button type="button" class="btn btn-primary" id="new_message_btn">
                                <i class="fa fa-plus"></i> New Message
                            </button>
                        </div>
                    </div>

                    <table class="table table-bordered table-striped mb-none" id="datatable-sms">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Message</th>
                                <th>Sent by</th>
                                <th>Received</th>
                                <th>Options</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div class="tab-pane box" id="compose" style="padding: 5px">
                    <div id="inviteForm" class="panel panel-default">
                        <div class="panel-body">
                            <div class="form-group">
                                <label><b>Message to Send</b></label>
                                <textarea id="bulkMessage" class="form-control" rows="6"
                                          placeholder="Type your message here..."
                                          style="font-size:15px;"></textarea>
                            </div>
                            <button class="btn btn-primary btn-lg" id="btnInviteAll">
                                <i class="fa fa-paper-plane"></i> Send Message to All Members
                            </button>
                        </div>
                    </div>

                    <div id="inviteProgressSection" class="panel panel-default" style="display:none;">
                        <div class="panel-heading">
                            <h4><i class="fa fa-spinner fa-spin"></i> Sending Messages...</h4>
                        </div>
                        <div class="panel-body">
                            <div class="progress">
                                <div id="inviteProgress" class="progress-bar progress-bar-success"
                                     role="progressbar" style="width:0%">
                                    0%
                                </div>
                            </div>
                            <div id="inviteLog"
                                 style="background:#f9f9f9; border:1px solid #ddd; padding:10px;
                                        height:250px; overflow-y:auto; margin-top:15px; font-size:13px;">
                            </div>
                            <button type="button" id="doneBtn" class="btn btn-success" style="display:none; margin-top:10px;">
                                Done
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<script>
$(document).ready(function() {

    var sending = false;
    var smsTable = $('#datatable-sms').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "<?php echo base_url('index.php?burial/get_sms_communiques'); ?>",
            type: "POST"
        },
        order: [],
        columnDefs: [
            { targets: [5], orderable: false, searchable: false }
        ],
        dom: 'Bfrtip',
        buttons: [
            { extend: 'copy', text: 'Copy' },
            { extend: 'excel', text: 'Excel' },
            { extend: 'pdf', text: 'PDF' },
            { extend: 'print', text: 'Print' }
        ]
    });

    $('#new_message_btn').on('click', function() {
        $('.nav-tabs a[href="#compose"]').tab('show');
    });

    $('#btnInviteAll').click(function() {
        if (sending) return;
        var msg = $('#bulkMessage').val().trim();
        if (msg.length === 0) {
            alert('Please enter the SMS message before sending.');
            return;
        }
        sending = true;
        startRealSending(msg, 0);
    });

    $(document).on('click', '.btn-resend-sms', function() {
        if (sending) return;
        var smsId = $(this).data('id');
        sending = true;
        $('.nav-tabs a[href="#compose"]').tab('show');
        startRealSending('', smsId);
    });

    $('#doneBtn').click(function() {
        sending = false;
        $('#inviteProgressSection').hide();
        $('#inviteForm').show();
        $('#bulkMessage').val('');
        $('.nav-tabs a[href="#list"]').tab('show');
        smsTable.ajax.reload(null, false);
    });

    function startRealSending(messageText, smsId) {
        $('#inviteForm').hide();
        $('#inviteProgressSection').show();
        $('#inviteLog').html('');
        $('#inviteProgress').css('width', '0%').text('0%');
        $('#doneBtn').hide();

        var offset = 0;
        var batchSize = 200;

        $.ajax({
            url: "<?php echo base_url('index.php?burial/sms_broadcast_init'); ?>",
            method: 'POST',
            dataType: 'json',
            data: {
                message: messageText,
                sms_id: smsId
            },
            success: function(initRes) {
                if (!initRes || !initRes.success) {
                    var err = (initRes && initRes.error) ? initRes.error : 'Could not start sending.';
                    $('#inviteLog').append("<div class='text-danger'>" + err + "</div>");
                    $('#doneBtn').show();
                    return;
                }

                if (initRes.message) {
                    $('#bulkMessage').val(initRes.message);
                }

                var total = parseInt(initRes.total, 10) || 0;
                var activeSmsId = initRes.sms_id;
                $('#inviteLog').append('Total members: ' + total + '<br>');
                $('#inviteLog').append('Already received this message: ' + (initRes.already_sent || 0) + '<br>');

                if (total === 0) {
                    $('#inviteProgress').css('width', '100%').text('100%');
                    $('#inviteLog').append('<b>No members to message.</b><br>');
                    $('#doneBtn').show();
                    return;
                }

                function processNextBatch() {
                    $.ajax({
                        url: "<?php echo base_url('index.php?burial/send_broadcast'); ?>",
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            offset: offset,
                            limit: batchSize,
                            sms_id: activeSmsId
                        },
                        success: function(res) {
                            if (!res || res.success === false) {
                                var batchErr = (res && res.error) ? res.error : 'Batch failed.';
                                $('#inviteLog').append("<div class='text-danger'>" + batchErr + "</div>");
                                $('#doneBtn').show();
                                return;
                            }

                            var processed = res.processed || 0;
                            offset += processed;

                            if (res.logs && res.logs.length > 0) {
                                res.logs.forEach(function(line) {
                                    $('#inviteLog').append($('<div>').text(line).html() + '<br>');
                                });
                            }

                            var percent = Math.round((offset / total) * 100);
                            if (percent > 100) percent = 100;
                            $('#inviteProgress').css('width', percent + '%').text(percent + '%');
                            $('#inviteLog').scrollTop($('#inviteLog')[0].scrollHeight);

                            if (processed > 0 && offset < total) {
                                setTimeout(processNextBatch, 200);
                            } else {
                                $('#inviteLog').append('<b>Finished.</b><br>');
                                $('#inviteProgress').css('width', '100%').text('100%');
                                $('#doneBtn').show();
                            }
                        },
                        error: function(xhr, status, err) {
                            $('#inviteLog').append("<div class='text-danger'>Batch failed: " + err + "</div>");
                            $('#doneBtn').show();
                        }
                    });
                }

                processNextBatch();
            },
            error: function() {
                $('#inviteLog').append("<div class='text-danger'>Could not initialize process.</div>");
                $('#doneBtn').show();
            }
        });
    }

});
</script>
