<div class="d-flex align-items-center justify-content-center my-2" style="gap:10px;">
    @if($job_status)
    <div class="selectshopdropdown">
        <div class="selectshopdropdown-filter">
            <select id="selectshopdropdown-filter">
                <option value="">Select Shop</option>
                @foreach($job_status->shops as $shop)
                    <option {{
  isset($filter['shop_id']) && $filter['shop_id'] == $shop->id ? 'selected' : ''
}} value="{{$shop->id}}">{{$shop->name}}</option>
                @endforeach
            </select>
        </div>
    </div>
    @endif
    <div>
        <label>
            <input type="checkbox" id="togglePercentage">
            %
        </label>
    </div>
    <div>
        <label>
            <input type="checkbox" id="toggleCost">
            €
        </label>
    </div>
    <div>
        <label>
            <input type="checkbox" id="toogleChart">
            Show Chart
        </label>
    </div>
    <div>
        <label>
            @if($job_status)
                <a href="{{ route('simulation.download', [
        'campaign' => request()->campaign->slug,
        'sub_campaign_ids' => $job_status->sub_campaigns->map(fn($sub) => $sub->id)->toArray(),
        'shop_ids' => $job_status->shops->map(fn($shop) => $shop->id)->toArray()
    ]) }}" class="btn btn-primary">
                    Download Simulation Excel
                </a>
            @else
                <a href="{{ route('event.dashboard.reports.download', [
                        'campaign' => request()->campaign->slug,
                        'campaign_id' =>request()->campaign->id,
                        'shop_id' =>request()->shop_id,
                    ]) }}" class="btn btn-primary">
                    Download Excel
                </a>
            @endif
        </label>
    </div>
</div>
@if($job_status && $job_status->shops)
    @php
        $shopNames = $job_status->shops
            ->map(fn($shop) => $shop->name)
            ->implode(' & ');

            $table_title = "Simulation for $shopNames | $job_status->no_of_days Days | $job_status->no_of_users Users/Day | $job_status->approximate_winners_users Approximate"
    @endphp
    <h5 class="text-center mb-4">{{$table_title}} </h5>
@endif
<div class="chart-container" id="chartContainer" style="display: none;">
    <canvas id="filledLineChart"></canvas>
    <div class="pie-chart-flex">
        @foreach ($subcampaignPrizePercentages as $subCampaignID => $prizePercentages)
            <div class="pie-chart">
                <h4>{{ $dailyStats['subcampaigns'][$subCampaignID]['title'] }}</h4>
                <canvas id="pieChart_{{ $subCampaignID }}"></canvas>
            </div>
        @endforeach
    </div>

    <div class="scatterChart">
        <div class="scatter-chart-filter">
            <label for="typeFilter">Filter by Type:</label>
            <select id="typeFilter">
                <option value="all">All</option>
                <option value="standard">Standard</option>
                <option value="premium">Premium</option>
                <option value="special">Special</option>
            </select>
        </div>
        <canvas id="scatterChart" style="margin: auto;"></canvas>
    </div>
</div>



<div class="table-responsive-div" id="table-responsive-div">

    <table class="table table-bordered rounded ">
        <thead>
        <tr>
            <th colspan="3" class="bold-grey "></th> <!-- Empty cells for Prize Type and Prize ID -->
            @foreach ($dailyStats['subcampaign'] as $subCampaignID => $subCampaignStats)
                <th colspan="{{ $dailyStats['subcampaigns'][$subCampaignID]['number_of_days'] + 2 }}"
                    class="week-th subcampaign-header"
                    data-base-colspan="{{ $dailyStats['subcampaigns'][$subCampaignID]['number_of_days'] + 2 }}">
                    {{ $dailyStats['subcampaigns'][$subCampaignID]['title'] }}
                </th>
            @endforeach
        </tr>
        <tr>
            <th class="bold-grey">Type</th>
            <th class="bold-grey sticky-column">Title</th>
            <th class="bold-grey level-2">Priority</th>
            @foreach ($dailyStats['subcampaign'] as $subCampaignID => $subCampaignStats)
                @foreach ($dailyStats['day'] as $date => $dayStats)
                    @if (Carbon\Carbon::parse($date)->between(Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['start_date']), Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['end_date'])))
                        <th class="week-day-th">{{ (new DateTime($date))->format('d/m') }}</th>
                        <th class="week-day-th cost-column">€</th>
                        <th class="week-day-th percentage-column">%</th>
                    @endif
                @endforeach
                <th class="week-day-th type-percent prize-type-percentage percentage-column" rowspan="2">Type%</th>
                <th class="week-day-th type-percent prize-type-percentage percentage-column" rowspan="2">Wx | Priority%</th>
                    <th class="week-day-th">Total</th>
                <th class="week-day-th">MAX</th>
                <th class="week-day-th percentage-column" >DIS%</th>
                <th class="week-day-th cost-column">Total €</th>
                <th class="week-day-th percentage-column">Total %</th>
            @endforeach
        </tr>
        </thead>
        <tbody>


        @foreach (collect($dailyStats['prizes'])->groupBy('type') as $prizeType => $prizes)
            @php $rowCount = count($prizes); @endphp
            @php
                // Group prizes by priority
                $priorityMap = $prizes->groupBy('priority')->mapWithKeys(function ($items, $priority) {
                    return [$priority => $items->count()];
                })->toArray();
                // Format as [index: [priority: #items]]
                $priorities = array_keys($priorityMap);
                // Get the first priority or set to 'N/A' if not available
                    $priority = null;
                    $priority_campaign = null;
                    $priority_tracker = [];
            @endphp
            {{--            TOTAL ROW--}}
            <tr class="{{ucfirst($prizeType)}} total-row">
                <td class="prize-tag {{ ucfirst($prizeType) }} sticky-column">
                    {{--                    <p>{{ ucfirst($prizeType) }}</p>--}}
                </td>
                <td class="title-td {{ ucfirst($prizeType) }} sticky-column">TOTAL {{ ucfirst($prizeType) }}</td>
                <td class="title-td priorty-column level-2 {{ ucfirst($prizeType) }}">
                    --
                </td>
                @foreach ($dailyStats['subcampaign'] as $subCampaignID => $subCampaignStats)
                    @foreach ($dailyStats['day'] as $date => $dayStats)
                        @if (Carbon\Carbon::parse($date)->between(Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['start_date']), Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['end_date'])))
                            @php
                                if (isset($dailyStats['day'][$date][$prizeType]) && count($dailyStats['day'][$date][$prizeType]) > 0){
                                     $prize_type_total = $dailyStats['day'][$date][$prizeType]['total'] ?? 0;
                                    $overallTotal = $dailyStats['day'][$date]['total'] ?? 0;
                                    $total_cost = $dailyStats['day'][$date][$prizeType]['total_cost'] ?? 0;
                                    $percentage = $overallTotal > 0 ? ($prize_type_total / $overallTotal) * 100 : 0;
                                }else {
                                      $prize_type_total = 0;
                                      $overallTotal = 0;
                                      $total_cost = 0;
                                      $percentage = 0;
                                }
                            @endphp
                            <td class="{{ ucfirst($prizeType) }} day-th">{{$prize_type_total}}</td>
                            <td class="cost-column {{ ucfirst($prizeType) }} day-th">
                                {{$total_cost }}
                            </td>
                            <td class="percentage-column {{ ucfirst($prizeType) }} day-th">
                                {{ number_format($percentage, 1) }}%
                            </td>
                        @endif
                    @endforeach
                    <td class="prize-type-percentage percentage-column {{ ucfirst($prizeType) }}">
                        --
                    </td>
                    <td class="prize-priority-percentage prize-type-percentage percentage-column {{ ucfirst($prizeType) }}">
                        --
                    </td>

                    @php
                        $prize_type_total = isset($dailyStats['subcampaign'][$subCampaignID][$prizeType]['total']) ? $dailyStats['subcampaign'][$subCampaignID][$prizeType]['total'] : 0;
                           $overallTotal =  isset($dailyStats['subcampaign'][$subCampaignID]['total'] ) ? $dailyStats['subcampaign'][$subCampaignID]['total'] : 0;
                           $total_cost = isset($dailyStats['subcampaign'][$subCampaignID][$prizeType]['total_cost']) ? $dailyStats['subcampaign'][$subCampaignID][$prizeType]['total_cost'] : 0;
                           $percentage = $overallTotal > 0 && $prize_type_total > 0 ? ($prize_type_total / $overallTotal) * 100 : 0;
                           $max = isset($dailyStats['quantity_map'][$prizeType][$subCampaignID]['total']) ? $dailyStats['quantity_map'][$prizeType][$subCampaignID]['total'] : 0;
                           $dis = $max > 0 && $prize_type_total ? ($prize_type_total / $max) * 100 : 0;
                    @endphp
                        <td class="total-td">
                            {{ $prize_type_total }}
                        </td>
                        <td class="total-td">
                        {{ $max }}
                        </td>
                    <td class="percentage-column total-td">
                        {{ number_format($dis, 1) }}%
                    </td>
                    <td class="cost-column total-td">
                        {{$total_cost}}
                    </td>
                    <td class="percentage-column total-td">
                        {{ number_format($percentage, 1) }}%
                    </td>
                @endforeach
            </tr>
            @foreach ($prizes as $index => $prize)

                <tr class="{{ucfirst($prizeType)}} total-prize-row">
                    @if ($index === 0)
                        <td rowspan="{{ $rowCount }}" class="prize-tag {{ ucfirst($prizeType) }} sticky-column">
                            <p>{{ ucfirst($prizeType) }}</p>
                        </td>
                    @endif
                    <td class="title-td {{ ucfirst($prizeType) }} sticky-column">{{ $dailyStats['prizes'][$prize['id']]['title'] }} <i class="fa-solid fa-circle-info prize-title-tooltip" data-prize-type="{{ucfirst($prizeType)}}" data-prize-weeks="{{json_encode(array_values($dailyStats['prizes'][$prize['id']]['subcampaign_ids']))}}"></i></td>
                    @if ($prizeType === 'standard' && $priority !== $prize['priority'])
                        @php
                            $priority = $prize['priority'];
                        @endphp
                        <td class="title-td priorty-column level-2 {{ ucfirst($prizeType) }}"
                            rowspan="{{ $priorityMap[$priority] }} ">
                            {{ $dailyStats['prizes'][$prize['id']]['priority'] ?? 'N/A' }}
                        </td>
                    @elseif ($priority === $prize['priority'])
                        {{-- Skip rendering the <td> for subsequent rows in the same priority group --}}
                    @else
                        <td class="title-td priorty-column level-2 {{ ucfirst($prizeType) }}">
                            {{ '-' }}
                        </td>
                    @endif
                    @foreach ($dailyStats['subcampaign'] as $subCampaignID => $subCampaignStats)
                            @php
                                $placeholder = '';
                                $precent_measure = '';
                                $currecy_measure = '';
                                $is_prize_availaible_in_subcampaigns = false;
                                if (isset($dailyStats['prizes'][$prize['id']]['subcampaign_ids']) && in_array($subCampaignID, $dailyStats['prizes'][$prize['id']]['subcampaign_ids'])) {
                                    $placeholder = 0;
                                    $precent_measure = '%';
                                    $currecy_measure = '€';
                                    $is_prize_availaible_in_subcampaigns = true;
                                }
                            @endphp
                        @foreach ($dailyStats['day'] as $date => $dayStats)
                            @if (Carbon\Carbon::parse($date)->between(Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['start_date']), Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['end_date'])))
                                <td class="{{ ucfirst($prizeType) }} day-th">
                                    {{ $dailyStats['day'][$date][$prize['type']][$prize['id']]['count'] ?? $placeholder }}
                                </td>
                                <td class="cost-column {{ ucfirst($prizeType) }} day-th">
                                    {{ $is_prize_availaible_in_subcampaigns ? number_format($dailyStats['day'][$date][$prize['type']][$prize['id']]['cost'] ?? 0, 2) : '' }}
                                </td>
                                <td class="percentage-column {{ ucfirst($prizeType) }} day-th">
                                    @php
                                        $total = $dayStats['total'] ?? 1;
                                        $count = $dailyStats['day'][$date][$prize['type']][$prize['id']]['count'] ?? 0;
                                        $percentage = $total > 0 ? ($count / $total) * 100 : 0;
                                    @endphp
                                    {{ $is_prize_availaible_in_subcampaigns ? number_format($percentage, 1) : '' }}{{ $precent_measure }}
                                </td>
                            @endif
                        @endforeach
                        @if ($index === 0)
                            <td rowspan="{{ $rowCount }}" class="prize-type-percentage percentage-column {{ ucfirst($prizeType) }}">
                                @php
                                    $prizeTypeTotal = $dailyStats['subcampaign'][$subCampaignID][$prizeType]['total'] ?? 0;
                                    $overallTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                                    $percentageOfTotal = $overallTotal > 0 ? ($prizeTypeTotal / $overallTotal) * 100 : 0;
                                @endphp
                                {{ number_format($percentageOfTotal, 1)  }}%
                            </td>
                        @endif
                        @if ($index === 0 && $prizeType !== 'standard')
                            <td rowspan="{{ $rowCount }}" class="prize-type-percentage percentage-column {{ ucfirst($prizeType) }}">
                                --
                            </td>
                        @elseif($prizeType === 'standard')
                            @if (!isset($priority_tracker[$prize['priority'] . '_' . $subCampaignID]))
                                {{-- Render the priority cell only for the first occurrence of each priority --}}
                                @php
                                    $priority_tracker[$prize['priority'] . '_' . $subCampaignID] = true;
                                    $priority_campaign = $prize['priority'];
                                    $priority_total = $dailyStats['subcampaign_standard_priority'][$subCampaignID][$priority_campaign] ?? 0;
                                    $priority_over_all_total = $dailyStats['subcampaign_standard_priority'][$subCampaignID]['total'] ?? 0;
                                    $priority_percentage_total = $priority_over_all_total > 0 ? ($priority_total / $priority_over_all_total) * 100 : 0;
                                    $weight = $priority_weights[$subCampaignID][$prize['priority']];
                                    $weights_total = $priority_weights[$subCampaignID]['total'] ?? 0;
                                    $weight_percentage_total = $weight > 0 ? ($weight / $weights_total) * 100 : 0;
                                @endphp
                                <td class="prize-priority-percentage percentage-column  {{ ucfirst($prizeType) }}"
                                    rowspan="{{ $priorityMap[$prize['priority']] }}">
                                    {{$priority_weights[$subCampaignID][$prize['priority']] . '@'.number_format($weight_percentage_total, 1)}}%<span class="pipe">|</span>{{ number_format($priority_percentage_total, 1) }}%
                                </td>
                            @endif
                        @endif
                            <td class="total-td">
                                @php
                                    $subcampaignPrizeTotal = $dailyStats['subcampaign'][$subCampaignID][$prize['type']][$prize['id']]['count'] ?? 0;
                                @endphp
                                {{ $subcampaignPrizeTotal > 0 ? $subcampaignPrizeTotal : $placeholder }}
                            </td>
                        <td class="total-td">
                            {{ $dailyStats['quantity_map'][$prizeType][$subCampaignID][$prize['id']] ?? $placeholder }}
                        </td>
                        <td class="percentage-column total-td">
                            @php
                                $distributed = $dailyStats['subcampaign'][$subCampaignID][$prize['type']][$prize['id']]['count'] ?? 0;
                             $total =  $dailyStats['quantity_map'][$prizeType][$subCampaignID][$prize['id']] ?? 0;
                                $distributedPercentage = $total > 0 ? ($distributed / $total) * 100 : 0;
                            @endphp
                            {{ $distributedPercentage > 0 ? number_format($distributedPercentage, 1) : $placeholder }}{{ $precent_measure }}
                        </td>
                        <td class="cost-column total-td">
                            @php
                                $totalcost = number_format($dailyStats['subcampaign'][$subCampaignID][$prize['type']][$prize['id']]['cost'] ?? 0, 2);

                            @endphp
                            {{ $totalcost > 0 ? $totalcost : $placeholder }}
                        </td>
                        <td class="percentage-column total-td">
                            @php
                                $overallTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                                $percentageOfTotal = $overallTotal > 0 ? ($subcampaignPrizeTotal / $overallTotal) * 100 : 0;
                            @endphp
                            {{ $percentageOfTotal > 0 ? number_format($percentageOfTotal, 1) : $placeholder}}{{ $precent_measure }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="2" class="text-center bold-text "><strong>Total</strong></td>
            <td colspan="1" class="text-center bold-text"><strong>Weight(X)</strong></td>
            @foreach ($dailyStats['subcampaign'] as $subCampaignID => $subCampaignStats)
                @foreach ($dailyStats['day'] as $date => $dayStats)
                    @if (Carbon\Carbon::parse($date)->between(Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['start_date']), Carbon\Carbon::parse($dailyStats['subcampaigns'][$subCampaignID]['end_date'])))
                        <td class="bold-text">{{ array_sum(array_column($dayStats, 'total')) }}</td>
                        <td class="cost-column bold-text">
                            {{ number_format($dayStats["total_cost"], 2) }}
                        </td>
                        <td class="percentage-column bold-text">--</td>
                    @endif
                @endforeach
                <td class="percentage-column bold-text">
                    @php
                        $subcampaignPrizeTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                           $overallTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                           $percentageOfTotal = $overallTotal > 0 ? ($subcampaignPrizeTotal / $overallTotal) * 100 : 0;
                    @endphp
                    {{ number_format($percentageOfTotal, 1) }}%
                </td>
                <td class="percentage-column bold-text priority">
                    {{ 100 }}%
                </td>
                    <td class="bold-text">
                        @php
                            $subcampaignPrizeTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                        @endphp
                        {{ $subcampaignPrizeTotal }}
                    </td>
                <td class="bold-text">
                    @php
                        $subcampaign_premium_total = $dailyStats['quantity_map'][\App\Models\Prize::PREMIUM_PRIZE][$subCampaignID]['total'] ?? 0;
                        $subcampaign_special_total = $dailyStats['quantity_map'][\App\Models\Prize::SPECIAL_PRIZE][$subCampaignID]['total'] ?? 0;
                    $max = $subcampaign_premium_total + $subcampaign_special_total;
                    @endphp
                    {{ $max }}
                </td>
                <td class="percentage-column bold-text">
                    --
                </td>
                <td class="cost-column bold-text">
                    {{ number_format($dailyStats['subcampaign'][$subCampaignID]['total_cost'] ?? 0, 2) }}
                </td>
                <td class="percentage-column bold-text">
                    @php
                        $subcampaignPrizeTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                           $overallTotal = $dailyStats['subcampaign'][$subCampaignID]['total'] ?? 0;
                           $percentageOfTotal = $overallTotal > 0 ? ($subcampaignPrizeTotal / $overallTotal) * 100 : 0;
                    @endphp
                    {{ number_format($percentageOfTotal, 1) }}%
                </td>


            @endforeach
        </tr>
        </tfoot>
    </table>

</div>
<div id="tooltiptext">
    Tooltip content
</div>

