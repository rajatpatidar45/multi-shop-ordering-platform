<!-- Navbar -->


<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    {{-- @php  $auth_user = Auth::user(); @endphp --}}
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" id="pushmenu-new" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
    </ul>
    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
        @if (Str::contains(request()->url(), 'campaign-view'))
        <li class="nav-item ml-3">
            <a href="{{ route('dashboard.index') }}"
               style="display: inline-block;  padding: 8px; color: grey; text-decoration: none;">
                <i class="fa fa-arrow-left"></i>
            </a>
        </li>
    @endif
        <li class="nav-item">
            <a class="nav-link" data-widget="fullscreen" href="#" role="button">
                <i class="fas fa-expand-arrows-alt"></i>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-toggle="dropdown"  title="" type="button">
                <i class="fas fa-user"></i>
            </a>
        </li>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a href="#" class="btn btn-default btn-flat float-right theme-color"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-power-off"></i> Sign out
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </li>
        </ul>
    </ul>
</nav>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const pushMenuButton = document.getElementById('pushmenu-new');

    pushMenuButton.addEventListener('click', function (event) {
      event.preventDefault(); // Prevent the default link behavior
      document.body.classList.toggle('sidebar-collapse');
    });
  });
</script>
<!-- /.navbar -->
