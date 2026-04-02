@extends('admin.layout.app')
@section('body')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">App Settings</h3>
                    <div class="card-tools">
                       
                    </div>
                </div>
                <div class="card-body">
                    <form method="post" action="{{ route('app_setting.update') }}">
                    @csrf
                    <div class="row">
                    <div class="col-lg-6 mt-2 mb-2">
                        <label>Select Time Zone</label>
                        <select id="timezone" name="timezone" class="custom-select">
                            @php  $tzlist = DateTimeZone::listIdentifiers(DateTimeZone::ALL); @endphp   
                                
                            @foreach ( array_reverse($tzlist) as $value )
                                @if(isset($settings['timezone']) && $value == $settings['timezone'] )
                                    <option value="{{$value}}" selected>{{$value}}</option>
                                @else
                                    <option value="{{$value}}" @if($value == "UTC" ? 'Selected':'')@endif>{{$value}}</option>
                                @endif  
                            @endforeach
                        </select>
                    </div>

                     <div class="col-lg-2 intro-page">
                        <div class="form-check form-switch">
                            <label class="checkbox-label" for="flexSwitchCheckDefault"><b>Show Intro Page</b></label>
                            <input class="checkbox-input ml-2" type="checkbox" id="flexSwitchCheckDefault" name="show_intro_page" {{ isset($settings['show_intro_page']) && $settings['show_intro_page']  == 1 ? 'checked' : '' }}>
                        </div>
                    </div>

                   
                </div>
                <div class="text-center mt-5">
                    <button type="submit" class="btn btn-primary theme-color">Submit</button>
                    <a href="{{route('app_setting.index')}}" class="btn btn-secondary">Go Back</a>
                </div>
                    </form>
                  </div>

            </div>
        </div>
        
    </div>
</div>  

 @endsection  
     
 
 {{-- @section('scripts')
<script>
  $(document).ready(function() {
      // Handle checkbox click event
      $('#flexSwitchCheckDefault').on('click', function() {
          // Get the checkbox state
          var isChecked = $(this).is(':checked');
  
          // AJAX request to update the checkbox state
          $.ajax({
              url: '{{ route("dashboard.intro_page") }}', // Your route to handle the update
              method: 'POST',
              data: {
                  _token: '{{ csrf_token() }}', // CSRF token for Laravel
                  status: isChecked
              },
              success: function(response) {
                  Swal.fire({
                        icon: 'success',
                        title: response.message,
                        timer: 2000,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timerProgressBar: true,
                        background: '#6C757D', // Green background for success
                        color: '#fff', // White text color
                      }).then(() => {
                    location.reload();
                });
              },
              error: function(xhr) {
                  // Handle any errors
                  console.log('An error occurred while updating the Intro Page status.');
              }
          });
      });

      $('.filter-data').on('click', function() {
        var parameter = $(this).data('parameter');
         window.location.href = "{{route('dashboard.index')}}" + "/" + parameter;
    });
  });
  </script>

@endsection --}}

     