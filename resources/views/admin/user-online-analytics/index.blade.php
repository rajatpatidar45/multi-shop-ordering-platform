@extends('admin.layout.app')
@section('content')
@push('styles')
<style>
    .card {
        box-shadow: 0 0.15rem 1.75rem 0 rgba(33, 40, 50, 0.15);
        border: none;
    }

    .card-body {
        padding: 1.5rem;
    }

    #live-indicator {
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% {
            opacity: 1;
        }

        50% {
            opacity: 0.5;
        }

        100% {
            opacity: 1;
        }
    }

    .table th {
        border-top: none;
        background-color: #f8f9fa;
        font-weight: 600;
    }
</style>
@endpush
<section class="section">
    <div id="card-div">
        <!-- Stats Cards -->
        <div class="row justify-content-around">
            <div class="col-lg-11 col-md-11 col-sm-11">
                <div class="row justify-content-around">
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="d-flex  align-items-center mb-4">
                            <h1 class="">User Online Analytics</h1>
                            <button type="button" class="btn btn-primary ml-4" id="refresh-stats"><i class="fas fa-sync"></i> Refresh</button>
                        </div>
                    </div>
                </div>
                <div class="row mb-4">
                    <div class="col-xl-4 col-md-4 col-sm-6 mb-3">
                        <div class="small-box camp_bg_card_color user-cards">
                            <div class="inner">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h3 class="" id="currently-online">{{ $stats['currently_online'] }}</h3>
                                        <p class="">Currently Online</p>
                                    </div>
                                </div>
                            </div>
                            <div class="icon">
                                <i class="fas fa-circle cal_del_icon icon_top_bott_p"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-4 col-sm-6 mb-3">
                        <div class="small-box camp_bg_card_color user-cards">
                            <div class="inner">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h3 class="" id="last_24_hours">{{ $stats['last_24_hours'] }}</h3>
                                        <p class="text-black small">Last 24 Hours</p>
                                    </div>
                                </div>
                            </div>
                            <div class="icon">
                                <i class="fas fa-clock cal_del_icon icon_top_bott_p"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-4 col-sm-6 mb-3">
                        <div class="small-box camp_bg_card_color user-cards">
                            <div class="inner">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h3 class="" id="last_7_days">{{ $stats['last_7_days'] }}</h3>
                                        <p class="text-black small">Last 7 Days</p>
                                    </div>
                                </div>
                            </div>
                            <div class="icon">
                                <i class="fas fa-calendar-week cal_del_icon icon_top_bott_p"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-4 col-sm-6 mb-3">
                        <div class="small-box camp_bg_card_color user-cards">
                            <div class="inner">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h3 class="" id="last_30_days">{{ $stats['last_30_days'] }}</h3>
                                        <p class="">Last 30 Days</p>
                                    </div>
                                </div>
                            </div>
                            <div class="icon">
                                <i class="fas fa-calendar-alt cal_del_icon icon_top_bott_p"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-4 col-sm-6 mb-3">
                        <div class="small-box camp_bg_card_color user-cards">
                            <div class="inner">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h3 class="" id="active_unique_users">{{ $stats['currently_online'] }} / {{ $stats['total_users'] }}</h3>
                                        <p class="">Total Active unique Users</p>
                                    </div>
                                </div>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users cal_del_icon icon_top_bott_p"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-4 col-sm-6 mb-3">
                        <div class="small-box camp_bg_card_color user-cards">
                            <div class="inner">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h3 class="">{{ $stats['avg_session_duration'] }}</h3>
                                        <p class="">Avg Session (min)</p>
                                    </div>
                                </div>
                            </div>
                            <div class="icon">
                                <i class="fas fa-stopwatch cal_del_icon icon_top_bott_p"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Charts -->
                <div class="row">
                    <!-- Hourly Chart -->
                    <div class="col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Last 24 Hours Activity</h5>
                                <small class="text-muted">Hourly breakdown</small>
                            </div>
                            <div class="card-body pt-2 pb-2">
                                <canvas id="hourlyChart" width="450" height="300"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- last 7 days Chart -->
                    <div class="col-lg-6 mb-4">
                        <div class="card ">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Last 7 days Activity</h5>
                                <small class="text-muted">Weekly breakdown</small>
                            </div>
                            <div class="card-body pt-2 pb-2">
                                {{-- <canvas id="monthlyChart" width="400" height="200"></canvas> --}}
                                <canvas id="last7DaysChart" width="450" height="300"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Daily Chart -->
                    <div class="col-lg-6 mb-4">
                        <div class="card ">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Last 30 days Activity</h5>
                                <small class="text-muted">Monthly breakdown</small>
                            </div>
                            <div class="card-body pt-2 pb-2">
                                <canvas id="dailyChart" width="450" height="300"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-12 mb-4">
                        <div class="card ">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Shop Activity</h5>
                                <small class="text-muted"></small>
                            </div>
                            <div class="card-body pt-2 pb-2"  style="overflow-x: auto;">
                                <div style="min-width: 450px;"> 
                                    <canvas id="ShopChart" width="1600" height="300"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

</section>
@endsection
@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
                // Chart data from Laravel
                const chartData = @json($chartData);


                // Chart configurations
                const chartOptions = {
                    responsive: false,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                };

                // Hourly Chart
                const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
                new Chart(hourlyCtx, {
                    type: 'line',
                    data: {
                        labels: chartData.hourly.map(item => item.time),
                        datasets: [{
                            label: 'Users',
                            data: chartData.hourly.map(item => item.users),
                            borderColor: '#0288d1 ',
                            backgroundColor: 'rgba(2, 136, 209, 0.2)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: chartOptions
                });

                // Daily Chart
                const dailyCtx = document.getElementById('dailyChart').getContext('2d');
                new Chart(dailyCtx, {
                    type: 'bar',
                    data: {
                        labels: chartData.daily.map(item => item.date),
                        datasets: [{
                            label: 'Users',
                            data: chartData.daily.map(item => item.users),
                            backgroundColor: '#007bff',
                            borderColor: '#0056b3',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        ...chartOptions,
                        scales: {
                            ...chartOptions.scales,
                            x: {
                                ticks: {
                                    maxRotation: 45
                                }
                            }
                        }
                    }
                });

                const shopCtx = document.getElementById('ShopChart').getContext('2d');
                new Chart(shopCtx, {
                    type: 'bar',
                    data: {
                        labels: chartData.shop.map(item => item.shop_name),
                        datasets: [{
                            label: 'Users',
                            data: chartData.shop.map(item => item.users),
                            backgroundColor: '#007bff',
                            borderColor: '#0056b3',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        ...chartOptions,
                        scales: {
                            ...chartOptions.scales,
                            x: {
                                ticks: {
                                    maxRotation: 45
                                }
                            }
                        }
                    }
                });

                // Last 7 Days Chart
                const last7DaysCtx = document.getElementById('last7DaysChart').getContext('2d');
                const last7days = Array.isArray(chartData.last7days) ? chartData.last7days : [];
                new Chart(last7DaysCtx, {
                    type: 'line',
                    data: {
                        labels: last7days.map(item => item.date),
                        datasets: [{
                            label: 'Users',
                            data: last7days.map(item => item.users),
                            borderColor: '#ffc107',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: chartOptions
                });

                $(document).ready(function() {
                    $('#refresh-stats').on('click', function() {
                        // $.ajax({
                        //     url: '{{ route("event.online.analytics.stats", ["campaign" => request()->campaign->slug]) }}',
                        //     method: 'GET',
                        //     dataType: 'json',
                        //     success: function(data) {
                        //         $('#currently-online').text(data.currently_online);
                        //         $('#last_24_hours').text(data.currently_online);
                        //         $('#last_7_days').text(data.currently_online);
                        //         $('#last_30_days').text(data.currently_online);
                        //         $('#active_unique_users').text(data.currently_online + ' / ' + data.total_users);
                        //     },
                        //     error: function(xhr, status, error) {
                        //         console.error('Error fetching real-time stats:', error);
                        //     }
                        // });
                        location.reload();
                    });
                });

                });
</script>
@endsection