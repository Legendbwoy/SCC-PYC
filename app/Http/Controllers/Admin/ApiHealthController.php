<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Services\NotificationGatewayConfigService;
use App\Support\Security\PycPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiHealthController extends Controller
{
    public function __construct(
        private readonly NotificationGatewayConfigService $gatewayConfigService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can(PycPermission::SettingsManage->value) || $user->can(PycPermission::NotificationsManageProviders->value)),
            403
        );

        return view('admin.api-health.index', [
            'gatewayConfig' => $this->gatewayConfigService->currentConfig(),
        ]);
    }

    public function check(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can(PycPermission::SettingsManage->value) || $user->can(PycPermission::NotificationsManageProviders->value)),
            403
        );

        $key = $request->input('key');
        $onlyKey = is_string($key) && $key !== '' ? $key : null;

        return response()->json([
            'ok' => true,
            'checked_at' => now()->timezone('Africa/Accra')->format('d M Y, H:i:s'),
            'checks' => $this->gatewayConfigService->checkHealth($onlyKey),
        ]);
    }
}
