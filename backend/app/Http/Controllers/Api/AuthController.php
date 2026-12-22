<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Map each role to its authorized ERP modules & capabilities
     */
    public static function roleCapabilities(string $role): array
    {
        return match ($role) {
            'Admin' => [
                'modules' => ['dashboard', 'procurement', 'inventory', 'formulation', 'dispensing', 'quality', 'trace', 'sales_ai', 'vision_qc', 'rag_ai', 'admin'],
                'landing' => 'dashboard',
                'can_manage_users' => true,
                'can_view_audit' => true,
                'can_approve_lots' => true,
                'can_release_qa' => true,
                'can_launch_batch' => true,
                'can_dispense' => true,
                'can_procure' => true,
                'can_sell' => true,
            ],
            'Procurement Specialist' => [
                'modules' => ['dashboard', 'procurement', 'inventory', 'sales_ai', 'rag_ai'],
                'landing' => 'procurement',
                'can_procure' => true,
            ],
            'Warehouse Operator' => [
                'modules' => ['dashboard', 'procurement', 'inventory', 'trace', 'sales_ai', 'rag_ai'],
                'landing' => 'inventory',
                'can_receive' => true,
                'can_move_lots' => true,
                'can_dispatch' => true,
                'can_sell' => true,
            ],
            'R&D Chemist' => [
                'modules' => ['dashboard', 'inventory', 'formulation', 'sales_ai', 'rag_ai'],
                'landing' => 'formulation',
                'can_edit_formulas' => true,
                'can_launch_batch' => true,
            ],
            'Shopfloor Operator' => [
                'modules' => ['dashboard', 'dispensing', 'vision_qc', 'rag_ai'],
                'landing' => 'dispensing',
                'can_dispense' => true,
            ],
            'QC Lab Analyst' => [
                'modules' => ['dashboard', 'inventory', 'quality', 'vision_qc', 'rag_ai'],
                'landing' => 'quality',
                'can_approve_lots' => true,
                'can_update_qc' => true,
            ],
            'QA Manager' => [
                'modules' => ['dashboard', 'inventory', 'formulation', 'quality', 'trace', 'sales_ai', 'vision_qc', 'rag_ai', 'admin'],
                'landing' => 'quality',
                'can_view_audit' => true,
                'can_approve_lots' => true,
                'can_approve_formulas' => true,
                'can_release_qa' => true,
                'can_recall' => true,
            ],
            default => [
                'modules' => ['dashboard'],
                'landing' => 'dashboard',
            ],
        };
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'title' => $user->title,
            'initials' => $user->initials,
            'department' => $user->department,
            'is_active' => (bool)$user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'capabilities' => self::roleCapabilities($user->role),
        ];
    }

    /**
     * Authenticate factory user and issue Sanctum bearer token
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:4',
            'device_name' => 'nullable|string|max:80',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            AuditLogger::log(
                $request,
                'auth.login_failed',
                'user',
                $email,
                "Failed login attempt for {$email}",
                null,
                null,
                ['id' => null, 'name' => $email, 'role' => 'Guest']
            );

            return response()->json([
                'error' => 'Invalid email or password.',
                'error_ar' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'error' => 'Account is deactivated. Contact System Administrator.',
                'error_ar' => 'هذا الحساب موقوف حالياً. تواصل مع مدير النظام.',
            ], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        // Keep at most 5 active tokens per user to prevent token table bloat
        $oldTokenIds = $user->tokens()->orderByDesc('id')->skip(4)->take(100)->pluck('id');
        if ($oldTokenIds->isNotEmpty()) {
            $user->tokens()->whereIn('id', $oldTokenIds)->delete();
        }

        $deviceName = $validated['device_name'] ?? 'erp-web-session';
        $token = $user->createToken($deviceName, ['*'], now()->addHours(12))->plainTextToken;

        AuditLogger::log(
            $request,
            'auth.login',
            'user',
            (string)$user->id,
            "User {$user->name} ({$user->role}) signed in",
            null,
            ['role' => $user->role],
            ['id' => $user->id, 'name' => $user->name, 'role' => $user->role]
        );

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in_hours' => 12,
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * Current authenticated user profile & permissions
     */
    public function me(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->is_active) {
            return response()->json(['error' => 'Unauthorized or deactivated'], 401);
        }

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * Revoke current Sanctum token
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            AuditLogger::log(
                $request,
                'auth.logout',
                'user',
                (string)$user->id,
                "User {$user->name} signed out"
            );
            $user->currentAccessToken()?->delete();
        }

        return response()->json(['success' => true, 'message' => 'Signed out successfully.']);
    }

    /**
     * Change own password
     */
    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'error' => 'Current password is incorrect.',
                'error_ar' => 'كلمة المرور الحالية غير صحيحة.',
            ], 422);
        }

        $user->forceFill(['password' => $validated['new_password']])->save();
        AuditLogger::log($request, 'auth.password_changed', 'user', (string)$user->id, "Password updated for {$user->name}");

        return response()->json(['success' => true, 'message' => 'Password updated successfully.']);
    }

    /**
     * List all factory user accounts (Admin only)
     */
    public function listUsers()
    {
        $users = User::query()
            ->select('id', 'name', 'email', 'role', 'title', 'initials', 'department', 'is_active', 'last_login_at', 'created_at')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return response()->json([
            'users' => $users,
            'roles' => User::ROLES,
        ]);
    }

    /**
     * Create a new factory user (Admin only)
     */
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(User::ROLES)],
            'title' => 'nullable|string|max:120',
            'department' => 'nullable|string|max:80',
        ]);

        $parts = preg_split('/\s+/', trim($validated['name']));
        $initials = strtoupper(substr($parts[0] ?? 'B', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'F'), 0, 1));

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'title' => $validated['title'] ?? $validated['role'],
            'initials' => $initials,
            'department' => $validated['department'] ?? 'Operations',
            'is_active' => true,
        ]);

        AuditLogger::log(
            $request,
            'admin.user_created',
            'user',
            (string)$user->id,
            "Created user {$user->name} ({$user->role})",
            null,
            ['email' => $user->email, 'role' => $user->role]
        );

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
        ], 201);
    }

    /**
     * Update user role or active status (Admin only)
     */
    public function updateUser(Request $request, int $id)
    {
        $target = User::find($id);
        if (!$target) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $validated = $request->validate([
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'is_active' => 'sometimes|boolean',
            'title' => 'nullable|string|max:120',
            'department' => 'nullable|string|max:80',
        ]);

        if ($target->id === $request->user()->id && isset($validated['is_active']) && !$validated['is_active']) {
            return response()->json([
                'error' => 'You cannot deactivate your own admin account.',
                'error_ar' => 'لا يمكنك إيقاف حسابك الحالي.',
            ], 422);
        }

        $old = ['role' => $target->role, 'is_active' => $target->is_active, 'title' => $target->title];
        $target->fill($validated)->save();

        if (!$target->is_active) {
            $target->tokens()->delete();
        }

        AuditLogger::log(
            $request,
            'admin.user_updated',
            'user',
            (string)$target->id,
            "Updated user {$target->name}",
            $old,
            ['role' => $target->role, 'is_active' => $target->is_active, 'title' => $target->title]
        );

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($target),
        ]);
    }

    /**
     * Query immutable 21 CFR Part 11 audit trail (Admin & QA Manager)
     */
    public function auditLogs(Request $request)
    {
        $limit = min(100, max(10, (int)$request->query('limit', 50)));
        $action = trim((string)$request->query('action', ''));
        $entityType = trim((string)$request->query('entity_type', ''));
        $search = trim((string)$request->query('q', ''));

        $query = DB::table('audit_logs')->orderByDesc('id');

        if ($action !== '') {
            $query->where('action', $action);
        }
        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('summary', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('entity_id', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate($limit);

        return response()->json($logs);
    }
}
