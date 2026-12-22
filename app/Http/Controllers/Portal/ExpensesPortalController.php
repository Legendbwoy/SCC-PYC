<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Expenses\Models\Budget;
use App\Modules\Expenses\Models\BudgetItem;
use App\Modules\Expenses\Models\BudgetSection;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\ExpenseCategory;
use App\Modules\Expenses\Services\ExpenseService;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use App\Support\Shared\SystemSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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
            ->with(['event', 'expenses', 'sections.items'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get();

        return view('portal.expenses.index', [
            'categories' => ExpenseCategory::query()->with('account')->where('is_active', true)->orderBy('code')->get(),
            'budgets' => $budgets,
            'activeBudgets' => $budgets->where('status', 'active')->values(),
            'events' => PycEvent::query()->orderByDesc('starts_at')->limit(50)->get(['id', 'title', 'starts_at']),
            'expenses' => Expense::query()
                ->with(['category.account', 'budget.event', 'budgetSection', 'submitter', 'approver', 'journalEntry'])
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
            'budget_section_id' => ['nullable', 'integer', 'exists:budget_sections,id'],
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
            'theme' => ['nullable', 'string', 'max:180'],
            'budget_type' => ['required', 'string', Rule::in([Budget::TYPE_EVENT, Budget::TYPE_NON_EVENT])],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'allocated_ghs' => ['nullable', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'period_label' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'sections' => ['nullable', 'array'],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.items' => ['nullable', 'array'],
            'sections.*.items.*.item_name' => ['nullable', 'string', 'max:200'],
            'sections.*.items.*.quantity_label' => ['nullable', 'string', 'max:60'],
            'sections.*.items.*.unit_price_label' => ['nullable', 'string', 'max:60'],
            'sections.*.items.*.total_ghs' => ['nullable', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);

        if ($validated['budget_type'] === Budget::TYPE_EVENT && empty($validated['event_id'])) {
            return redirect()
                ->route('expenses.index')
                ->withErrors(['event_id' => 'Please select an Event when creating an Event Budget.'])
                ->withInput();
        }

        $budget = DB::transaction(function () use ($validated, $request): Budget {
            $fallbackPesewas = ! empty($validated['allocated_ghs'])
                ? Money::fromMajorString($validated['allocated_ghs'], 'GHS')->pesewas
                : 0;

            $budget = Budget::query()->create([
                'title' => trim($validated['title']),
                'theme' => ! empty($validated['theme']) ? trim((string) $validated['theme']) : null,
                'budget_type' => $validated['budget_type'],
                'event_id' => $validated['budget_type'] === Budget::TYPE_EVENT ? (int) $validated['event_id'] : null,
                'allocated_pesewas' => $fallbackPesewas,
                'currency' => 'GHS',
                'period_label' => ! empty($validated['period_label']) ? trim($validated['period_label']) : null,
                'status' => 'active',
                'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
                'created_by' => $request->user()?->id,
            ]);

            $itemizedTotal = $this->syncBudgetSections($budget, $validated['sections'] ?? []);
            if ($itemizedTotal !== null) {
                $budget->update(['allocated_pesewas' => $itemizedTotal]);
            }

            return $budget;
        });

        return redirect()
            ->route('expenses.budgets.show', $budget)
            ->with('status', "Created {$budget->budget_type} budget \"{$budget->title}\" ({$budget->allocatedMoney()->format()}).");
    }

    public function showBudget(Request $request, Budget $budget): View
    {
        abort_unless($request->user()?->can(PycPermission::ExpensesView->value), 403);

        $budget->load(['event', 'sections.items', 'expenses.category', 'expenses.budgetSection']);

        $sectionStats = $budget->sections->map(function (BudgetSection $section) use ($budget): array {
            $est = $section->subtotalPesewas();
            $spent = (int) $budget->expenses
                ->where('budget_section_id', $section->id)
                ->whereIn('status', ['approved', 'paid'])
                ->sum('amount_pesewas');
            $rem = $est - $spent;

            return [
                'section' => $section,
                'estimated_formatted' => Money::fromPesewas($est, 'GHS')->format(),
                'spent_formatted' => Money::fromPesewas($spent, 'GHS')->format(),
                'remaining_formatted' => ($rem < 0 ? '-' : '') . Money::fromPesewas(abs($rem), 'GHS')->format(),
                'is_over' => $rem < 0,
            ];
        });

        return view('portal.expenses.budget-show', [
            'budget' => $budget,
            'reconciliation' => $budget->reconciliation(),
            'sectionStats' => $sectionStats,
            'events' => PycEvent::query()->orderByDesc('starts_at')->limit(50)->get(['id', 'title', 'starts_at']),
            'canManageBudgets' => $request->user()?->can(PycPermission::ExpensesCreate->value)
                || $request->user()?->can(PycPermission::AccountingPost->value),
        ]);
    }

    public function budgetPdf(Request $request, Budget $budget): Response
    {
        abort_unless($request->user()?->can(PycPermission::ExpensesView->value), 403);

        $budget->load(['event', 'sections.items']);
        $orgName = (string) (app(SystemSettingService::class)->get('organization.parish_name') ?: 'ST. CECILIA CATHOLIC CHURCH');

        $bytes = Pdf::loadView('pdf.budget-sheet', [
            'budget' => $budget,
            'organizationName' => $orgName,
        ])->setPaper('a4', 'portrait')->output();

        $slug = \Illuminate\Support\Str::slug($budget->title) ?: 'budget-' . $budget->id;

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('inline') ? 'inline' : 'attachment') . "; filename=\"{$slug}.pdf\"",
        ]);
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
            'theme' => ['nullable', 'string', 'max:180'],
            'budget_type' => ['required', 'string', Rule::in([Budget::TYPE_EVENT, Budget::TYPE_NON_EVENT])],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'allocated_ghs' => ['nullable', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'period_label' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', Rule::in(['active', 'closed'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'sections' => ['nullable', 'array'],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.items' => ['nullable', 'array'],
            'sections.*.items.*.item_name' => ['nullable', 'string', 'max:200'],
            'sections.*.items.*.quantity_label' => ['nullable', 'string', 'max:60'],
            'sections.*.items.*.unit_price_label' => ['nullable', 'string', 'max:60'],
            'sections.*.items.*.total_ghs' => ['nullable', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);

        if ($validated['budget_type'] === Budget::TYPE_EVENT && empty($validated['event_id'])) {
            return redirect()
                ->back()
                ->withErrors(['event_id' => 'Please select an Event when assigning an Event Budget.']);
        }

        DB::transaction(function () use ($budget, $validated, $request): void {
            $fallbackPesewas = ! empty($validated['allocated_ghs'])
                ? Money::fromMajorString($validated['allocated_ghs'], 'GHS')->pesewas
                : (int) $budget->allocated_pesewas;

            $budget->update([
                'title' => trim($validated['title']),
                'theme' => ! empty($validated['theme']) ? trim((string) $validated['theme']) : null,
                'budget_type' => $validated['budget_type'],
                'event_id' => $validated['budget_type'] === Budget::TYPE_EVENT ? (int) $validated['event_id'] : null,
                'allocated_pesewas' => $fallbackPesewas,
                'period_label' => ! empty($validated['period_label']) ? trim($validated['period_label']) : null,
                'status' => $validated['status'],
                'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            ]);

            if ($request->has('sections')) {
                $itemizedTotal = $this->syncBudgetSections($budget, $validated['sections'] ?? []);
                if ($itemizedTotal !== null) {
                    $budget->update(['allocated_pesewas' => $itemizedTotal]);
                }
            }
        });

        $budget->refresh();
        $redirectRoute = $request->input('redirect_to') === 'show'
            ? route('expenses.budgets.show', $budget)
            : route('expenses.index');

        return redirect()
            ->to($redirectRoute)
            ->with('status', "Updated budget \"{$budget->title}\" ({$budget->allocatedMoney()->format()}, {$budget->status}).");
    }

    /**
     * @param  array<int|string, mixed>  $sectionsInput
     */
    private function syncBudgetSections(Budget $budget, array $sectionsInput): ?int
    {
        $hasValidSection = false;
        foreach ($sectionsInput as $sec) {
            if (! empty(trim((string) ($sec['title'] ?? '')))) {
                $hasValidSection = true;
                break;
            }
        }

        if (! $hasValidSection) {
            return null;
        }

        $budget->sections()->delete();
        $grandTotal = 0;
        $secOrder = 0;

        foreach ($sectionsInput as $sec) {
            $secTitle = trim((string) ($sec['title'] ?? ''));
            if ($secTitle === '') {
                continue;
            }

            $section = BudgetSection::query()->create([
                'budget_id' => $budget->id,
                'title' => $secTitle,
                'sort_order' => $secOrder++,
            ]);

            $itemOrder = 0;
            foreach ((array) ($sec['items'] ?? []) as $item) {
                $itemName = trim((string) ($item['item_name'] ?? ''));
                if ($itemName === '') {
                    continue;
                }

                $totalStr = trim((string) ($item['total_ghs'] ?? '0'));
                $totalPesewas = $totalStr !== '' ? Money::fromMajorString($totalStr, 'GHS')->pesewas : 0;
                $grandTotal += $totalPesewas;

                BudgetItem::query()->create([
                    'budget_section_id' => $section->id,
                    'item_name' => $itemName,
                    'quantity_label' => ($q = trim((string) ($item['quantity_label'] ?? ''))) !== '' ? $q : null,
                    'unit_price_label' => ($u = trim((string) ($item['unit_price_label'] ?? ''))) !== '' ? $u : null,
                    'total_pesewas' => $totalPesewas,
                    'sort_order' => $itemOrder++,
                ]);
            }
        }

        return $grandTotal;
    }
}
