<!doctype html>
<html lang="en" class="layout-menu-fixed layout-compact" data-assets-path="{{ asset('assets') }}/" data-template="vertical-menu-template-free">
<head>
    @include('layouts.head')
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('layouts.sidebar')
        <div class="layout-page">
            @include('layouts.navbar')
            <div class="content-wrapper">
                <main class="container-xxl flex-grow-1 container-p-y">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-6">
                        <div>
                            @hasSection('breadcrumb')
                                <nav aria-label="breadcrumb">
                                    <ol class="breadcrumb mb-1">@yield('breadcrumb')<li class="breadcrumb-item active" aria-current="page">@yield('title')</li></ol>
                                </nav>
                            @endif
                            <h4 class="mb-0">@yield('title')</h4>
                        </div>
                        <div class="d-flex flex-wrap gap-2">@yield('actions')</div>
                    </div>
                    @include('layouts.alerts')
                    @yield('content')
                </main>
                <footer class="content-footer footer bg-footer-theme">
                    <div class="container-xxl d-flex flex-wrap justify-content-between py-4 gap-2 small">
                        <span>© {{ date('Y') }} {{ config('app.name') }}</span>
                        <span>Admin theme by <a href="https://themeselection.com" target="_blank" rel="noopener" class="footer-link">ThemeSelection</a></span>
                    </div>
                </footer>
                <div class="content-backdrop fade"></div>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="confirmTitle">Please confirm</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body" id="confirmText"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Go back</button>
                <button type="button" class="btn btn-danger" id="confirmButton">Confirm</button>
            </div>
        </div>
    </div>
</div>

@stack('modals')
<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
<script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
<script src="{{ asset('assets/js/main.js') }}"></script>
<script src="{{ asset('assets/js/bizledger.js') }}?v={{ filemtime(public_path('assets/js/bizledger.js')) }}"></script>
@stack('scripts')
</body>
</html>
