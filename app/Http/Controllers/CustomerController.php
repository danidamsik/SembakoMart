<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDataRequest;
use App\Models\Customer;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('MasterData/Index', [
            'resource' => $this->resource(),
            'items' => Customer::query()->withCount('sales')->latest()->paginate(20),
            'canManage' => request()->user()->can('manage-customers'),
            'canCreate' => request()->user()->can('manage-customers') || request()->user()->can('create-customers'),
            'canEdit' => request()->user()->can('manage-customers'),
            'canDelete' => request()->user()->can('manage-customers'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource()]);
    }

    public function store(MasterDataRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        ActivityLogger::log($request, 'create_customer', 'customers', 'Customer dibuat.', 'customers', $customer->id, [
            'name' => $customer->name,
            'phone' => $customer->phone,
        ]);

        return redirect()->route('customers.index')->with('success', 'Customer berhasil dibuat.');
    }

    public function edit(Customer $customer): Response
    {
        abort_unless(request()->user()->can('manage-customers'), 403);

        return Inertia::render('MasterData/Form', ['resource' => $this->resource(), 'item' => $customer]);
    }

    public function update(MasterDataRequest $request, Customer $customer): RedirectResponse
    {
        abort_unless(request()->user()->can('manage-customers'), 403);

        $before = $customer->only(['name', 'phone', 'address']);

        $customer->update($request->validated());

        ActivityLogger::log($request, 'update_customer', 'customers', 'Customer diperbarui.', 'customers', $customer->id, [
            'before' => $before,
            'after' => $customer->only(['name', 'phone', 'address']),
        ]);

        return redirect()->route('customers.index')->with('success', 'Customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        abort_unless(request()->user()->can('manage-customers'), 403);

        if ($customer->sales()->exists()) {
            throw ValidationException::withMessages(['item' => 'Customer yang sudah memiliki penjualan tidak dapat dihapus.']);
        }

        ActivityLogger::log(request(), 'delete_customer', 'customers', 'Customer dihapus.', 'customers', $customer->id, [
            'name' => $customer->name,
            'phone' => $customer->phone,
        ]);

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer berhasil dihapus.');
    }

    private function resource(): array
    {
        return [
            'name' => 'customers',
            'label' => 'Customer',
            'pluralLabel' => 'Customer',
            'description' => 'Kelola pelanggan tetap dan pelanggan umum.',
            'columns' => [
                ['key' => 'name', 'label' => 'Nama'],
                ['key' => 'phone', 'label' => 'Telepon'],
                ['key' => 'address', 'label' => 'Alamat'],
                ['key' => 'sales_count', 'label' => 'Penjualan', 'align' => 'right'],
                ['key' => 'actions', 'label' => 'Aksi', 'align' => 'right'],
            ],
            'fields' => [
                ['key' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['key' => 'phone', 'label' => 'Telepon', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
            ],
        ];
    }
}
