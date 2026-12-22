<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Secretariat\Models\SecretariatDocument;
use App\Modules\Secretariat\Services\SecretariatService;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class SecretariatController extends Controller
{
    public function __construct(
        private readonly SecretariatService $secretariatService,
    ) {}

    private function canManage(User $user): bool
    {
        return $user->hasAnyRole([
            PycRole::GeneralSecretary->value,
            PycRole::President->value,
            PycRole::SuperAdministrator->value,
        ]);
    }

    private function canViewDocument(User $user, SecretariatDocument $document): bool
    {
        if ($this->canManage($user)) {
            return true;
        }

        if ($document->status !== 'published') {
            return false;
        }

        return match ($document->target_audience) {
            'executives' => $user->isExecutiveOfficer(),
            'priests' => $user->isPriest(),
            'society' => $document->target_group_id !== null
                && ($user->memberAccount?->member?->groups()->where('member_groups.id', $document->target_group_id)->exists() ?? false),
            default => true,
        };
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $canManage = $this->canManage($user);
        $type = $request->string('type')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $query = SecretariatDocument::query()
            ->with(['creator', 'publisher', 'targetGroup'])
            ->latest('id');

        if (! $canManage) {
            $query->where('status', 'published');
        } elseif (in_array($status, ['draft', 'published'], true)) {
            $query->where('status', $status);
        }

        if (in_array($type, ['minutes', 'letter'], true)) {
            $query->where('doc_type', $type);
        }

        $documents = $query->get()->filter(fn (SecretariatDocument $doc): bool => $this->canViewDocument($user, $doc))->values();

        return view('portal.secretariat.index', [
            'documents' => $documents,
            'canManage' => $canManage,
            'typeFilter' => $type,
            'statusFilter' => $status,
            'letterhead' => $this->secretariatService->letterhead(),
        ]);
    }

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        $docType = $request->string('type')->toString() === 'letter' ? 'letter' : 'minutes';

        return view('portal.secretariat.editor', [
            'document' => null,
            'docType' => $docType,
            'groups' => MemberGroup::query()->orderBy('name')->get(),
            'letterhead' => $this->secretariatService->letterhead(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        $validated = $this->validateDocument($request);
        $doc = $this->secretariatService->saveDraft($validated, $user);

        if ($request->input('submit_action') === 'publish') {
            $notified = $this->secretariatService->publish($doc, $user);

            return redirect()
                ->route('secretariat.show', $doc)
                ->with('status', "{$doc->typeLabel()} [{$doc->reference}] published and sent to {$notified} recipient(s) via In-App & Email.");
        }

        return redirect()
            ->route('secretariat.edit', $doc)
            ->with('status', "{$doc->typeLabel()} [{$doc->reference}] saved as draft.");
    }

    public function show(Request $request, SecretariatDocument $document): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canViewDocument($user, $document), 403);

        $document->loadMissing(['creator', 'publisher', 'targetGroup']);

        return view('portal.secretariat.show', [
            'document' => $document,
            'canManage' => $this->canManage($user),
            'letterhead' => $this->secretariatService->letterhead(),
        ]);
    }

    public function edit(Request $request, SecretariatDocument $document): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        return view('portal.secretariat.editor', [
            'document' => $document,
            'docType' => $document->doc_type,
            'groups' => MemberGroup::query()->orderBy('name')->get(),
            'letterhead' => $this->secretariatService->letterhead(),
        ]);
    }

    public function update(Request $request, SecretariatDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        $validated = $this->validateDocument($request);
        $doc = $this->secretariatService->saveDraft($validated, $user, $document);

        if ($request->input('submit_action') === 'publish') {
            $notified = $this->secretariatService->publish($doc, $user);

            return redirect()
                ->route('secretariat.show', $doc)
                ->with('status', "{$doc->typeLabel()} [{$doc->reference}] published and sent to {$notified} recipient(s) via In-App & Email.");
        }

        return redirect()
            ->route('secretariat.edit', $doc)
            ->with('status', "Saved changes to {$doc->reference}.");
    }

    public function publish(Request $request, SecretariatDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        $notified = $this->secretariatService->publish($document, $user);

        return redirect()
            ->route('secretariat.show', $document)
            ->with('status', "{$document->typeLabel()} [{$document->reference}] published and delivered to {$notified} recipient(s) via In-App & Email.");
    }

    public function pdf(Request $request, SecretariatDocument $document): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canViewDocument($user, $document), 403);

        $bytes = $this->secretariatService->renderPdfBytes($document);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('inline') ? 'inline' : 'attachment') . "; filename=\"{$document->reference}.pdf\"",
        ]);
    }

    public function destroy(Request $request, SecretariatDocument $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        if ($document->status === 'published') {
            return back()->withErrors(['document' => 'Published minutes and official letters cannot be deleted for audit integrity.']);
        }

        $ref = $document->reference;
        $document->delete();

        return redirect()
            ->route('secretariat.index')
            ->with('status', "Draft {$ref} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDocument(Request $request): array
    {
        return $request->validate([
            'doc_type' => ['required', 'string', Rule::in(['minutes', 'letter'])],
            'title' => ['required', 'string', 'max:200'],
            'document_date' => ['nullable', 'date'],
            'venue' => ['nullable', 'string', 'max:180'],
            'attendees_summary' => ['nullable', 'string', 'max:1000'],
            'recipient_label' => ['nullable', 'string', 'max:180'],
            'body_html' => ['required', 'string', 'min:5'],
            'target_audience' => ['required', 'string', Rule::in(['all_members', 'executives', 'priests', 'society'])],
            'target_group_id' => ['nullable', 'required_if:target_audience,society', 'integer', 'exists:member_groups,id'],
        ]);
    }
}
