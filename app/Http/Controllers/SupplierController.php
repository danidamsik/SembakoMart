<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDataRequest;
use App\Models\Supplier;
use App\Support\ActivityLogger;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('MasterData/Index', [
            'resource' => $this->resource(),
            'items' => Supplier::query()->withCount('purchases')->latest()->paginate(AppSettings::tablePerPage()),
            'canManage' => request()->user()->can('manage-suppliers'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource()]);
    }

    public function store(MasterDataRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        ActivityLogger::log($request, 'create_supplier', 'suppliers', 'Supplier dibuat.', 'suppliers', $supplier->id, [
            'name' => $supplier->name,
            'phone' => $supplier->phone,
            'is_active' => (bool) $supplier->is_active,
        ]);

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil dibuat.');
    }

    public function edit(Supplier $supplier): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource(), 'item' => $supplier]);
    }

    public function update(MasterDataRequest $request, Supplier $supplier): RedirectResponse
    {
        $before = $supplier->only(['name', 'phone', 'address', 'notes', 'is_active']);

        $supplier->update($request->validated());

        ActivityLogger::log($request, 'update_supplier', 'suppliers', 'Supplier diperbarui.', 'suppliers', $supplier->id, [
            'before' => $before,
            'after' => $supplier->only(['name', 'phone', 'address', 'notes', 'is_active']),
        ]);

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            throw ValidationException::withMessages(['item' => 'Supplier yang sudah memiliki pembelian tidak dapat dihapus.']);
        }

        ActivityLogger::log(request(), 'delete_supplier', 'suppliers', 'Supplier dihapus.', 'suppliers', $supplier->id, [
            'name' => $supplier->name,
            'phone' => $supplier->phone,
        ]);

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil dihapus.');
    }

    private function resource(): array
    {
        return [
            'name' => 'suppliers',
            'label' => 'Supplier',
            'pluralLabel' => 'Supplier',
            'description' => 'Kelola pemasok barang.',
            'columns' => [
                ['key' => 'name', 'label' => 'Nama'],
                ['key' => 'phone', 'label' => 'Telepon'],
                ['key' => 'is_active', 'label' => 'Status'],
                ['key' => 'purchases_count', 'label' => 'Pembelian', 'align' => 'right'],
                ['key' => 'actions', 'label' => 'Aksi', 'align' => 'right'],
            ],
            'fields' => [
                ['key' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['key' => 'phone', 'label' => 'Telepon', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
                ['key' => 'notes', 'label' => 'Catatan', 'type' => 'textarea'],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'boolean', 'default' => true],
            ],
        ];
    }
}
