<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PycApiToken;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiTokenController extends Controller
{
    public function store(Request $request, AuditLogger $auditLogger): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $plainTextToken = Str::random(64);
        $token = $request->user()->apiTokens()->create([
            'name' => trim($validated['name']),
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(90),
        ]);
        $auditLogger->log(
            event: 'security.api_token_created',
            category: 'security',
            description: "Created API token [{$token->name}] expiring {$token->expires_at->toDateString()}.",
            auditable: $token,
            actor: $request->user(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Store this token now. It will not be shown again.',
                'data' => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'token' => $plainTextToken,
                    'expires_at' => $token->expires_at->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()
            ->route('profile.security')
            ->with('new_api_token', $plainTextToken)
            ->with('status', "API token '{$token->name}' created. Copy it now — it will never be displayed again.");
    }

    public function destroy(Request $request, PycApiToken $token, AuditLogger $auditLogger): JsonResponse|RedirectResponse
    {
        abort_unless((int) $token->user_id === (int) $request->user()->id, 404);
        $token->forceFill(['revoked_at' => now()])->save();
        $auditLogger->log(
            event: 'security.api_token_revoked',
            category: 'security',
            description: "Revoked API token [{$token->name}].",
            auditable: $token,
            actor: $request->user(),
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'API token revoked.']);
        }

        return redirect()
            ->route('profile.security')
            ->with('status', "API token '{$token->name}' has been revoked.");
    }
}
