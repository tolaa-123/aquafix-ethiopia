<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WaterPoint;
use App\Models\BreakdownReport;
use App\Models\SparePart;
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
        $reports = BreakdownReport::query();
        $points = WaterPoint::query();
        if ($user->role === 'supervisor') {
            $organization = $user->organization;
            if (!$organization || !$organization->is_active || !$organization->woreda) {
                $reports->whereRaw('1 = 0');
                $points->whereRaw('1 = 0');
            } else {
                $reports->whereHas('waterPoint', fn ($query) => $query->where('woreda', $organization->woreda)->when($organization->region, fn ($point) => $point->where('region', $organization->region))->when($organization->zone, fn ($point) => $point->where('zone', $organization->zone)));
                $points->where('woreda', $organization->woreda)->when($organization->region, fn ($point) => $point->where('region', $organization->region))->when($organization->zone, fn ($point) => $point->where('zone', $organization->zone));
            }
        }
        if ($user->role === 'community') {
            $reports->where('reported_by', $user->id);
            $points->where('created_by', $user->id);
        } elseif ($user->role === 'technician') {
            $reports->where('assigned_to', $user->id);
        }
        $recentReports = (clone $reports)->with('waterPoint:id,name,woreda')->latest()->limit(8)->get()
            ->map(fn (BreakdownReport $report) => [
                'id' => $report->id, 'code' => $report->report_code,
                'water_point' => $report->waterPoint?->name, 'woreda' => $report->waterPoint?->woreda,
                'issue_type' => $report->issue_type, 'priority' => $report->priority,
                'status' => $report->status, 'created_at' => $report->created_at,
            ]);
        if ($user->role === 'supplier') {
            $parts = SparePart::query()->where('supplier_id', $user->id);
            $metrics = [
                ['Catalogue items', (clone $parts)->count(), 'Your published spare parts'],
                ['Low-stock items', (clone $parts)->whereColumn('stock_quantity', '<=', 'reorder_level')->count(), 'Items at or below reorder level'],
                ['Units in stock', (clone $parts)->sum('stock_quantity'), 'Total units across your catalogue'],
                ['Active listings', (clone $parts)->where('is_active', true)->count(), 'Visible catalogue listings'],
            ];
        } elseif ($user->role === 'technician') {
            $metrics = [
                ['Assigned repairs', (clone $reports)->whereIn('status', ['assigned', 'in_progress'])->count(), 'Jobs assigned to your account'],
                ['Awaiting start', (clone $reports)->where('status', 'assigned')->count(), 'Assignments not yet started'],
                ['In progress', (clone $reports)->where('status', 'in_progress')->count(), 'Repairs currently underway'],
                ['Resolved', (clone $reports)->where('status', 'resolved')->count(), 'Your resolved repair reports'],
            ];
        } elseif ($user->role === 'community') {
            $metrics = [
                ['My water points', (clone $points)->count(), 'Water points registered by you'],
                ['Open requests', (clone $reports)->whereNotIn('status', ['resolved', 'rejected'])->count(), 'Reports awaiting completion'],
                ['Under repair', (clone $reports)->where('status', 'in_progress')->count(), 'Repairs currently underway'],
                ['Resolved requests', (clone $reports)->where('status', 'resolved')->count(), 'Completed service reports'],
            ];
        } else {
            $metrics = [
                ['Reports to review', (clone $reports)->whereIn('status', ['submitted', 'under_review'])->count(), 'Reports awaiting validation'],
                ['Assigned repairs', (clone $reports)->whereIn('status', ['assigned', 'in_progress'])->count(), 'Breakdown reports assigned or underway'],
                ['Technicians available', User::where('role', 'technician')->where('is_active', true)->where('is_available', true)->when($user->role === 'supervisor', fn ($query) => $query->where('organization_id', $user->organization_id))->count(), 'Active technician accounts'],
                ['Resolved reports', (clone $reports)->where('status', 'resolved')->count(), 'Reports marked resolved'],
            ];
        }
        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
            'workspace' => match ($user->role) {
                'administrator' => 'Platform administration', 'supervisor' => 'Operations supervision',
                'technician' => 'My repair assignments', 'supplier' => 'Spare-parts workspace',
                default => 'Community water services',
            },
            'metrics' => $metrics, 'recent_reports' => $recentReports,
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

    public function adminReports(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $base = BreakdownReport::query();
        if (!empty($filters['from'])) $base->whereDate('created_at', '>=', $filters['from']);
        if (!empty($filters['to'])) $base->whereDate('created_at', '<=', $filters['to']);
        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "TO_CHAR(created_at, 'YYYY-MM')";

        return response()->json([
            'summary' => [
                'total_reports' => (clone $base)->count(),
                'open_reports' => (clone $base)->whereNotIn('status', ['resolved', 'rejected'])->count(),
                'resolved_reports' => (clone $base)->where('status', 'resolved')->count(),
                'rejected_reports' => (clone $base)->where('status', 'rejected')->count(),
            ],
            'status_breakdown' => (clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->orderBy('status')->get(),
            'issue_breakdown' => (clone $base)->selectRaw('issue_type, COUNT(*) as total')->groupBy('issue_type')->orderByDesc('total')->get(),
            'monthly_reports' => (clone $base)->selectRaw($monthExpression . ' as month, COUNT(*) as total')->groupBy('month')->orderBy('month')->limit(12)->get(),
            'recent_reports' => (clone $base)->with(['waterPoint:id,name,woreda', 'reporter:id,name'])->latest()->limit(100)->get()->map(fn (BreakdownReport $report) => [
                'code' => $report->report_code, 'water_point' => $report->waterPoint?->name,
                'woreda' => $report->waterPoint?->woreda, 'issue_type' => $report->issue_type,
                'priority' => $report->priority, 'status' => $report->status,
                'reported_by' => $report->reporter?->name, 'created_at' => $report->created_at,
            ]),
        ]);
    }

    public function users(Request $request)
    {
        $query = User::query()
            ->select('id', 'name', 'email', 'phone', 'role', 'organization_id', 'is_active', 'email_verified_at', 'phone_verified_at', 'created_at')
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
            'organization_id' => ['sometimes', 'nullable', 'exists:organizations,id'],
        ]);

        if ($user->is($request->user()) && (
            (array_key_exists('role', $data) && $data['role'] !== 'administrator') ||
            (array_key_exists('is_active', $data) && $data['is_active'] === false)
        )) {
            throw ValidationException::withMessages([
                'user' => 'You cannot remove your own administrator role or suspend your own account.',
            ]);
        }

        if (array_key_exists('organization_id', $data) && $data['organization_id'] !== null) {
            $organization = \App\Models\Organization::findOrFail($data['organization_id']);
            if (!in_array(($data['role'] ?? $user->role), ['supervisor', 'technician'], true) || $organization->type !== 'woreda_office' || !$organization->is_active || !$organization->woreda) {
                throw ValidationException::withMessages(['organization_id' => 'Assign an active Woreda Office only to a supervisor or technician account.']);
            }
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
                'id', 'name', 'email', 'phone', 'role', 'organization_id', 'is_active', 'created_at',
            ]),
        ]);
    }
    public function teamDirectory(Request $request)
    {
        $role = (string) $request->query('role', 'technician');
        abort_unless(in_array($role, ['technician', 'supplier'], true), 422);
        return response()->json([
            'users' => User::query()
                ->where('role', $role)
                ->where('is_active', true)
                ->when($request->user()->role === 'supervisor', function ($query) use ($request, $role) {
                    $organization = $request->user()->organization;
                    if (!$organization || !$organization->is_active || !$organization->woreda) {
                        $query->whereRaw('1 = 0');
                    } elseif ($role === 'technician') {
                        $query->where(function ($builder) use ($organization) {
                            $builder->where('organization_id', $organization->id)
                                ->orWhereHas('assignedReports.waterPoint', fn ($points) => $points->where('woreda', $organization->woreda));
                        });
                    }
                })
                ->select('id', 'name', 'email', 'phone', 'role', 'organization_id', 'is_available', 'created_at')
                ->orderBy('name')
                ->paginate(25),
        ]);
    }

    public function availability(Request $request)
    {
        abort_unless($request->user()->role === 'technician', 403);
        return response()->json(['is_available' => (bool) $request->user()->fresh()->is_available]);
    }

    public function updateAvailability(Request $request)
    {
        abort_unless($request->user()->role === 'technician', 403);
        $data = $request->validate(['is_available' => ['required', 'boolean']]);
        $request->user()->forceFill($data)->save();
        return response()->json([
            'message' => 'Availability updated.',
            'is_available' => (bool) $request->user()->fresh()->is_available,
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        return response()->json(['profile' => $user->only(['id', 'name', 'email', 'phone', 'role', 'is_active', 'created_at'])]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:25', 'unique:users,phone,' . $user->id],
        ]);
        $user->fill($data)->save();
        return response()->json([
            'message' => 'Profile updated.',
            'profile' => $user->fresh()->only(['id', 'name', 'email', 'phone', 'role', 'is_active', 'created_at']),
        ]);
    }

}
