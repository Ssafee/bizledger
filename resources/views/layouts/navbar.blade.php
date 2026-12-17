@php($user = auth()->user())
<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)" aria-label="Open menu"><i class="icon-base bx bx-menu icon-md"></i></a>
    </div>
    <div class="navbar-nav-right d-flex align-items-center justify-content-end w-100" id="navbar-collapse">
        <div class="me-auto d-flex align-items-center text-truncate">
            @if ($user->is_super_admin)
                <span class="badge bg-label-primary">Super Admin</span>
            @else
                @if ($company->logo_path)
                    <img src="{{ route('app.company.logo') }}?v={{ $company->updated_at->timestamp }}" alt="" class="me-2 navbar-logo">
                @endif
                <span class="fw-medium text-heading text-truncate">{{ $company->name }}</span>
            @endif
        </div>
        <ul class="navbar-nav flex-row align-items-center ms-3">
            @unless ($user->is_super_admin)
                <li class="nav-item me-3 d-none d-sm-block"><a href="{{ route('app.invoices.create') }}" class="btn btn-sm btn-primary"><i class="icon-base bx bx-plus icon-sm me-1"></i>New invoice</a></li>
            @endunless
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown" aria-label="Account menu">
                    <div class="avatar"><span class="avatar-initial rounded-circle bg-label-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span></div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-4 py-2"><h6 class="mb-0">{{ $user->name }}</h6><small class="text-body-secondary">{{ $user->email }}</small></li>
                    <li><div class="dropdown-divider my-1"></div></li>
                    <li><a class="dropdown-item" href="{{ route($user->is_super_admin ? 'admin.profile' : 'app.account') }}"><i class="icon-base bx bx-user icon-md me-3"></i>My account</a></li>
                    <li><a class="dropdown-item" href="#" role="button" data-submit="logoutForm"><i class="icon-base bx bx-power-off icon-md me-3"></i>Logout</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
