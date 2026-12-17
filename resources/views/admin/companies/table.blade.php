@if ($companies->isEmpty())
    <x-empty icon="buildings" title="No companies found"><a href="{{ route('admin.companies.create') }}" class="btn btn-primary">Create company</a></x-empty>
@else
<div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>Company</th><th>Owner</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @foreach ($companies as $c)
            <tr>
                <td><a href="{{ route('admin.companies.show', $c) }}" class="fw-medium">{{ $c->name }}</a><br><small class="text-body-secondary">{{ $c->city }}</small></td>
                <td>{{ $c->owner()?->name ?? 'None' }}<br><small class="text-body-secondary">{{ $c->owner()?->email }}</small></td>
                <td><span class="badge bg-label-{{ $c->isActive() ? 'success' : 'danger' }}">{{ ucfirst($c->status) }}</span>@if ($c->fbr_allowed) <span class="badge bg-label-info">FBR</span>@endif</td>
                <td class="text-nowrap">{{ $c->created_at->format('d M Y') }}</td>
                <td class="text-end text-nowrap"><a href="{{ route('admin.companies.show', $c) }}" class="btn btn-sm btn-label-primary">View</a> <a href="{{ route('admin.companies.edit', $c) }}" class="btn btn-sm btn-label-secondary">Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
