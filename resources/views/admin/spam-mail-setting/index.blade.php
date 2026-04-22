@extends('admin.layout.app')

@section('content')
    @php
        $allowedTabs = ['whitelist', 'blocked-domains', 'blocked-mails'];
        $activeTab = in_array($activeTab ?? 'whitelist', $allowedTabs, true) ? $activeTab : 'whitelist';
    @endphp

    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="mail-settings-tabs mb-3">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'whitelist' ? 'active' : '' }}"
                               href="#spam-whitelist"
                               data-toggle="tab"
                               data-tab-key="whitelist"
                               role="tab">
                                Whitelist
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'blocked-domains' ? 'active' : '' }}"
                               href="#spam-blocked-domains"
                               data-toggle="tab"
                               data-tab-key="blocked-domains"
                               role="tab">
                                Blocked Domains
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'blocked-mails' ? 'active' : '' }}"
                               href="#spam-blocked-mails"
                               data-toggle="tab"
                               data-tab-key="blocked-mails"
                               role="tab">
                                Blocked Mails
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="tab-content">
                    <div class="tab-pane fade {{ $activeTab === 'whitelist' ? 'show active' : '' }}" id="spam-whitelist" role="tabpanel">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Whitelist Emails</h5>
                                <form method="POST" action="{{ route('admin.shop.spam-mail-setting.whitelist.store', [$shopRouteValue, 'tab' => 'whitelist']) }}" class="mail-settings-inline-form">
                                    @csrf
                                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                                    <button type="submit" class="btn btn-primary btn-sm">Add</button>
                                </form>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered mb-0">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Email</th>
                                                <th>Created At </th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($whitelistMails as $mail)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $mail->email }}</td>
                                                    <td>{{ $mail->created_at?->format('d M Y h:i A') ?? '-' }}</td>
                                                    <td>
                                                        <form method="POST" action="{{ route('admin.shop.spam-mail-setting.whitelist.delete', [$shopRouteValue, $mail, 'tab' => 'whitelist']) }}" class="d-inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center">No whitelist emails found.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeTab === 'blocked-domains' ? 'show active' : '' }}" id="spam-blocked-domains" role="tabpanel">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Blocked Domains</h5>
                                <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-domain.store', [$shopRouteValue, 'tab' => 'blocked-domains']) }}" class="mail-settings-inline-form">
                                    @csrf
                                    <input type="text" name="domain" class="form-control" placeholder="example-tempmail.com" required>
                                    <button type="submit" class="btn btn-primary btn-sm">Add</button>
                                </form>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered mb-0">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Domain</th>
                                                <th>Status</th>
                                                <th>Created At </th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($fakeEmailDomains as $domain)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $domain->domain }}</td>
                                                    <td>
                                                        @if($domain->is_active)
                                                            <span class="badge badge-success">Active Block</span>
                                                        @else
                                                            <span class="badge badge-danger">Inactive</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $domain->created_at?->format('d M Y h:i A') ?? '-' }}</td>
                                                    <td class="d-flex" style="gap: 8px;">
                                                        <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-domain.toggle', [$shopRouteValue, $domain, 'tab' => 'blocked-domains']) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-warning">
                                                                {{ $domain->is_active ? 'Deactivate' : 'Activate' }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-domain.delete', [$shopRouteValue, $domain, 'tab' => 'blocked-domains']) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center">No blocked domains found.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeTab === 'blocked-mails' ? 'show active' : '' }}" id="spam-blocked-mails" role="tabpanel">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Blocked Mails</h5>
                                <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-mail.store', [$shopRouteValue, 'tab' => 'blocked-mails']) }}" class="mail-settings-inline-form">
                                    @csrf
                                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                                    <button type="submit" class="btn btn-primary btn-sm">Add</button>
                                </form>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered mb-0">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Email</th>
                                                <th>Status</th>
                                                <th>Created At</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($blockedMails as $blockedMail)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $blockedMail->email }}</td>
                                                    <td>
                                                        @if($blockedMail->is_active)
                                                            <span class="badge badge-success">Active Block</span>
                                                        @else
                                                            <span class="badge badge-danger">Inactive</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $blockedMail->created_at?->format('d M Y h:i A') ?? '-' }}</td>
                                                    <td class="d-flex" style="gap: 8px;">
                                                        <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-mail.move-to-whitelist', [$shopRouteValue, $blockedMail, 'tab' => 'blocked-mails']) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-success">Add to Whitelist</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-mail.toggle', [$shopRouteValue, $blockedMail, 'tab' => 'blocked-mails']) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-warning">
                                                                {{ $blockedMail->is_active ? 'Deactivate' : 'Activate' }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.shop.spam-mail-setting.blocked-mail.delete', [$shopRouteValue, $blockedMail, 'tab' => 'blocked-mails']) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center">No blocked mails found for this shop.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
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
    <style>
        .mail-settings-tabs .nav-link {
            font-weight: 600;
            color: #4b5563;
        }

        .mail-settings-tabs .nav-link.active {
            color: #111827;
        }

        .mail-settings-inline-form {
            display: flex;
            gap: 8px;
            align-items: center;
            min-width: 360px;
        }

        .mail-settings-inline-form .form-control {
            min-height: 38px;
        }
    </style>
    <script>
        function updateSpamMailSettingTabUrl(tabKey) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabKey);
            window.history.replaceState({}, '', url.toString());
        }

        $(document).on('click', '.mail-settings-tabs .nav-link', function () {
            const tabKey = String($(this).data('tab-key') || '').trim();
            if (tabKey !== '') {
                updateSpamMailSettingTabUrl(tabKey);
            }
        });
    </script>
@endsection
