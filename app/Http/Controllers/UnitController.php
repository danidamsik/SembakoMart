<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDataRequest;
use App\Models\Unit;
use App\Support\ActivityLogger;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('MasterData/Index', [
            'resource' => $this->resource(),
            'items' => Unit::query()->withCount('products')->latest()->paginate(AppSettings::tablePerPage()),
            'canManage' => request()->user()->can('manage-units'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource()]);
    }

    public function store(MasterDataRequest $request): RedirectResponse
    {
        $unit = Unit::create($request->validated());

        ActivityLogger::log($request, 'create_unit', 'units', 'Satuan dibuat.', 'units', $unit->id, [
            'name' => $unit->name,
            'symbol' => $unit->symbol,
        ]);

        return redirect()->route('units.index')->with('success', 'Satuan berhasil dibuat.');
    }

    public function edit(Unit $unit): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource(), 'item' => $unit]);
    }

    public function update(MasterDataRequest $request, Unit $unit): RedirectResponse
    {
        $before = $unit->only(['name', 'symbol']);

        $unit->update($request->validated());

        ActivityLogger::log($request, 'update_unit', 'units', 'Satuan diperbarui.', 'units', $unit->id, [
            'before' => $before,
            'after' => $unit->only(['name', 'symbol']),
        ]);

        return redirect()->route('units.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->products()->exists()) {
            throw ValidationException::withMessages(['item' => 'Satuan yang sudah digunakan produk tidak dapat dihapus.']);
        }

        ActivityLogger::log(request(), 'delete_unit', 'units', 'Satuan dihapus.', 'units', $unit->id, [
            'name' => $unit->name,
            'symbol' => $unit->symbol,
        ]);

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Satuan berhasil dihapus.');
    }

    private function resource(): array
    {
        return [
            'name' => 'units',
            'label' => 'Satuan',
            'pluralLabel' => 'Satuan',
            'description' => 'Kelola satuan dasar produk.',
            'columns' => [
                ['key' => 'name', 'label' => 'Nama'],
                ['key' => 'symbol', 'label' => 'Simbol'],
                ['key' => 'products_count', 'label' => 'Produk', 'align' => 'right'],
                ['key' => 'actions', 'label' => 'Aksi', 'align' => 'right'],
            ],
            'fields' => [
                ['key' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['key' => 'symbol', 'label' => 'Simbol', 'type' => 'text'],
            ],
        ];
    }
}
