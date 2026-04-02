@php use App\Utils\Constants; @endphp
<ul class="nav d-flex justify-content-end mb-3 mr-3">
    <li class="nav-item">
        <a class="btn nav-link {{ Route::is('app_setting.validation.*') ? 'btn-primary' : 'btn-outline-primary' }}"
            href="{{ route('app_setting.validation.index') }}">Validation Messages</a>
    </li>
    <li class="nav-item  mx-2">
        <a class="btn nav-link {{ Route::is('app_setting.restricted_emails.*') ? 'btn-primary' : 'btn-outline-primary' }}"
            href="{{ route('app_setting.restricted_emails.index') }}">Restricted Emails</a>
    </li>
    <li class="nav-item ">
        <a class="btn nav-link {{ Route::is('app_setting.temp-mail.*') ? 'btn-primary' : 'btn-outline-primary' }}"
            href="{{ route('app_setting.temp-mail.index') }}">Temporary Domains</a>
    </li>
    @if(Auth::user()->user_type == Constants::USER_TYPE_SUPER_ADMIN)
    <li class="nav-item mx-2">
        <a class="btn nav-link {{ Route::is('app_setting.skip-mail-domain.*') ? 'btn-primary' : 'btn-outline-primary' }}"
            href="{{ route('app_setting.skip-mail-domain.index') }}">Skip Mail Domains</a>
    </li>
    @endif
</ul>
