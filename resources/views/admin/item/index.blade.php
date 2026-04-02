@extends('admin.layout.app')
@section('content')
    @php
        use App\Utils\Constants;
        $campaign = request()->campaign->slug ?? null;
    @endphp
    <div class="row justify-content-around">
        <div class="col-lg-11">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">App Module</h3>
                    <div class="card-tools">
                        <a href="{{route('item.create',['campaign'=>request()->campaign->slug])}}" class="btn btn-primary">
                            Add
                        </a>   
                    </div>
                </div>
                <div class="card-body mt-3 mb-3">
                    <div class="table-responsive">
                    <table id="winnersTable" class="table table-striped table-bordered sortable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Url</th>
                                <th>Image</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $value)
                            <tr id="{{ $value->id }}">
                                <td>{{$loop->iteration}}</td>
                                <td>{{$value->name}}</td>
                                <td>{{$value->type}}</td>
                                <td style="white-space: nowrap; text-overflow:ellipsis; overflow: hidden; max-width:1px;">
                                    {{$value->url}}
                                </td>
                                <td>
                                    <img src="{{ $value->image }}" class="img-fluid item_img"
                                        onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                        alt="media">
                                </td>
                                <td>
                                    <span
                                        class="{{ $value->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                        {{ $value->is_active == 0 ? 'Inactive' : 'Active' }}
                                    </span>
                               </td>
                                <td>
                                    <div class="d-flex">
                                        <a href="{{ route('item.edit',['campaign'=>request()->campaign->slug,'id' => $value->id]) }}" class="btn btn-outline-primary mx-2"><i class="fa fa-pencil"></i></a>
                                        
                                        {{-- @if($value->type != 'default') --}}
                                        <form class="sldier-form" action="{{route('item.delete',['campaign'=>request()->campaign->slug,'id' => $value->id])}}" method="post">
                                            @method('DELETE')
                                            @csrf
                        
                                            <button type="button" class="btn btn-outline-danger delete-item display-inline">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('item.toggleStatus', ['campaign' => request()->campaign->slug, 'id' => $value->id]) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <div class="form-group d-flex align-items-center mb-0 mx-2">
                                                <div class="custom-control custom-switch" style="margin-top:5px;">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input type="checkbox" class="custom-control-input" id="customSwitchCat{{ $value->id }}" name="is_active" value="1" onchange="this.form.submit()" {{ $value->is_active == '1' ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="customSwitchCat{{ $value->id }}"></label>
                                                </div>
                                            </div>
                                        </form>
                                       {{-- @endif --}}
                                        </div>
                                </td>
                            </tr> 
                            @endforeach
                            @if(count($items) <= 0)
                                 <td colspan="6" class="text-center">No Data Found</td>
                            @endif
                        </tbody>
                    </table>
                </div>
                </div>
                <!-- /.card-body -->
            </div>
        </div>
    </div>
     
@endsection
@section('scripts')
<script>
$('body').on('click', '.delete-item', function (e) {
           e.preventDefault();
           var form = $(this).parents('form');

           Swal.fire({
               title: "Are you sure?",
               text: "Do you want to delete this item",
               icon: "warning",
               showCancelButton: true,
               confirmButtonColor: "#198754",
               cancelButtonColor: "#d33",
               confirmButtonText: "Yes, Remove item!"
           }).then((result) => {
            console.log(result);
               if (result.value === true) {
                    form.submit()
                 
               }
           });
    });
    
    $(document).ready(function(){
        
        $(".sortable tbody").sortable({
                update: function(event, ui) {
                    var imageIds = [];
                    $('.sortable tbody tr').each(function() {
                        imageIds.push($(this).attr('id').replace('image_', ''));
                    });

                    // Send AJAX request to update order
                    $.ajax({
                        url: "{{ route('item.reindex', ['campaign' => request()->campaign->slug]) }}",
                        type: "GET",
                        data: {
                            item_ids: imageIds
                        },
                        success: function(response) {
                            if(response.message != ""){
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
