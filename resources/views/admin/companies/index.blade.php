@extends('layouts.app')
@section('title', 'Companies')
@section('actions')<a href="{{ route('admin.companies.create') }}" class="btn btn-primary"><i class="icon-base bx bx-plus me-1"></i>Create company</a>@endsection
@section('content')
<div class="card">
    <form class="card-body row g-3" method="GET">
        <div class="col-md-5"><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name, email or phone" aria-label="Search companies"></div>
        <div class="col-md-3"><select class="form-select" name="status" aria-label="Status"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="suspended" @selected(request('status') === 'suspended')>Suspended</option></select></div>
        <div class="col-md-4"><button class="btn btn-primary">Search</button> @if (request()->hasAny(['q', 'status']))<a class="btn btn-label-secondary" href="{{ route('admin.companies.index') }}">Clear</a>@endif</div>
    </form>
    @include('admin.companies.table')
    @if ($companies->hasPages())<div class="card-footer">{{ $companies->links() }}</div>@endif
</div>
@endsection
