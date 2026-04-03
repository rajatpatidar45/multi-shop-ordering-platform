@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = \App\AdminShopRouteId::encode($currentShop, auth()->user());
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Legal Pages</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($legalPages as $legalPage)
                            <div class="col-sm-12 col-md-6 mb-3 mt-4">
                                <div class="card h-100">
                                    <div class="card-body d-flex flex-column mt-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h5 class="mb-1">{{ $legalPage->title ?: \App\Models\ShopLegalPage::labelForType($legalPage->type) }}</h5>
                                                <div class="text-muted small">{{ \App\Models\ShopLegalPage::labelForType($legalPage->type) }}</div>
                                            </div>
                                            <span class="badge {{ $legalPage->is_active ? 'bg-success' : 'bg-danger' }}">
                                                {{ $legalPage->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>

                                        <p class="text-muted mb-3">
                                            {{ count($legalPage->resolvedSections()) }} section(s)
                                        </p>

                                        <div class="mt-auto mb-2">
                                            <a href="{{ route('admin.shop.legal-page.edit', [$shopRouteValue, $legalPage->type]) }}" class="btn btn-outline-primary">
                                                Manage
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
