@php
    $user = auth()->user();
    $item = fn ($route, $label, $icon, $active) => compact('route', 'label', 'icon', 'active');
    $menu = $user->is_super_admin ? [
        $item('admin.dashboard', 'Dashboard', 'home-smile', 'admin.dashboard'),
        $item('admin.companies.index', 'Companies', 'buildings', ['admin.companies.index', 'admin.companies.show', 'admin.companies.edit']),
        $item('admin.companies.create', 'Create Company', 'plus-circle', 'admin.companies.create'),
        $item('admin.profile', 'Admin Profile', 'user', 'admin.profile'),
    ] : array_filter([
        $item('app.dashboard', 'Dashboard', 'home-smile', 'app.dashboard'),
        ['label' => 'Invoices', 'icon' => 'receipt', 'children' => [
            $item('app.invoices.index', 'All Invoices', null, ['app.invoices.index', 'app.invoices.show', 'app.invoices.edit']),
            $item('app.invoices.create', 'Create Invoice', null, 'app.invoices.create'),
        ]],
        $item('app.products.index', 'Products', 'package', 'app.products.*'),
        $item('app.customers.index', 'Customers', 'group', 'app.customers.*'),
        $user->can('manage-company') ? $item('app.company.profile', 'Company Profile', 'buildings', 'app.company.*') : null,
        $item('app.templates', 'Invoice Templates', 'palette', 'app.templates*'),
        ! $user->is_super_admin && $company->fbr_allowed && $user->can('manage-company') ? $item('app.fbr.index', 'FBR Integration', 'shield', 'app.fbr.*') : null,
        $user->can('manage-company') ? $item('app.settings', 'Settings', 'cog', 'app.settings') : null,
    ]);
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('home') }}" class="app-brand-link">
            <span class="app-brand-logo demo text-primary"><i class="icon-base bx bx-receipt icon-lg"></i></span>
            <span class="app-brand-text demo menu-text fw-bold ms-2">{{ config('app.name') }}</span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto" aria-label="Toggle menu"><i class="bx bx-chevron-left d-block d-xl-none align-middle"></i></a>
    </div>
    <div class="menu-divider mt-0"></div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        @foreach ($menu as $entry)
            @if (isset($entry['children']))
                @php($open = request()->routeIs('app.invoices.*'))
                <li class="menu-item {{ $open ? 'active open' : '' }}">
                    <a href="javascript:void(0);" class="menu-link menu-toggle"><i class="menu-icon tf-icons bx bx-{{ $entry['icon'] }}"></i><div>{{ $entry['label'] }}</div></a>
                    <ul class="menu-sub">
                        @foreach ($entry['children'] as $child)
                            <li class="menu-item {{ request()->routeIs($child['active']) ? 'active' : '' }}"><a href="{{ route($child['route']) }}" class="menu-link"><div>{{ $child['label'] }}</div></a></li>
                        @endforeach
                    </ul>
                </li>
            @else
                <li class="menu-item {{ request()->routeIs($entry['active']) ? 'active' : '' }}">
                    <a href="{{ route($entry['route']) }}" class="menu-link"><i class="menu-icon tf-icons bx bx-{{ $entry['icon'] }}"></i><div>{{ $entry['label'] }}</div></a>
                </li>
            @endif
        @endforeach
        <li class="menu-item">
            <form method="POST" action="{{ route('logout') }}" id="logoutForm">@csrf</form>
            <a href="#" class="menu-link" role="button" data-submit="logoutForm"><i class="menu-icon tf-icons bx bx-power-off"></i><div>Logout</div></a>
        </li>
    </ul>
</aside>
