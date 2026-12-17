<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminCompanyRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\FbrConnection;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class CompanyController extends Controller
{
    private const COMPANY_FIELDS = ['name', 'email', 'phone', 'address', 'city', 'province'];

    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['active', 'suspended'])]]);
        $like = '%'.addcslashes($filters['q'] ?? '', '%_\\').'%';

        return view('admin.companies.index', [
            'companies' => Company::with('users')
                ->when($filters['q'] ?? null, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhereHas('users', fn ($q) => $q->where('users.email', 'like', $like))))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.companies.form', ['company' => new Company]);
    }

    public function store(AdminCompanyRequest $request)
    {
        $data = $request->validated();
        $invite = $data['access'] === 'invite';

        [$company, $owner] = DB::transaction(function () use ($data, $invite) {
            $company = Company::create(Arr::only($data, self::COMPANY_FIELDS));
            $owner = new User([
                'name' => $data['owner_name'],
                'email' => Str::lower($data['owner_email']),
                'password' => $invite ? Str::random(64) : $data['owner_password'],
            ]);
            $owner->must_change_password = ! $invite;
            $owner->save();
            $company->users()->attach($owner, ['role' => 'owner']);
            ActivityLog::record($company, 'created', null, ['name' => $company->name, 'owner' => $owner->email]);

            return [$company, $owner];
        });

        $message = 'Company created. The owner must change the temporary password at first sign-in.';
        if ($invite) {
            $message = Password::sendResetLink(['email' => $owner->email]) === Password::RESET_LINK_SENT
                ? "Company created. A link to set a password was emailed to {$owner->email}."
                : 'Company created, but the invitation email could not be sent. Set a temporary password below instead.';
        }

        return redirect()->route('admin.companies.show', $company)->with('success', $message);
    }

    public function show(Company $company)
    {
        $count = fn (string $model) => $model::withoutGlobalScope('company')->where('company_id', $company->id)->count();

        return view('admin.companies.show', [
            'company' => $company->load('users'),
            'counts' => ['Products' => $count(Product::class), 'Customers' => $count(Customer::class), 'Invoices' => $count(Invoice::class)],
            'fbr' => FbrConnection::withoutGlobalScope('company')->where('company_id', $company->id)->first(['id', 'is_enabled', 'environment', 'tested_at', 'test_result']),
            'activity' => ActivityLog::with('user')->where('subject_type', 'company')->where('subject_id', $company->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function edit(Company $company)
    {
        return view('admin.companies.form', ['company' => $company]);
    }

    public function update(AdminCompanyRequest $request, Company $company)
    {
        $data = $request->validated();
        DB::transaction(function () use ($company, $data) {
            $original = $company->getOriginal();
            $company->update(Arr::only($data, self::COMPANY_FIELDS));
            ActivityLog::recordChanges($company, 'updated', $original);

            if ($owner = $company->owner()) {
                $before = $owner->only(['name', 'email']);
                $owner->update(['name' => $data['owner_name'], 'email' => Str::lower($data['owner_email'])]);
                if ($owner->wasChanged(['name', 'email'])) {
                    ActivityLog::record($company, 'owner updated', $before, $owner->only(['name', 'email']));
                }
            }
        });

        return redirect()->route('admin.companies.show', $company)->with('success', 'Company updated.');
    }

    public function status(Request $request, Company $company)
    {
        $status = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]])['status'];
        $before = ['status' => $company->status];
        $company->status = $status;
        $company->save();
        ActivityLog::record($company, $status === 'active' ? 'activated' : 'suspended', $before, ['status' => $status]);

        return back()->with('success', $status === 'active' ? 'Company activated.' : 'Company suspended. Its users can no longer sign in.');
    }

    /** Let a company use the FBR integration, or stop it. Its saved settings are kept. */
    public function fbr(Request $request, Company $company)
    {
        $allowed = $request->validate(['allowed' => ['required', 'boolean']])['allowed'];
        $before = ['fbr_allowed' => $company->fbr_allowed];
        $company->forceFill(['fbr_allowed' => (bool) $allowed])->save();
        ActivityLog::record($company, $allowed ? 'FBR integration allowed' : 'FBR integration stopped', $before, ['fbr_allowed' => (bool) $allowed]);

        return back()->with('success', $allowed
            ? 'FBR integration is on. The company can now enter its own FBR details.'
            : 'FBR integration is off. The company can no longer send invoices to FBR.');
    }

    public function resetPassword(Request $request, Company $company)
    {
        $password = $request->validate(['password' => ['required', 'string', PasswordRule::default()]])['password'];
        $owner = $company->owner() ?? abort(404);
        $owner->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        // End any session that is still open with the old password.
        DB::table('sessions')->where('user_id', $owner->id)->delete();
        ActivityLog::record($company, 'owner password reset');

        return back()->with('success', 'Temporary password set. The owner must change it at the next sign-in.');
    }
}
