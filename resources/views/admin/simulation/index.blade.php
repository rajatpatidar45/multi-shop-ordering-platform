@extends('admin.layout.app')
@section('content')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/simulationtable.css?v=1.0.6') }}">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

     <div class="container">

        <form method="GET" action="{{ route('simulation.index',['campaign'=> request()->campaign->slug ]) }}" class="d-flex align-items-center p-0 row"  style="gap:10px; margin-top:10px;">
            <!-- <div class="label-text-form">
                <label for="fromUsers" class="form-label mb-0">From :</label>
                <input type="number" id="fromUsers" name="from_users" class="form-control" placeholder="Enter number of users" min="1" max="200" value="{{request()->from_users ?? ''}}">
            </div> -->

            <div class="row">

                <div class="col-lg-8">
                    <div class="bg_color row">
                        <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                            <div class="form-group">
                                <label class="form-label">Select Shop</label>
                                <!-- <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="toggleAllSubCampaigns">
                                    <label class="form-check-label" for="toggleAllSubCampaigns">Select All</label>
                                </div> -->
                                <div class="row">
                                    @foreach ($shops as $shop)
                                        <div class="col-12 col-md-4">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input select-shop"
                                                    type="checkbox"
                                                    name="shop_id[]"
                                                    data-store-name="{{ $shop->name }}"
                                                    id="shop{{ $shop->id }}"
                                                    value="{{ $shop->id }}"
                                                    {{ request()->shop_id == $shop->id ? 'checked' : '' }}  {{$shop->prize_status == 0 ? 'disabled' : ''}}>
                                                <label class="form-check-label" for="shop{{ $shop->id }}" >
                                                    {{ $shop->name }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 ml-4">
                    <div class="bg_color row">
                        <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                            <div class="form-group">
                                <label class="form-label">Select Campaign</label>
                                <div class="row">
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input
                                                class="form-check-input select-sub-campaign"
                                                type="checkbox"
                                                id="sub-campaign-all"
                                                value="all">
                                            <label class="form-check-label" for="sub-campaign-all">
                                                All
                                            </label>
                                        </div>
                                    </div>
                                    @foreach ($sub_campaigns as $sub_campaign)
                                        <div class="col-12">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input select-sub-campaign"
                                                    type="checkbox"
                                                    name="sub_campaign_id[]"
                                                    data-store-name="{{ $sub_campaign->title }}"
                                                    id="sub-campaign{{ $sub_campaign->id }}"
                                                    value="{{ $sub_campaign->id }}"
                                                    {{ request()->sub_campaign_id == $sub_campaign->id ? 'checked' : '' }}>
                                                <label class="form-check-label" for="sub-campaign{{ $sub_campaign->id }}" >
                                                    {{ $sub_campaign->title }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                               <script>
                                    document.addEventListener('DOMContentLoaded', function () {
                                        // ✅ Shop selection: Max 2 shops
                                        const shopCheckboxes = document.querySelectorAll('.select-shop');

                                        function updateShopSelection() {
                                            const selectedShops = Array.from(shopCheckboxes).filter(cb => cb.checked);
                                            const maxAllowed = 4;

                                            shopCheckboxes.forEach(cb => {
                                                // Don't touch shops that were already disabled server-side (e.g. prize_status == 0)
                                                const originallyDisabled = cb.hasAttribute('data-disabled-original');

                                                // Allow unchecking any checked checkbox
                                                if (cb.checked) {
                                                    cb.disabled = false;
                                                } else {
                                                    // If 2 shops are selected, disable unselected shops (except those already disabled)
                                                    cb.disabled = selectedShops.length >= maxAllowed || originallyDisabled;
                                                }
                                            });
                                        }

                                        shopCheckboxes.forEach(cb => {
                                            // Save originally disabled checkboxes (from Laravel) using a custom attribute
                                            if (cb.disabled) {
                                                cb.setAttribute('data-disabled-original', 'true');
                                            }

                                            cb.addEventListener('change', updateShopSelection);
                                        });

                                        updateShopSelection(); // Initialize on page load

                                        // ✅ Sub-campaign "Select All" logic
                                        const allCheckbox = document.getElementById('sub-campaign-all');
                                        const campaignCheckboxes = document.querySelectorAll('.select-sub-campaign:not(#sub-campaign-all)');

                                        if (allCheckbox) {
                                            allCheckbox.addEventListener('change', function () {
                                                campaignCheckboxes.forEach(cb => {
                                                    cb.checked = allCheckbox.checked;
                                                });
                                            });

                                            campaignCheckboxes.forEach(cb => {
                                                cb.addEventListener('change', function () {
                                                    if (!this.checked) {
                                                        allCheckbox.checked = false;
                                                    } else {
                                                        const allChecked = [...campaignCheckboxes].every(cb => cb.checked);
                                                        allCheckbox.checked = allChecked;
                                                    }
                                                });
                                            });
                                        }
                                    });
                                </script>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="label-text-form align-items-start justify-content-start">
                <!-- <label for="toUsers" class="form-label mb-0">To :</label> -->
                <input type="number" id="toUsers" name="to_users" class="form-control mr-4" placeholder="Enter number of users" min="1" max="400" value="{{request()->to_users ?? ''}}" required>
                <button type="submit" class="btn btn-primary"><span id="simulation_button_text"> Simulate </span> <span id="is_simulation"> <i class="fa fa-gear fa-spin" style="font-size:24px"></i></span></button>
            </div>
        </form>
        <div id="approx_simulation_user" data-text="Approx no of users in simulation: ">
            <p></p>
        </div>

        <div class="mt-3" id="progressbar">
            <p id="progress_details"></p>
            <div class="progress-container">
                <div class="progress-bar" style="width: 0%;"></div>
            </div>
            <p id="progress">0% Complete</p>
        </div>
    </div>

    <div id="simulation_container" class="mt-4">
    </div>
    <script>
        var  intervalId = null; // Declare intervalId in the global scope
        const fetchReqRoute = `{{ route('simulation.index', ['campaign' => request()->campaign->slug])}}`;
        function pollForResults(onSuccess, onFailure, interval = 5000) {
            const pollInterval = interval; // Poll every 2.5 seconds
            const progressBar = document.querySelector('.progress-bar');
            const progressText = document.querySelector('#progress');
            const progressDetails = document.querySelector('#progress_details');
            const progressContainer = document.getElementById('progressbar');

            // Show the progress bar when polling starts
            if (progressContainer) {
                progressContainer.style.display = 'block';
            }
            if (intervalId){
                clearInterval(intervalId)
            }
            intervalId = setInterval(() => {
                $("#simulation_button").prop('disabled', true);
                fetch('{{ route("simulation.job.status", ["campaign" => request()->campaign->slug]) }}', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const jobStatus = data.job_status;

                            // Update progress bar
                            if (jobStatus && jobStatus.approximate_winners_users > 0) {
                                const progress = Math.min(
                                    (jobStatus.simulation_winners_count / jobStatus.approximate_winners_users) * 100,
                                    100
                                );
                                progressDetails.textContent = `Simulation for ${jobStatus.shops.map(shop => shop.name).join(' & ')} | ${jobStatus.no_of_days} Days | ${jobStatus.no_of_users} Users/Day | ${jobStatus.approximate_winners_users} Approximate Winners`;
                                progressBar.style.width = `${progress}%`;
                                progressText.textContent = `${progress.toFixed(2)}% Complete | ${jobStatus.simulation_winners_count}/${jobStatus.approximate_winners_users} Winners`;
                            }

                            if (jobStatus.status === 'completed') {
                                $("#simulation_button").prop('disabled', false);
                                progressBar.style.width = `100%`;
                                progressText.textContent = `${(100).toFixed(2)}% Complete`;
                                setTimeout(() => {
                                    if (progressContainer) {
                                        progressContainer.style.display = 'none'; // Hide the progress bar after completion
                                        progressBar.style.width = `0%`;
                                        progressText.textContent = `${(0).toFixed(2)}% Complete`;
                                    }
                                }, 1000);
                                clearInterval(intervalId); // Stop polling
                                onSuccess(data); // Call success callback
                            } else if (jobStatus.status === 'failed') {
                                clearInterval(intervalId); // Stop polling
                                onFailure(new Error('Simulation failed.'));
                                $("#simulation_button").prop('disabled', false);
                            }
                        } else {
                            $("#simulation_button").prop('disabled', false);
                            clearInterval(intervalId); // Stop polling
                            onFailure(new Error('Simulation failed.'));
                        }
                    })
                    .catch(error => {
                        clearInterval(intervalId); // Stop polling
                        onFailure(error); // Call failure callback
                    });
            }, pollInterval);
        }

        function handlePolling(title = 'Simulation in progress...', interval = 8500) {
            $('#simulation_button_text').text(title);
            $("#simulation_button").prop('disabled', true);
            $("#is_simulation").show();
            pollForResults((data) => {
                if (data.job_status && data.job_status.status === 'completed') {
                    $("#simulation_button").prop('disabled', false);
                    $("#is_simulation").hide();
                    fetch_winners_data(data.job_status.shops.map(shop => shop.id).join(','), data.job_status.sub_campaigns?.map(sub => sub.id).join(','));
                } else {
                    console.info(`Simulation for #store: ${storeName} | #users:${toUsers} is still running...`);
                }
            }, (error) => {
                console.error('Error:', error);
            }, interval);
        }
        function  fetch_winners_data(shopIds, subcampaign_ids = null) {
            $("#simulation_button").prop('disabled', true);
            $("#is_simulation").show();
            fetch(`${fetchReqRoute}?shop_ids=${shopIds}${subcampaign_ids == null ? '' : '&subcampaign_ids=' + subcampaign_ids}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
            })
                .then(response => {
                    // const endTime = performance.now(); // Record end time
                    // const timeTaken = endTime - startTime; // Calculate time taken
                    // console.info(`Simulation for #store: ${storeName} | #users:${toUsers} request took ${(timeTaken / 1000).toFixed(2)} seconds`);
                    $('#simulation_button_text').text('Simulate');
                    $("#simulation_button").prop('disabled', false);
                    $("#is_simulation").hide();
                    return response.json()
                })
                .then(data => {
                    if (data.success) {
                        const resultsContainer = document.getElementById('simulation_container');
                        resultsContainer.innerHTML = data.view;
                        var dailyPrizeCounts =  data.data.dailyPrizeCounts;
                        var subcampaignPrizePercentages = data.data.subcampaignPrizePercentages;
                        var subCampaigns = data.data.dailyStats.subcampaigns;
                        var timeSeries = data.data.dailyStats.series;
                        var shops = data.data.shops;
                        var job_shops = data.data.job_status.shops;
                        console.info({ data: data.data})
                        init(dailyPrizeCounts, subCampaigns, subcampaignPrizePercentages, timeSeries, shops, shopIds, () => {
                            document.getElementById('selectshopdropdown-filter').addEventListener('change', e => {

                                const ids = e.target.value == '' ? job_shops.map(shop => shop.id) : [e.target.value];
                                console.info({ids});
                               fetch_winners_data(ids, subcampaign_ids)
                            });
                        });
                    } else {
                        alert('Simulation failed.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred.');
                });
        }
        document.addEventListener('DOMContentLoaded', function () {

            const toUsersInput = document.getElementById('toUsers');
            const approxSimulationUser = document.getElementById('approx_simulation_user');
            const approxSimulationText = approxSimulationUser.getAttribute('data-text');
            const approxSimulationParagraph = approxSimulationUser.querySelector('p');

            toUsersInput.addEventListener('input', function () {

                let inputValue = parseInt(toUsersInput.value ?? 0);
                if (isNaN(inputValue) || inputValue < 0) {
                    inputValue = 0;
                }
                approxSimulationParagraph.textContent = `${approxSimulationText} ${inputValue * {{$no_of_days}}}`;
            });

            const progressBar = document.getElementById('progressbar');
            if (progressBar) {
                progressBar.style.display = 'none'; // Hide the progress bar
            }



            const simulateButton = document.querySelector('button[type="submit"]');
            $("#is_simulation").hide();
            simulateButton.addEventListener('click', function (event) {

                event.preventDefault();

                const toUsers = document.getElementById('toUsers').value;
                const selectedShopCheckboxes = document.querySelectorAll('input[name="shop_id[]"]:checked');
                const selectedSubCampaignsCheckboxes = document.querySelectorAll('input[name="sub_campaign_id[]"]:checked');
                const shopIds = Array.from(selectedShopCheckboxes).map(cb => cb.value);
                const sub_campaigns = Array.from(selectedSubCampaignsCheckboxes).map(cb => cb.value);

                const storeName = document.querySelector('input[name="shop_id"]:checked')?.dataset.storeName;
                if (!toUsers) {
                    alert('Please Enter Users.');
                    return;
                }else if (shopIds.length < 1){
                    alert('Please select the shop.');
                    return;
                }
                if (toUsers > 400) {
                    alert('The number of users cannot exceed 400.');
                    document.getElementById('toUsers').value = 400;
                    return;
                }
                const campaignId = '{{ request()->campaign->id }}';
                $("#simulation_container").empty();
                $("#is_simulation").show();
                $("#simulation_button").prop('disabled', true);



                fetch(`{{ route('simulation.job.index', ['campaign' => request()->campaign->slug]) }}?to_users=${toUsers}&shop_ids=${shopIds}&sub_campaign_ids=${sub_campaigns}`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                }).then(response => {
                    return response.json();
                }).then(data => {
                    if (data.success) {
                        handlePolling();
                    } else {
                        alert(data.message);
                        $("#simulation_button").prop('disabled', false);
                        $("#is_simulation").hide();
                    }
                });

                // const startTime = performance.now(); // Record start time

                {{--fetch(`{{ route('simulation.index', ['campaign' => request()->campaign->slug])}}?to_users=${toUsers}&shop_id=${shopId}`, {--}}
                {{--    method: 'POST',--}}
                {{--    headers: {--}}
                {{--        'Content-Type': 'application/json',--}}
                {{--        'X-Requested-With': 'XMLHttpRequest',--}}
                {{--        'X-CSRF-TOKEN': '{{ csrf_token() }}',--}}
                {{--    },--}}
                {{--})--}}
                {{--    .then(response => {--}}
                {{--        const endTime = performance.now(); // Record end time--}}
                {{--        const timeTaken = endTime - startTime; // Calculate time taken--}}
                {{--        console.info(`Simulation for #store: ${storeName} | #users:${toUsers} request took ${(timeTaken / 1000).toFixed(2)} seconds`);--}}
                {{--        $("#simulation_button").prop('disabled', false);--}}
                {{--        $("#is_simulation").hide();--}}
                {{--        return response.json()--}}
                {{--    })--}}
                {{--    .then(data => {--}}
                {{--        if (data.success) {--}}
                {{--            const resultsContainer = document.getElementById('simulation_container');--}}
                {{--            resultsContainer.innerHTML = data.view;--}}
                {{--            var dailyPrizeCounts =  data.data.dailyPrizeCounts;--}}
                {{--            var subcampaignPrizePercentages = data.data.subcampaignPrizePercentages;--}}
                {{--            var subCampaigns = data.data.dailyStats.subcampaigns;--}}
                {{--            init(dailyPrizeCounts, subCampaigns, subcampaignPrizePercentages);--}}
                {{--        } else {--}}
                {{--            alert('Simulation failed.');--}}
                {{--        }--}}
                {{--    })--}}
                {{--    .catch(error => {--}}
                {{--        console.error('Error:', error);--}}
                {{--        alert('An error occurred.');--}}
                {{--    });--}}
            });
        });

    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            {{ ($previous_job_status && ($previous_job_status->status == 'completed' || $previous_job_status->status == 'running')) ? "handlePolling(`Loading Previous Simulation...`, 2000)" : ""}}

        });
    </script>
    <script src="{{ asset('assets/admin/js/simulation.js') }}"></script>
@endsection
