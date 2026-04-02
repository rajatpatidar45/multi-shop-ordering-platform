@extends('admin.layout.app')
@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">End Event Content</h3>
                    <div class="card-tools">
                    </div>
                </div>
                <div class="card-body my-3">
                    <form method="post"
                        action="{{ route('event-content.updateOrCreate', ['campaign' => $campaign ?? null]) }}"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label for="title">Title</label>
                                <div class="d-flex align-items-center">
                                    <input type="text" class="form-control" id="title" name="title"
                                        value="{{ $response->title ?? '' }}" placeholder="Enter title">
                                </div>

                                @error('title')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group col-md-12">
                                <label for="description">Description</label>
                                <div class="d-flex align-items-center">
                                    <textarea class="form-control" id="description" name="description" placeholder="Enter description">{{ $response->description ?? '' }}</textarea>
                                </div>

                                @error('description')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="instagram_url" class="form-label">Instagram url</label>
                                <div class="d-flex align-items-center">
                                    <input type="text" class="form-control" id="instagram_url" name="instagram_url"
                                        value="{{ $response->instagram_url ?? '' }}" placeholder="Enter URL"
                                        oninput="previewInstagramIcon(this.value)">
                                </div>

                                @error('instagram_url')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="facebook_url" class="form-label">Facebook url</label>
                                <div class="d-flex align-items-center">
                                    <input type="text" class="form-control" id="facebook_url" name="facebook_url"
                                        value="{{ $response->facebook_url ?? '' }}" placeholder="Enter URL"
                                        oninput="previewFacebookIcon(this.value)">
                                </div>

                                @error('facebook_url')
                                    <span class="error">{{ $message }}</span>
                                @enderror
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
@endsection
