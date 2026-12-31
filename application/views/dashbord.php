<?php include "includes/admin_header.php"; ?>
<?php
$range = http_build_query(array_filter($filter)); // the lists open with the filters of the dashboard
$range = $range ? '&' . $range : '';
$money = function ($amount) {
   return '₹' . number_format($amount, 2);
};

// id of the figure, value, label, address, icon. updateStats() below refreshes them every 30 seconds
$attention = array(
   array('stat-pending-payments', (int) $pending_payments, 'Withdrawals waiting', 'admin/payment_request?status=pending', 'fa-money-bill-transfer'),
   array('stat-review-bookings', (int) $booking_status['disputed'], 'Rides to review', 'admin/pointview?accept_reject=disputed' . $range, 'fa-route'),
);
if ($open_sos !== null) { // null: this role cannot open these pages
   array_unshift($attention, array('stat-open-sos', $open_sos, 'Open SOS alerts', 'admin/sos_alerts?status=triggered', 'fa-life-ring'));
   $attention[] = array('stat-unanswered-chats', $unanswered_chats, 'Unanswered chats', 'admin/support_message?answer=open', 'fa-comments');
}
$figures = array(
   array('stat-active-bookings', (int) $active_bookings, 'Ongoing rides', 'admin/pointview?accept_reject=start' . $range),
   array('stat-online-drivers', (int) $online_drivers, 'Online drivers', 'admin/view_online_driver'),
   array('stat-today-earnings', $money($today_earnings), 'Commission earned today', 'admin/admin_commission?accept_reject=complete&day=today' . ($filter['city'] !== '' ? '&city=' . urlencode($filter['city']) : '')),
   array('stat-total-earnings', $money($total_earnings), 'Commission earned, completed rides', 'admin/admin_commission?accept_reject=complete' . $range),
   array('stat-total-bookings', (int) $total_bookings, 'All rides', 'admin/pointview?accept_reject=all' . $range),
   array('stat-total-users', (int) $total_users, 'Customers', 'admin/userlist'),
   array('stat-total-drivers', (int) $total_drivers, 'Drivers, incl. rejected', 'admin/view_driver'),
);
?>
<div class="page-wrapper">
   <div class="row page-titles">
      <div class="col-md-5 align-self-center">
         <h3 class="text-themecolor">Dashboard</h3>
      </div>
   </div>

   <div class="container-fluid dashblock dashboardCard">

      <?php if ($filter_error !== '') { ?><div class="alert alert-danger mt-2"><?php echo htmlspecialchars($filter_error); ?></div><?php } ?>

      <h4 class="ui-section">Needs attention</h4>
      <div class="ui-figures">
         <?php foreach ($attention as $figure) { ?>
         <div class="card dashboard-stat is-attention<?= $figure[0] === 'stat-open-sos' ? ' is-urgent' : '' ?><?= $figure[1] > 0 ? ' is-open' : '' ?>">
            <div class="card-body">
               <i class="fa-solid <?= $figure[4] ?>" aria-hidden="true"></i>
               <a href="<?= Admin_list::e(site_url($figure[3])) ?>">
                  <h3 id="<?= $figure[0] ?>"><?= $figure[1] ?></h3>
                  <h5><?= $figure[2] ?></h5>
               </a>
               <?php if ($figure[0] === 'stat-review-bookings') { ?>
               <a class="small" href="<?= Admin_list::e(site_url('admin/admin_commission?accept_reject=disputed' . $range)) ?>">Commission <span id="stat-review-earnings"><?= $money($review_earnings) ?></span>, not counted</a>
               <?php } ?>
            </div>
         </div>
         <?php } ?>
      </div>

      <h4 class="ui-section">Today and total</h4>
      <div class="ui-figures">
         <?php foreach ($figures as $figure) { ?>
         <div class="card dashboard-stat">
            <div class="card-body">
               <a href="<?= Admin_list::e(site_url($figure[3])) ?>">
                  <h3 id="<?= $figure[0] ?>"><?= $figure[1] ?></h3>
                  <h5><?= $figure[2] ?></h5>
               </a>
            </div>
         </div>
         <?php } ?>
      </div>

      <div class="row mt-3">
         <div class="col-lg-4 col-md-12">
            <div class="card chart-card">
               <div class="card-body">
                  <h4 class="card-title">Commission per day <small class="text-muted"><?php echo reset($earnings_chart)['date'] . ' to ' . end($earnings_chart)['date']; ?></small></h4>
                  <div class="chart-wrap">
                     <canvas id="earningsChart" role="img" aria-label="Line chart: commission earned per day"></canvas>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-lg-4 col-md-6">
            <div class="card chart-card">
               <div class="card-body">
                  <h4 class="card-title">Rides by status</h4>
                  <div class="chart-wrap">
                     <canvas id="bookingStatusChart" role="img" aria-label="Bar chart: number of rides by status"></canvas>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-lg-4 col-md-6">
            <div class="card chart-card">
               <div class="card-body">
                  <h4 class="card-title">Rides by trip type</h4>
                  <p id="bookingTypeEmpty" class="text-muted small mb-0" style="display: none;">No data available</p>
                  <div class="chart-wrap">
                     <canvas id="bookingTypeChart" role="img" aria-label="Bar chart: number of rides by trip type"></canvas>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="card">
         <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
               <h4 class="card-title m-0">Online drivers</h4>
               <span class="badge badge-success live-badge" id="live-driver-count"><?php echo (int) $online_drivers; ?> online</span>
            </div>
            <div class="table-responsive">
               <table id="liveDriversTable" class="table table-bordered table-striped" width="100%">
                  <thead>
                     <tr>
                        <th>#</th>
                        <th class="ui-main">Driver Name</th>
                        <th class="ui-main">Phone</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th class="ui-main">Last Update</th>
                        <th class="ui-main ui-act">Action</th>
                     </tr>
                  </thead>
                  <tbody id="live-drivers-body">
                     <?php if (!empty($live_drivers)) { ?>
                        <?php $i = 1; foreach ($live_drivers as $driver) { ?>
                           <tr>
                              <td><?php echo $i++; ?></td>
                              <td><?php echo htmlspecialchars($driver['user_name']); ?></td>
                              <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                              <td><?php echo htmlspecialchars($driver['latitude']); ?></td>
                              <td><?php echo htmlspecialchars($driver['longitude']); ?></td>
                              <td><?php echo !empty($driver['last_location_update']) ? htmlspecialchars($driver['last_location_update']) : '-'; ?></td>
                              <td><a href="<?php echo site_url('admin/view_driver'); ?>" class="btn btn-sm btn-info" title="View Drivers"><i class="fa-solid fa-id-card"></i> Drivers</a></td>
                           </tr>
                        <?php } ?>
                     <?php } else { ?>
                        <tr>
                           <td colspan="7" class="text-center">No online drivers right now</td>
                        </tr>
                     <?php } ?>
                  </tbody>
               </table>
            </div>
         </div>
      </div>
   </div>
</div>

<?php include "includes/admin-footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script>
(function() {
   var bookingStatus = <?php echo json_encode($booking_status, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
   var earningsChartData = <?php echo json_encode($earnings_chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
   var bookingTypes = <?php echo json_encode($booking_types, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;

   var statusChart, earningsLineChart, typeChart, liveDriversTable;

   // number at the end of each bar, so that nobody has to compare it with an axis
   var barValues = {
      afterDatasetsDraw: function(chart) {
         var ctx = chart.ctx;
         ctx.save();
         ctx.font = '500 12px Poppins, sans-serif';
         ctx.fillStyle = '#1f2937';
         ctx.textBaseline = 'middle';
         chart.getDatasetMeta(0).data.forEach(function(bar, i) {
            ctx.fillText(Number(chart.data.datasets[0].data[i]).toLocaleString('en-IN'), bar._model.x + 6, bar._model.y);
         });
         ctx.restore();
      }
   };

   function barChart(canvas, labels, data, colors) {
      return new Chart(canvas.getContext('2d'), {
         type: 'horizontalBar',
         plugins: [barValues],
         data: {
            labels: labels,
            datasets: [{ label: 'Rides', data: data, backgroundColor: colors, barThickness: 20 }]
         },
         options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            layout: { padding: { right: 52 } },
            scales: {
               xAxes: [{ display: false, ticks: { beginAtZero: true } }],
               yAxes: [{ gridLines: { display: false, drawBorder: false }, ticks: { fontColor: '#4b5563' } }]
            }
         }
      });
   }

   // long names on two lines
   function typeLabels(types) {
      return types.map(function(item) {
         return item.booking_type.length > 16 ? item.booking_type.replace(/^(.{8,}?) /, '$1\n').split('\n') : item.booking_type;
      });
   }

   function initCharts() {
      if (typeof Chart === 'undefined') return;
      Chart.defaults.global.defaultFontFamily = 'Poppins, sans-serif';
      Chart.defaults.global.defaultFontColor = '#4b5563';

      var statusCanvas = document.getElementById('bookingStatusChart');
      if (statusCanvas) {
         // the same colours as the status words in the lists
         statusChart = barChart(statusCanvas, ['Pending', 'Ongoing', 'Completed', 'Cancelled', 'Needs review'],
            [bookingStatus.pending, bookingStatus.ongoing, bookingStatus.completed, bookingStatus.cancelled, bookingStatus.disputed],
            ['#d97706', '#2563eb', '#16a34a', '#dc2626', '#6b7280']);
      }

      var earningsCtx = document.getElementById('earningsChart');
      if (earningsCtx) {
         earningsLineChart = new Chart(earningsCtx.getContext('2d'), {
            type: 'line',
            data: {
               labels: earningsChartData.map(function(item) { return item.date; }),
               datasets: [{
                  label: 'Earnings (₹)',
                  data: earningsChartData.map(function(item) { return item.amount; }),
                  borderColor: '#2563eb',
                  borderWidth: 2,
                  backgroundColor: 'rgba(37, 99, 235, 0.1)',
                  pointBackgroundColor: '#2563eb',
                  pointBorderColor: '#ffffff',
                  pointBorderWidth: 2,
                  pointRadius: 4,
                  pointHitRadius: 14,
                  fill: true,
                  lineTension: 0
               }]
            },
            options: {
               responsive: true,
               maintainAspectRatio: false,
               legend: { display: false },
               scales: {
                  xAxes: [{ gridLines: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } }],
                  yAxes: [{
                     gridLines: { color: '#eceef2', drawBorder: false, zeroLineColor: '#c9d0d9' },
                     ticks: { beginAtZero: true, maxTicksLimit: 6, callback: function(value) { return '₹' + Number(value).toLocaleString('en-IN'); } }
                  }]
               }
            }
         });
      }

      var typeCanvas = document.getElementById('bookingTypeChart');
      if (typeCanvas) {
         typeChart = barChart(typeCanvas, typeLabels(bookingTypes),
            bookingTypes.map(function(item) { return parseInt(item.count, 10); }), '#2563eb');
         $('#bookingTypeEmpty').toggle(!bookingTypes.length);
      }
   }

   function initLiveDriversTable() {
      if (!$.fn.DataTable || !$('#liveDriversTable').length) return;
      if ($.fn.DataTable.isDataTable('#liveDriversTable')) {
         liveDriversTable = $('#liveDriversTable').DataTable();
         return;
      }
      liveDriversTable = $('#liveDriversTable').DataTable({
         pageLength: 10,
         lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
         order: [[0, 'asc']],
         responsive: true,
         language: { searchPlaceholder: 'Search drivers...' }
      });
   }

   function attention(id, value) {
      $(id).text(value).closest('.card').toggleClass('is-open', value > 0);
   }

   function updateStats(data) {
      $('#stat-total-users').text(data.total_users);
      $('#stat-total-drivers').text(data.total_drivers);
      $('#stat-active-bookings').text(data.active_bookings);
      $('#stat-total-bookings').text(data.total_bookings);
      $('#stat-total-earnings').text('₹' + Number(data.total_earnings).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#stat-today-earnings').text('₹' + Number(data.today_earnings).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#stat-review-earnings').text('₹' + Number(data.review_earnings).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#stat-online-drivers').text(data.online_drivers);
      $('#live-driver-count').text(data.online_drivers + ' online');
      attention('#stat-pending-payments', data.pending_payments);
      attention('#stat-review-bookings', data.booking_status.disputed);
      attention('#stat-open-sos', data.open_sos);
      attention('#stat-unanswered-chats', data.unanswered_chats);
   }

   function updateCharts(data) {
      if (statusChart) {
         statusChart.data.datasets[0].data = [
            data.booking_status.pending,
            data.booking_status.ongoing,
            data.booking_status.completed,
            data.booking_status.cancelled,
            data.booking_status.disputed
         ];
         statusChart.update();
      }
      if (earningsLineChart) {
         earningsLineChart.data.labels = data.earnings_chart.map(function(item) { return item.date; });
         earningsLineChart.data.datasets[0].data = data.earnings_chart.map(function(item) { return item.amount; });
         earningsLineChart.update();
      }
      if (typeChart) {
         typeChart.data.labels = typeLabels(data.booking_types);
         typeChart.data.datasets[0].data = data.booking_types.map(function(item) { return parseInt(item.count, 10); });
         typeChart.update();
         $('#bookingTypeEmpty').toggle(!data.booking_types.length);
      }
   }

   function updateLiveDriversTable(drivers) {
      if (!liveDriversTable) return;
      liveDriversTable.clear();
      if (drivers && drivers.length) {
         drivers.forEach(function(driver, index) {
            liveDriversTable.row.add([
               index + 1,
               $('<i>').text(driver.user_name || '-').html(),
               $('<i>').text(driver.phone || '-').html(),
               driver.latitude || '-',
               driver.longitude || '-',
               driver.last_location_update || '-',
               '<a href="<?php echo site_url('admin/view_driver'); ?>" class="btn btn-sm btn-info" title="View Drivers"><i class="fa-solid fa-id-card"></i> Drivers</a>'
            ]);
         });
      }
      liveDriversTable.draw(false);
   }

   function refreshDashboard() {
      $.getJSON('<?php echo base_url('admin/get_dashboard_data'); ?>' + window.location.search, function(data) {
         if (!data || data.error) return;
         updateStats(data);
         updateCharts(data);
         updateLiveDriversTable(data.live_drivers);
      });
   }

   $(function() {
      initCharts();
      initLiveDriversTable();
      setInterval(refreshDashboard, 30000);
   });
})();
</script>
