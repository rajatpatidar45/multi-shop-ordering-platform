@extends('admin.layout.app')
@section('content')
    @php
    use  App\Models\Prize;
    $campaign = request()->campaign->slug ?? null;
    @endphp
    @if(session('error') && session('prize_names'))
        <div class="container-fluid">
            <div class="alert alert-danger" style="border-radius: 6px; padding: 18px 14px;">
                <p class="mb-2" style="font-weight: 600;">
                    It’s currently linked to the following prizes, so you’ll need to remove those connections first:
                </p>
                <div class="mb-2 text-center" style="max-height: 120px; overflow-y: auto; border: 1px solid #ffe69c; border-radius: 4px; background: #fffbe6; padding: 8px;">
                    <ul class="list-unstyled mb-0" style="display: flex; flex-wrap: wrap; gap: 6px;">
                        @foreach(session('prize_names') as $prize)
                            <li>
                                <span class="badge badge-warning" style="background: #ffe69c; color: #856404; font-size: 1rem;">
                                    {{ $prize }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                @if(session('type') == 'edit')
                    <p class="mb-0" style="color: #856404;">
                        Once these are unlinked, you’ll be able to inactivate the campaign.
                    </p>
                @endif
                @if(session('type') == 'delete')
                    <p class="mb-0" style="color: #856404;">
                        Once these are unlinked, you’ll be able to delete the campaign.
                    </p>
                @endif
            </div>
        </div>
    @endif
    @if ($campaign)
        <div class="content-header" style="margin-top:-20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a
                                    href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Campaign</a></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div class="container-fluid">
        <div class="row justify-content-around">
            <div class="col-sm-11 col-md-11 col-lg-11 px-0">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Campaign</h3>
                        <div class="card-tools">
                            <div class="btn-wrapper">
                                <a href="{{ route('campaign.create', ['campaign' => request()->campaign->slug]) }}"
                                    class="btn btn-primary create-prize-btn">Add</a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="col-lg-12 col-md-12">
                            <div class=" box-bg">
                                <div class=" row">
                                    <div class="col-lg-12 p-0">
                                        <div class="table-responsive">
                                            <table id="winnersTable" class="table table-striped table-bordered sortable">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Title</th>
                                                        <th>Start Date</th>
                                                        <th>End Date</th>
                                                        <th>Priority 1</th>
                                                        <th>Priority 2</th>
                                                        <th>Priority 3</th>
                                                        <th>Standard Distribution Ratio</th>
                                                        <th>Premium Distribution Ratio</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($sub_campaigns as $value)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>{{ $value->title }}</td>
                                                            <td>{{ date('d-m-Y H:i:s', strtotime($value->start_date)) }}</td>
                                                            <td>{{ date('d-m-Y H:i:s', strtotime($value->end_date))  }}</td>
                                                            <td>{{ optional($value->priorityWeights->where('priority',Prize::PRIORITY_1)->first())->weight ?? '-' }}</td>
                                                            <td>{{ optional($value->priorityWeights->where('priority',Prize::PRIORITY_2)->first())->weight ?? '-' }}</td>
                                                            <td>{{ optional($value->priorityWeights->where('priority',Prize::PRIORITY_3)->first())->weight ?? '-' }}</td>
                                                            <td>{{  $value->standard_prize_ratio }}</td>
                                                            <td>{{  $value->premium_prize_ratio }}</td>
                                                            <td>
                                                                <span
                                                                    class="{{ $value->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                                                    {{ $value->is_active == 0 ? 'Inactive' : 'Active' }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <div class="d-flex">
                                                                    <form
                                                                        action="{{ route('campaign.edit', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}">
                                                                        <button type="submit"
                                                                            class="btn btn-primary  mx-2 update_media_form prize-btn-height">
                                                                            <i class="fa fa-pencil"></i>
                                                                        </button>
                                                                    </form>

                                                                    {{-- <form
                                                                        action="{{ route('campaign.destroy', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}"
                                                                        method="post">
                                                                        @method('DELETE')
                                                                        @csrf
                                                                        <button type="button"
                                                                            class="btn btn-danger delete-prize ml-2"><i
                                                                                class="fa fa-trash"></i></button>
                                                                    </form> --}}
                                                                    <form action="{{ route('campaign.toggleStatus', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}" method="POST" style="display:inline;">
                                                                        @csrf
                                                                        <div class="form-group d-flex align-items-center mb-0 mx-2">
                                                                            <div class="custom-control custom-switch" style="margin-top:5px;">
                                                                                <input type="hidden" name="is_active" value="0">
                                                                                <input type="checkbox" class="custom-control-input {{ $value->is_past_or_current_subcampaign == 1 ? '' : 'inactive-subcampaign' }}" id="customSwitchCat{{ $value->id }}" name="is_active" value="1" onchange="this.form.submit()" {{ $value->is_active == '1' ? 'checked' : '' }} {{ $value->is_past_or_current_subcampaign == 1 ? 'disabled' : '' }}>
                                                                                <label class="custom-control-label" for="customSwitchCat{{ $value->id }}"></label>
                                                                            </div>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @if (count($sub_campaigns) <= 0)
                                                        <td colspan="7" class="text-center">No Data Found</td>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
<script src="{{ asset('assets/admin/js/action.js') }}"></script>
    <script>
    inactiveCheckboxHandler('.inactive-subcampaign', {
        warningTitle: 'Inactivate Campaign',
        warningText: 'Are you sure you want to inactive this campaign?',
        adminErrorTitle: 'Permission Denied',
        adminErrorText: 'Only Super Admin can inactivate this campaign.',
        confirmButtonText: 'Yes, inactivate campaign!'
    });
    </script>
@endsection
