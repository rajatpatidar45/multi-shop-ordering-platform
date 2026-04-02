@extends('admin.layout.app')
@section('content')
@php 
use App\Utils\Constants;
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
                        Once these are unlinked, you’ll be able to inactivate the category.
                    </p>
                @endif
                @if(session('type') == 'delete')
                    <p class="mb-0" style="color: #856404;">
                        Once these are unlinked, you’ll be able to delete the category.
                    </p>
                @endif
            </div>
        </div>
    @endif
    @php
        $campaign = request()->campaign->slug ?? null;
    @endphp
    @if ($campaign)
        <div class="content-header" style="margin-top:-20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Category</a></li>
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
                    <h3 class="card-title">Category</h3>
                    <div class="card-tools">
                        <div class="btn-wrapper">
                            <a href="{{ route('category.create', ['campaign' => request()->campaign->slug]) }}"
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
                                                    <th>Index</th>
                                                    <th>Bottom Title</th>
                                                    <th>Content Type</th>
                                                    <th>Image/Video/Description</th>
                                                    <th>Category Video</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($categories as $value)
                                                    <tr id="{{ $value->id }}" campaign_id={{ $value->campaign_id }}>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>{{ $value->name }}</td>
                                                         <td>{{ $value->category_index }}</td>
                                                        <td
                                                            style="white-space: nowrap; text-overflow:ellipsis; overflow: hidden; max-width:1px;">
                                                            {{ $value->text }}</td>
                                                        <td>{{ $value->content_type }}</td>

                                                        @if($value->content_type == 'image')
                                                        <td>
                                                            <div style="display: flex; justify-content: center; align-items: center; height: 100%; text-align: center;">
                                                                <img src="{{ $value->image }}" 
                                                                    class="img-fluid edit-qr-image" 
                                                                    onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';" 
                                                                    alt="media" 
                                                                    style="max-width: 100%; height: auto; display: block;">
                                                            </div>
                                                        </td>
                                                        @elseif($value->content_type == 'video')
                                                        <td>
                                                            @if (Str::endsWith($value->video, ['.mp4', '.webm', '.ogg','.mov']))
                                                        <div style="display: flex; justify-content: center; align-items: center; height: 100%; text-align: center;">
                                                                <video controls width="200px" height="100px">
                                                                    <source src="{{ $value->video }}"
                                                                      type="video/mp4">
                                                                    Your browser does not support the video tag.
                                                                </video>
                                                            </div>
                                                            @else
                                                                {{-- <img src="{{ $value->video }}" class="img-fluid edit-qr-image"
                                                                    onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                    alt="media"> --}}
                                                                    <div style="display: flex; justify-content: center; align-items: center; height: 100%; text-align: center;">
                                                                        <img src="{{  $value->video  }}" 
                                                                            class="img-fluid edit-qr-image" 
                                                                            onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';" 
                                                                            alt="media">
                                                                    </div>

                                                            @endif
                                                        </td>
                                                        @else
                                                        <td
                                                        style="white-space: nowrap; text-overflow:ellipsis; overflow: hidden; max-width:1px;">
                                                        {{ $value->description }}</td>
                                                        @endif

                                                        <td>
                                                            @if (Str::endsWith($value->category_video, ['.mp4', '.webm', '.ogg','.mov']))
                                                        <div style="display: flex; justify-content: center; align-items: center; height: 100%; text-align: center;">
                                                                <video controls width="200px" height="100px">
                                                                    <source src="{{ $value->category_video }}"
                                                                        type="video/mp4">
                                                                    Your browser does not support the video tag.
                                                                </video>
                                                            </div>
                                                            @else
                                                                {{-- <img src="{{ $value->category_video_url }}" class="img-fluid edit-qr-image"
                                                                    onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                    alt="media"> --}}
                                                                    <div style="display: flex; justify-content: center; align-items: center; height: 100%; text-align: center;">
                                                                        <img src="{{ $value->category_video }}" 
                                                                            class="img-fluid edit-qr-image" 
                                                                            onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';" 
                                                                            alt="media" 
                                                                            style="max-width: 100%; height: auto; display: block;">
                                                                    </div>
                                                            @endif
                                                        </td>
                                                    
                                                        <td class="text-center">
                                                                <span
                                                                    class="{{ $value->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                                                    {{ $value->is_active == 0 ? 'Inactive' : 'Active' }}
                                                                </span>
                                                        </td>

                                                        <td>
                                                            <div class="d-flex">
                                                                <form
                                                                    action="{{ route('category.edit', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}">
                                                                    <button type="submit"
                                                                        class="btn btn-primary  mx-2 update_media_form prize-btn-height">
                                                                        <i class="fa fa-pencil"></i>
                                                                    </button>
                                                                </form>

                                                                <form
                                                                    action="{{ route('category.destroy', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}"
                                                                    method="post">
                                                                    @method('DELETE')
                                                                    @csrf
                                                                    <button type="button" class="btn btn-danger delete-category ml-2"><i
                                                                            class="fa fa-trash"></i></button>
                                                                </form>
                                                                <form action="{{ route('event.category.toggleStatus', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}" method="POST" style="display:inline;">
                                                                    @csrf
                                                                    <div class="form-group d-flex align-items-center mb-0 mx-2">
                                                                        <div class="custom-control custom-switch" style="margin-top:5px;">
                                                                            <input type="hidden" name="is_active" value="0">
                                                                            <input type="checkbox" class="custom-control-input inactive-category" id="customSwitchCat{{ $value->id }}" name="is_active" value="1" onchange="this.form.submit()" {{ $value->is_active == '1' ? 'checked' : '' }}>
                                                                            <label class="custom-control-label" for="customSwitchCat{{ $value->id }}"></label>
                                                                        </div>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                @if (count($categories) <= 0)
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
        $(document).ready(function() {
        inactiveCheckboxHandler('.inactive-category', {
            warningTitle: 'Inactivate Category',
            warningText: 'Are you sure you want to inactive this category?',
            adminErrorTitle: 'Permission Denied',
            adminErrorText: 'Only Super Admin can inactivate this category.',
            confirmButtonText: 'Yes, inactivate category!'
        });

        deleteActionHandler('.delete-category', {
            confirmTitle: 'Delete Category',
            confirmText: 'Are you sure you want to delete this category?',
            adminuserText: 'Only Super Admin can delete this category.',
            confirmButtonText: 'Yes, delete category!'
        });

            $(".sortable tbody").sortable({

                update: function(event, ui) {

                    var categoryIds = [];
                    var campaignId = ui.item.attr('campaign_id');
                    $('.sortable tbody tr').each(function() {
                        categoryIds.push($(this).attr('id').replace('category_', ''));
                    });

                    // Send AJAX request to update order
                    $.ajax({
                        url: "{{ route('category.reorder', ['campaign' => request()->campaign->slug]) }}",
                        type: "GET",
                        data: {
                            category_ids: categoryIds,
                            campaign_id: campaignId
                        },
                        success: function(response) {
                            if (response.message != "") {
                                location.reload();
                            }
                            console.log(response);
                        },
                        error: function(xhr) {
                            console.log(xhr.responseText);
                        }
                    });
                }
            });

            $(".sortable tbody").disableSelection();
        });

    </script>
@endsection
