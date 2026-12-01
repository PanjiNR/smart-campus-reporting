<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(private readonly AccountService $accounts)
    {
    }

    public function index()
    {
        $items = User::with('role')->orderBy('name')->paginate(15);

        return view('superadmin.accounts.index', compact('items'));
    }

    public function create()
    {
        $roles = $this->accounts->roles();

        return view('superadmin.accounts.create', compact('roles'));
    }

    public function store(StoreAccountRequest $request)
    {
        $this->accounts->create($request->validated());

        return redirect()->route('superadmin.accounts.index')
            ->with('success', 'Akun baru berhasil dibuat.');
    }

    public function edit(User $account)
    {
        $roles = $this->accounts->roles();

        return view('superadmin.accounts.edit', compact('account', 'roles'));
    }

    public function update(UpdateAccountRequest $request, User $account)
    {
        $this->accounts->update($account, $request->validated());

        return redirect()->route('superadmin.accounts.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    public function toggle(Request $request, User $account)
    {
        if ($request->user()->id === $account->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $account->update(['is_active' => ! $account->is_active]);

        return back()->with('success', 'Status akun '.$account->name.' diperbarui.');
    }
}
