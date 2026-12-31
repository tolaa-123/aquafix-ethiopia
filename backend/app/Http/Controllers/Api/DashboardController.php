<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WaterPoint;
use App\Models\BreakdownReport;
use App\Services\ContactVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'workspace' => match ($user->role) {
                'administrator' => 'Platform administration',
                'supervisor' => 'Operations supervision',
                'technician' => 'My repair assignments',
                'supplier' => 'Spare-parts workspace',
                default => 'Community water services',
            },
        ]);
    }


    public function adminOverview()
    {
        $recentReports = BreakdownReport::query()
            ->with(['waterPoint:id,name,woreda', 'reporter:id,name'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (BreakdownReport $report) => [
                'id' => $report->id,
                'code' => $report->report_code,
                'water_point' => $report->waterPoint?->name,
                'woreda' => $report->waterPoint?->woreda,
                'issue_type' => $report->issue_type,
                'priority' => $report->priority,
                'status' => $report->status,
                'reported_by' => $report->reporter?->name,
                'created_at' => $report->created_at,
            ]);

        return response()->json([
            'metrics' => [
                'users' => User::count(),
                'active_users' => User::where('is_active', true)->count(),
                'water_points' => WaterPoint::count(),
                'open_reports' => BreakdownReport::whereNotIn('status', ['resolved', 'rejected'])->count(),
            ],
            'recent_reports' => $recentReports,
        ]);
    }

    public function users(Request $request)
    {
        $query = User::query()
            ->select('id', 'name', 'email', 'phone', 'role', 'is_active', 'email_verified_at', 'phone_verified_at', 'created_at')
            ->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->string('search'));
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('status')) {
            $status = (string) $request->string('status');
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'pending') {
                $query->where('is_active', false)
                    ->whereNull('email_verified_at')
                    ->whereNull('phone_verified_at');
            } elseif ($status === 'suspended') {
                $query->where('is_active', false)
                    ->where(function ($builder) {
                        $builder->whereNotNull('email_verified_at')
                            ->orWhereNotNull('phone_verified_at');
                    });
            }
        }

        return response()->json(['users' => $query->paginate(25)->withQueryString()]);
    }

    public function storeUser(Request $request, ContactVerificationService $verification)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25', 'unique:users,phone'],
            'role' => ['required', 'in:administrator,supervisor,technician,supplier,community'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Str::random(48),
            'must_set_password' => true,
            'role' => $data['role'],
            'is_active' => false,
        ]);

        try {
            $verification->send($user);
        } catch (\Throwable $exception) {
            $user->delete();
            throw $exception;
        }

        return response()->json([
            'message' => 'Invitation created. The user must verify their email and set a password before signing in.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'is_active' => $user->is_active,
            ],
        ], 201);
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:25', 'unique:users,phone,' . $user->id],
            'role' => ['sometimes', 'required', 'in:administrator,supervisor,technician,supplier,community'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);

        if ($user->is($request->user()) && (
            (array_key_exists('role', $data) && $data['role'] !== 'administrator') ||
            (array_key_exists('is_active', $data) && $data['is_active'] === false)
        )) {
            throw ValidationException::withMessages([
                'user' => 'You cannot remove your own administrator role or suspend your own account.',
            ]);
        }

        if (($data['is_active'] ?? false) === true && !$user->hasVerifiedContact()) {
            throw ValidationException::withMessages([
                'is_active' => 'This account cannot be activated until its registered contact method is verified.',
            ]);
        }

        DB::transaction(function () use ($user, $data) {
            $willStopBeingActiveAdmin = $user->role === 'administrator'
                && $user->is_active
                && (
                    (array_key_exists('role', $data) && $data['role'] !== 'administrator') ||
                    (array_key_exists('is_active', $data) && $data['is_active'] === false)
                );

            if ($willStopBeingActiveAdmin) {
                $activeAdmins = User::query()
                    ->where('role', 'administrator')
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdmins <= 1) {
                    throw ValidationException::withMessages([
                        'user' => 'The last active administrator cannot be demoted or suspended.',
                    ]);
                }
            }

            $user->fill($data)->save();
        });

        return response()->json([
            'message' => 'User account updated.',
            'user' => $user->fresh()->only([
                'id', 'name', 'email', 'phone', 'role', 'is_active', 'created_at',
            ]),
        ]);
    }
}
