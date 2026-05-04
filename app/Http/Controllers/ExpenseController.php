<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Expense::query()
            ->with('user:id,name')
            ->when($request->category, fn ($query, $category) => $query->where('category', $category))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('expense_date', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('expense_date', '<=', $date))
            ->latest('expense_date')
            ->latest('id');

        return Inertia::render('Expenses/Index', [
            'expenses' => $query->paginate(AppSettings::tablePerPage())->withQueryString()->through(fn (Expense $expense): array => $this->serializeExpense($expense)),
            'filters' => $request->only(['category', 'date_from', 'date_to']),
            'categories' => Expense::query()
                ->select('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Expenses/Form', [
            'expense' => null,
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $expense = Expense::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $this->logActivity($request, 'create_expense', $expense, [
            'category' => $expense->category,
            'expense_date' => $expense->expense_date?->format('Y-m-d'),
            'amount' => (float) $expense->amount,
        ]);

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil dibuat.');
    }

    public function edit(Expense $expense): Response
    {
        return Inertia::render('Expenses/Form', [
            'expense' => $this->serializeExpense($expense),
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $before = $expense->only(['expense_date', 'category', 'description', 'amount']);

        $expense->update($request->validated());

        $this->logActivity($request, 'update_expense', $expense, [
            'before' => [
                'expense_date' => $this->formatDate($before['expense_date']),
                'category' => $before['category'],
                'description' => $before['description'],
                'amount' => (float) $before['amount'],
            ],
            'after' => [
                'expense_date' => $expense->expense_date?->format('Y-m-d'),
                'category' => $expense->category,
                'description' => $expense->description,
                'amount' => (float) $expense->amount,
            ],
        ]);

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $payload = [
            'expense_date' => $expense->expense_date?->format('Y-m-d'),
            'category' => $expense->category,
            'amount' => (float) $expense->amount,
        ];

        $this->logActivity($request, 'delete_expense', $expense, $payload);

        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil dihapus.');
    }

    private function serializeExpense(Expense $expense): array
    {
        return [
            'id' => $expense->id,
            'expense_date' => optional($expense->expense_date)->format('Y-m-d'),
            'category' => $expense->category,
            'description' => $expense->description,
            'amount' => (float) $expense->amount,
            'user' => $expense->user?->name ?? '-',
        ];
    }

    private function logActivity(Request $request, string $action, Expense $expense, array $payload): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'module' => 'expenses',
            'description' => match ($action) {
                'create_expense' => 'Pengeluaran dibuat.',
                'update_expense' => 'Pengeluaran diperbarui.',
                'delete_expense' => 'Pengeluaran dihapus.',
                default => 'Aktivitas pengeluaran.',
            },
            'reference_type' => 'expenses',
            'reference_id' => $expense->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload' => $payload,
        ]);
    }

    private function formatDate(mixed $value): ?string
    {
        return $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : null;
    }
}
