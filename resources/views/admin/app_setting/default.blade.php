@extends('admin.layout.app')
@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">App Setting</h3>
                    <div class="card-tools">
                    </div>
                </div>
                <div class="card-body my-3">
                    <form method="post" action="{{ route('app_setting.updateOrCreate') }}" enctype="multipart/form-data">
                        @csrf
                        @php
                            $days = \App\Utils\Constants::DEFAULT_TIME_UNITS['days'];
                            $hours = \App\Utils\Constants::DEFAULT_TIME_UNITS['hours'];
                            $minutes = \App\Utils\Constants::DEFAULT_TIME_UNITS['minutes'];
                        @endphp
                        <div class="row d-flex justify-content-center">
                            <div class="col-lg-6 mb-2" id="image">
                                <div class="card p-4" style="min-height:300px">
                                    <label for="inputNamedImage3" class="form-label"><b>Default
                                            Logo</b>&nbsp;<small>(Accepts
                                            JPG,PNG,JPEG Format. Max file size 20 MB.)</small>
                                    </label>
                                    <div class="img_box">
                                        <img id="imagePreview_thumb3" src="{{ $response['default_logo'] ?? '' }}"
                                            onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';"
                                            alt="" style="height:100px" style="display:block">
                                    </div>
                                    <div class="form-group" id="">
                                        <input type="file" class="file_bor_none  mt-1" id="inputNamedImage3"
                                            name="settings[default_logo]" accept="image/*"
                                            onchange="previewImage('inputNamedImage3','imagePreview_thumb3')">
                                        @error('settings.default_logo')
                                            <span class="error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-2">
                                <div class="card" style="min-height:300px">
                                    <div class="p-4">
                                        <label class="form-label"><b>Default Time Session</b></label>
                                        <div class="ml-4">
                                            <div class="mb-2">
                                                <span class="d-block">
                                                    <label class="me-3 mb-0">
                                                        <input type="radio" name="settings[default_time_unit]"
                                                            value="{{ $days }}" onclick="showInput('days')"
                                                            {{ old('settings.default_time_unit', $response['default_time_unit'] ?? '') === $days ? 'checked' : '' }}>
                                                        Days
                                                    </label>
                                                    <label class="me-3 mb-0">
                                                        <input type="radio" name="settings[default_time_unit]"
                                                            value="{{ $hours }}" onclick="showInput('hours')"
                                                            {{ old('settings.default_time_unit', $response['default_time_unit'] ?? '') === $hours ? 'checked' : '' }}>
                                                        Hours
                                                    </label>
                                                    <label class="me-3 mb-0">
                                                        <input type="radio" name="settings[default_time_unit]"
                                                            value="{{ $minutes }}" onclick="showInput('minutes')"
                                                            {{ old('settings.default_time_unit', $response['default_time_unit'] ?? '') === $minutes ? 'checked' : '' }}>
                                                        Minutes
                                                    </label>
                                                </span>
                                                @error('settings.default_time_unit')
                                                    <span class="error mb-3">{{ $message }}</span>
                                                @enderror
                                            </div>

                                            <div id="daysInput" class="time-input">
                                                <input type="number" name="settings[default_time_value]"
                                                    class="form-control" placeholder="Enter Default Time Value"
                                                    value="{{ old('settings.default_time_value', $response['default_time_value'] ?? '') }}">
                                                @error('settings.default_time_value')
                                                    <span class="error">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="px-4 pb-4 pt-0">
                                        <label class="form-label"><b>Extend Time Session</b></label>
                                        <div class="ml-4">
                                            <div class="mb-2">
                                                <span class="d-block">
                                                    <label class="me-3 mb-0">
                                                        <input type="radio" name="settings[extend_time_unit]"
                                                            value="{{ $days }}" onclick="showInput('days')"
                                                            {{ old('settings.extend_time_unit', $response['extend_time_unit'] ?? '') === $days ? 'checked' : '' }}>
                                                        Days
                                                    </label>
                                                    <label class="me-3 mb-0">
                                                        <input type="radio" name="settings[extend_time_unit]"
                                                            value="{{ $hours }}" onclick="showInput('hours')"
                                                            {{ old('settings.extend_time_unit', $response['extend_time_unit'] ?? '') === $hours ? 'checked' : '' }}>
                                                        Hours
                                                    </label>
                                                    <label class="me-3 mb-0">
                                                        <input type="radio" name="settings[extend_time_unit]"
                                                            value="{{ $minutes }}" onclick="showInput('minutes')"
                                                            {{ old('settings.extend_time_unit', $response['extend_time_unit'] ?? '') === $minutes ? 'checked' : '' }}>
                                                        Minutes
                                                    </label>
                                                </span>
                                                @error('settings.extend_time_unit')
                                                    <span class="error">{{ $message }}</span>
                                                @enderror
                                            </div>
                                            <div id="daysInput" class="time-input">
                                                <input type="number" name="settings[extend_time_value]"
                                                    class="form-control" placeholder="Enter Extend Time Value"
                                                    value="{{ old('settings[extend_time_value]', $response['extend_time_value'] ?? '') }}">
                                                @error('settings.extend_time_value')
                                                    <span class="error">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary theme-color">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('scripts')
    <script>
        function previewImage(inputId, imgId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            if (file) {
                reader.readAsDataURL(file);
            } else {
                preview.src = "";
                preview.style.display = 'none';
            }
        }
    </script>
@endsection
