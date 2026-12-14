<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $resource = 'users';
        $title = 'User';
        $columns = ['name' => 'Name', 'email' => 'Email', 'role' => 'Role'];
        $fields = $this->formFields(null);
        $search = trim((string) $request->query('q', ''));

        $records = User::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search'));
    }

    public function create(): View
    {
        return $this->resourceForm(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,user'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);

        return redirect()->route('admin.users')->with('success', 'User created successfully.');
    }

    public function edit(int $id): View
    {
        return $this->resourceForm(User::findOrFail($id));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,user'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return redirect()->route('admin.users')->with('success', 'User updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users')->with('error', 'You cannot delete your own active account.');
        }

        $user->delete();

        return redirect()->route('admin.users')->with('success', 'User deleted successfully.');
    }

    public function batchDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $ids = collect($data['ids'])->map(fn ($id) => (int) $id)->unique();
        $skippedSelf = $ids->contains(Auth::id());
        $deletableIds = $ids->reject(fn ($id) => $id === Auth::id())->values();

        if ($deletableIds->isEmpty()) {
            return redirect()->route('admin.users')->with('error', 'You cannot delete your own active account.');
        }

        $deleted = User::whereIn('id', $deletableIds->all())->delete();
        $msg = $skippedSelf
            ? "{$deleted} user(s) deleted. Your own active account was skipped."
            : "{$deleted} user(s) deleted successfully.";

        return redirect()->route('admin.users')->with('success', $msg);
    }

    private function resourceForm(?User $record): View
    {
        $resource = 'users';
        $title = 'User';
        $fields = $this->formFields($record);

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(?User $record): array
    {
        $isCreate = $record === null;

        return [
            'name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'email' => ['label' => 'Email Address', 'type' => 'email', 'required' => true],
            'role' => [
                'label' => 'Role',
                'type' => 'select',
                'options' => ['user' => 'Staff / User', 'admin' => 'Admin'],
            ],
            'password' => ['label' => $isCreate ? 'Password' : 'New Password (optional)', 'type' => 'password', 'required' => $isCreate],
            'password_confirmation' => ['label' => 'Confirm Password', 'type' => 'password', 'required' => $isCreate],
        ];
    }
}
