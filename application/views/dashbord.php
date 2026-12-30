<?php include "includes/admin_header.php"; ?>
<style>
   .dashblock .card { margin: 10px 10px 0 0; }
   .dashboard-stat h3 { font-size: 22px; font-weight: 600; margin: 5px 0 5px; }
   .dashboard-stat h5 { font-size: 14px; color: #666; margin: 0; }
   .chart-card { min-height: 320px; }
   .chart-wrap { position: relative; height: 260px; }
   .live-badge { font-size: 12px; }
</style>
<div class="page-wrapper">
   <div class="row page-titles">
      <div class="col-md-5 align-self-center">
         <h3 class="text-themecolor">Dashboard</h3>
      </div>
      <div class="col-md-7 align-self-center">
         <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo base_url(); ?>admin/dashboard">Home</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
         </ol>
      </div>
   </div>

   <?php $range = http_build_query(array_filter($filter)); // the lists open with the filters of the dashboard ?>
   <div class="container-fluid dashblock dashboardCard">
      
      <?php if ($filter_error !== '') { ?><div class="alert alert-danger mt-2"><?php echo htmlspecialchars($filter_error); ?></div><?php } ?>
      <div class="row">
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo site_url('admin/userlist'); ?>">
                     <h3 id="stat-total-users"><?php echo (int) $total_users; ?></h3>
                     <h5>Total Users</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo site_url('admin/view_driver'); ?>">
                     <h3 id="stat-total-drivers"><?php echo (int) $total_drivers; ?></h3>
                     <h5>Total Drivers</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo Admin_list::e(site_url('admin/pointview') . '?accept_reject=start' . ($range ? '&' . $range : '')); ?>">
                     <h3 id="stat-active-bookings"><?php echo (int) $active_bookings; ?></h3>
                     <h5>On Going Bookings</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo Admin_list::e(site_url('admin/pointview') . '?accept_reject=all' . ($range ? '&' . $range : '')); ?>">
                     <h3 id="stat-total-bookings"><?php echo (int) $total_bookings; ?></h3>
                     <h5>All Bookings</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo Admin_list::e(site_url('admin/admin_commission') . '?accept_reject=complete' . ($range ? '&' . $range : '')); ?>">
                     <h3 id="stat-total-earnings">₹<?php echo number_format($total_earnings, 2); ?></h3>
                     <h5>Commission Earned (completed rides)</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo Admin_list::e(site_url('admin/admin_commission') . '?accept_reject=complete&day=today' . ($filter['city'] !== '' ? '&city=' . urlencode($filter['city']) : '')); ?>">
                     <h3 id="stat-today-earnings">₹<?php echo number_format($today_earnings, 2); ?></h3>
                     <h5>Commission Earned Today</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo Admin_list::e(site_url('admin/admin_commission') . '?accept_reject=disputed' . ($range ? '&' . $range : '')); ?>">
                     <h3 id="stat-review-earnings">₹<?php echo number_format($review_earnings, 2); ?></h3>
                     <h5>Commission To Review (not counted)</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo site_url('admin/payment_request') . '?status=pending'; ?>">
                     <h3 id="stat-pending-payments"><?php echo (int) $pending_payments; ?></h3>
                     <h5>Pending Withdrawal Requests</h5>
                  </a>
               </div>
            </div>
         </div>
         <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card pull-up dashboard-stat">
               <div class="card-body">
                  <a href="<?php echo site_url('admin/view_online_driver'); ?>">
                     <h3 id="stat-online-drivers"><?php echo (int) $online_drivers; ?></h3>
                     <h5>Live Online Drivers</h5>
                  </a>
               </div>
            </div>
         </div>
      </div>

      <div class="row mt-3">
         <div class="col-lg-4 col-md-12">
            <div class="card chart-card">
               <div class="card-body">
                  <h4 class="card-title">Booking Status</h4>
                  <div class="chart-wrap">
                     <canvas id="bookingStatusChart"></canvas>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-lg-4 col-md-12">
            <div class="card chart-card">
               <div class="card-body">
                  <h4 class="card-title">Commission Earned (<?php echo reset($earnings_chart)['date'] . ' - ' . end($earnings_chart)['date']; ?>)</h4>
                  <div class="chart-wrap">
                     <canvas id="earningsChart"></canvas>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-lg-4 col-md-12">
            <div class="card chart-card">
               <div class="card-body">
                  <h4 class="card-title">Bookings by Trip Type</h4>
                  <p id="bookingTypeEmpty" class="text-muted small mb-0" style="display: none;">No data available</p>
                  <div class="chart-wrap">
                     <canvas id="bookingTypeChart"></canvas>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="row mt-3">
         <div class="col-12">
            <div class="card">
               <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                     <h4 class="card-title m-0">Live Driver Availability</h4>
                     <span class="badge badge-success live-badge" id="live-driver-count"><?php echo (int) $online_drivers; ?> online</span>
                  </div>
                  <div class="table-responsive">
                     <table id="liveDriversTable" class="table table-bordered table-striped" width="100%">
                        <thead>
                           <tr>
                              <th>#</th>
                              <th>Driver Name</th>
                              <th>Phone</th>
                              <th>Latitude</th>
                              <th>Longitude</th>
                              <th>Last Update</th>
                              <th>Action</th>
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
                                    <td>
                                       <a href="<?php echo site_url('admin/view_driver'); ?>" class="btn btn-sm btn-info" title="View Drivers">
                                          <i class="fa fa-eye"></i>
                                       </a>
                                    </td>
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
   </div>
</div>

<?php include "includes/admin-footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script>
(function() {
   var bookingStatus = <?php echo json_encode($booking_status); ?>;
   var earningsChartData = <?php echo json_encode($earnings_chart); ?>;
   var bookingTypes = <?php echo json_encode($booking_types); ?>;

   var statusChart, earningsLineChart, typeChart, liveDriversTable;

   function initCharts() {
      var statusCtx = document.getElementById('bookingStatusChart');
      if (statusCtx) {
         statusChart = new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
               labels: ['Pending', 'Ongoing', 'Completed', 'Cancelled', 'Needs review'],
               datasets: [{
                  data: [
                     bookingStatus.pending,
                     bookingStatus.ongoing,
                     bookingStatus.completed,
                     bookingStatus.cancelled,
                  bookingStatus.disputed
                  ],
                  backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#dc3545', '#6c757d']
               }]
            },
            options: {
               responsive: true,
               maintainAspectRatio: false,
               legend: { position: 'bottom' }
            }
         });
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
                  borderColor: '#1976d2',
                  backgroundColor: 'rgba(25, 118, 210, 0.1)',
                  fill: true,
                  lineTension: 0.3
               }]
            },
            options: {
               responsive: true,
               maintainAspectRatio: false,
               scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
               }
            }
         });
      }

      var typeCtx = document.getElementById('bookingTypeChart');
      if (typeCtx) {
         typeChart = new Chart(typeCtx.getContext('2d'), {
            type: 'bar',
            data: {
               labels: bookingTypes.map(function(item) { return item.booking_type; }),
               datasets: [{
                  label: 'Bookings',
                  data: bookingTypes.map(function(item) { return parseInt(item.count, 10); }),
                  backgroundColor: '#26c6da'
               }]
            },
            options: {
               responsive: true,
               maintainAspectRatio: false,
               legend: { display: false },
               scales: {
                  yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }]
               }
            }
         });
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

   function updateStats(data) {
      $('#stat-total-users').text(data.total_users);
      $('#stat-total-drivers').text(data.total_drivers);
      $('#stat-active-bookings').text(data.active_bookings);
      $('#stat-total-bookings').text(data.total_bookings);
      $('#stat-total-earnings').text('₹' + Number(data.total_earnings).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#stat-today-earnings').text('₹' + Number(data.today_earnings).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#stat-review-earnings').text('₹' + Number(data.review_earnings).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      $('#stat-pending-payments').text(data.pending_payments);
      $('#stat-online-drivers').text(data.online_drivers);
      $('#live-driver-count').text(data.online_drivers + ' online');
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
         typeChart.data.labels = data.booking_types.map(function(item) { return item.booking_type; });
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
               '<a href="<?php echo site_url('admin/view_driver'); ?>" class="btn btn-sm btn-info" title="View Drivers"><i class="fa fa-eye"></i></a>'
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
