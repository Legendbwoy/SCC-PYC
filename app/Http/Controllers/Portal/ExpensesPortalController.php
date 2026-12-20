<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Expenses\Models\Budget;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\ExpenseCategory;
use App\Modules\Expenses\Services\ExpenseService;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExpensesPortalController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenseService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::ExpensesView->value), 403);

        $budgets = Budget::query()
            ->with(['event', 'expenses'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get();

        return view('portal.expenses.index', [
            'categories' => ExpenseCategory::query()->with('account')->where('is_active', true)->orderBy('code')->get(),
            'budgets' => $budgets,
            'activeBudgets' => $budgets->where('status', 'active')->values(),
            'events' => PycEvent::query()->orderByDesc('starts_at')->limit(50)->get(['id', 'title', 'starts_at']),
            'expenses' => Expense::query()
                ->with(['category.account', 'budget.event', 'submitter', 'approver', 'journalEntry'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'budget_id' => ['nullable', 'integer', 'exists:budgets,id'],
            'payee_name' => ['required', 'string', 'max:160'],
            'payee_contact' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:1000'],
            'amount_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'expense_date' => ['required', 'date'],
            'payment_channel' => ['required', 'string', Rule::in(['cash', 'bank'])],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expense-attachments', 'local');
        }

        $money = Money::fromMajorString($validated['amount_ghs'], 'GHS');

        $expense = $this->expenseService->createDraft(
            data: array_merge($validated, [
                'amount_pesewas' => $money->pesewas,
                'attachment_path' => $attachmentPath,
            ]),
            actor: $actor,
            submitImmediately: true,
        );

        return redirect()
            ->route('expenses.index')
            ->with('status', "Submitted expense {$expense->reference} ({$money->format()}) for independent approval.");
    }

    public function approve(Request $request, Expense $expense): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();

        $this->expenseService->approve((int) $expense->id, $approver, $request->string('reason')->toString() ?: null);

        return redirect()
            ->route('expenses.index')
            ->with('status', "Approved expense {$expense->reference}.");
    }

    public function reject(Request $request, Expense $expense): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->expenseService->reject((int) $expense->id, $approver, $validated['reason']);

        return redirect()
            ->route('expenses.index')
            ->with('status', "Rejected expense {$expense->reference}.");
    }

    public function pay(Request $request, Expense $expense): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $paid = $this->expenseService->pay($expense, $actor);

        return redirect()
            ->route('expenses.index')
            ->with('status', "Disbursed and posted expense {$paid->reference} to ledger ({$paid->journalEntry?->journal_number}).");
    }

    public function attachment(Request $request, Expense $expense): BinaryFileResponse
    {
        abort_unless($request->user()?->can(PycPermission::ExpensesView->value), 403);
        abort_if(empty($expense->attachment_path) || ! Storage::disk('local')->exists($expense->attachment_path), 404);

        return response()->file(Storage::disk('local')->path($expense->attachment_path));
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->can(PycPermission::ExpensesCreate->value)
            || $request->user()?->can(PycPermission::AccountingPost->value),
            403
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'budget_type' => ['required', 'string', Rule::in([Budget::TYPE_EVENT, Budget::TYPE_NON_EVENT])],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'allocated_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'period_label' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['budget_type'] === Budget::TYPE_EVENT && empty($validated['event_id'])) {
            return redirect()
                ->route('expenses.index')
                ->withErrors(['event_id' => 'Please select an Event when creating an Event Budget.'])
                ->withInput();
        }

        $money = Money::fromMajorString($validated['allocated_ghs'], 'GHS');

        $budget = Budget::query()->create([
            'title' => trim($validated['title']),
            'budget_type' => $validated['budget_type'],
            'event_id' => $validated['budget_type'] === Budget::TYPE_EVENT ? (int) $validated['event_id'] : null,
            'allocated_pesewas' => $money->pesewas,
            'currency' => 'GHS',
            'period_label' => ! empty($validated['period_label']) ? trim($validated['period_label']) : null,
            'status' => 'active',
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('expenses.index')
            ->with('status', "Created {$budget->budget_type} budget \"{$budget->title}\" ({$money->format()}).");
    }

    public function updateBudget(Request $request, Budget $budget): RedirectResponse
    {
        abort_unless(
            $request->user()?->can(PycPermission::ExpensesCreate->value)
            || $request->user()?->can(PycPermission::AccountingPost->value),
            403
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'budget_type' => ['required', 'string', Rule::in([Budget::TYPE_EVENT, Budget::TYPE_NON_EVENT])],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'allocated_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'period_label' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', Rule::in(['active', 'closed'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['budget_type'] === Budget::TYPE_EVENT && empty($validated['event_id'])) {
            return redirect()
                ->route('expenses.index')
                ->withErrors(['event_id' => 'Please select an Event when assigning an Event Budget.']);
        }

        $money = Money::fromMajorString($validated['allocated_ghs'], 'GHS');

        $budget->update([
            'title' => trim($validated['title']),
            'budget_type' => $validated['budget_type'],
            'event_id' => $validated['budget_type'] === Budget::TYPE_EVENT ? (int) $validated['event_id'] : null,
            'allocated_pesewas' => $money->pesewas,
            'period_label' => ! empty($validated['period_label']) ? trim($validated['period_label']) : null,
            'status' => $validated['status'],
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('expenses.index')
            ->with('status', "Updated budget \"{$budget->title}\" ({$money->format()}, {$budget->status}).");
    }
}
