<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Application;
use App\Models\ApplicationLog;
use App\Models\CustomComment;
use App\Models\Vetting;
use App\Services\WorkflowService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class VettingController extends Controller
{
    /**
     * Display a listing of vetting tasks for the logged-in agency officer.
     */
    public function index()
    {
        $user = auth()->user();
        $agency = $this->getAgencyByRole($user->role);

        if (! $agency) {
            abort(403, 'Unauthorized vetting access.');
        }

        $userRoleVal = $user->role instanceof Role ? $user->role->value : (string) $user->role;

        // Ensure vetting rows exist for applications routed directly to this agency via dynamic workflow
        $assignedAppsQuery = Application::whereNotIn('status', ['draft', 'payment_pending', 'waiting_for_license_fee', 'approved', 'license_issued'])
            ->where('status', 'not like', 'rejected%')
            ->where(function ($q) use ($userRoleVal) {
                $q->where('current_actor_role', $userRoleVal)
                    ->orWhereHas('currentStep', function ($stepQuery) use ($userRoleVal) {
                        $stepQuery->where('role_key', $userRoleVal)
                            ->orWhereJsonContains('role_keys', $userRoleVal);
                    });
            });

        if ($user->district_id) {
            $assignedAppsQuery->where('district_id', $user->district_id);
        }

        foreach ($assignedAppsQuery->pluck('id') as $appId) {
            Vetting::firstOrCreate(
                ['application_id' => $appId, 'agency' => $agency],
                ['status' => 'pending']
            );
        }

        $query = Vetting::where('agency', $agency);

        if ($user->district_id) {
            $query->whereHas('application', function ($q) use ($user) {
                $q->where('district_id', $user->district_id);
            });
        }

        $vettings = $query->with(['application.user', 'application.district', 'application.upazila'])
            ->latest()
            ->get();

        return view('office.vetting_dashboard', compact('vettings', 'agency'));
    }

    /**
     * Show a single vetting detail/report form.
     */
    public function show(string $encryptedId)
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException $e) {
            abort(404);
        }

        $vetting = Vetting::findOrFail($id);
        $vetting->load(['application.user.district', 'application.district', 'application.logs']);

        // Custom comments for the current user or role (used in the remarks quick-fill dropdown)
        $userRole = auth()->user()->role;
        $roleVal = $userRole instanceof Role ? $userRole->value : $userRole;

        $customComments = CustomComment::where(function ($q) use ($roleVal) {
            $q->where('user_id', auth()->id())
                ->orWhere('role_id', $roleVal);
        })->latest()->get();

        return view('office.vetting_show', compact('vetting', 'customComments'));
    }

    /**
     * Submit a vetting report.
     */
    public function submit(Request $request, string $encryptedId)
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException $e) {
            abort(404);
        }

        $vetting = Vetting::findOrFail($id);

        $user = auth()->user();
        $agency = $this->getAgencyByRole($user->role);

        if (! $agency || $vetting->agency !== $agency) {
            abort(403, 'Unauthorized vetting access.');
        }

        $request->validate([
            'status' => ['required', 'string', 'in:cleared,flagged'],
            'remarks' => ['required', 'string'],
        ]);

        // Update vetting record
        $vetting->update([
            'status' => $request->status,
            'remarks' => $request->remarks,
            'vetted_by' => $user->id,
            'vetted_at' => now(),
            'report_file' => 'reports/'.$vetting->id.'_clearance.pdf', // Mock uploaded report file
        ]);

        $application = $vetting->application;
        $previousStatus = $application->status;
        $userRoleVal = $user->role instanceof Role ? $user->role->value : (string) $user->role;

        // Log the agency vetting action
        ApplicationLog::create([
            'application_id' => $application->id,
            'action' => 'vetted_by_'.$vetting->agency,
            'from_status' => $previousStatus,
            'to_status' => $previousStatus,
            'actor_id' => $user->id,
            'remarks' => strtoupper($vetting->agency).' vetting completed: '.ucfirst($request->status).'. Remarks: '.$request->remarks,
        ]);

        // Do not regress applications that have already moved beyond vetting or been finalized
        if (in_array($previousStatus, ['referred_moha', 'moha_processing', 'pending_screening', 'screened', 'waiting_for_license_fee', 'approved', 'license_issued'], true)
            || str_starts_with((string) $previousStatus, 'rejected')) {
            return redirect()->route('vetting.dashboard')->with('success', 'Security clearance report submitted successfully.');
        }

        $workflowService = app(WorkflowService::class);
        $currentStep = $application->workflow_type_id ? $workflowService->getCurrentStep($application) : null;
        $isDynamicVettingStep = $currentStep
            && $application->current_actor_role !== Role::DcJmBranch->value
            && in_array($userRoleVal, $currentStep->getAllRoleKeys(), true);

        // Case 1: Application is currently on a dynamic workflow step assigned to this vetting agency
        if ($isDynamicVettingStep) {
            if ($request->status === 'flagged') {
                $application->update([
                    'status' => 'vetted_flagged',
                    'current_actor_role' => Role::DcJmBranch->value,
                    'step_approvals' => [],
                ]);

                ApplicationLog::create([
                    'application_id' => $application->id,
                    'action' => 'vetting_completed',
                    'from_status' => $previousStatus,
                    'to_status' => 'vetted_flagged',
                    'actor_id' => $user->id,
                    'remarks' => strtoupper($vetting->agency).' flagged the application. Routed to JM Branch for review.',
                ]);

                return redirect()->route('vetting.dashboard')->with('success', 'Security clearance report submitted. Application flagged and routed to JM Branch for review.');
            }

            $result = $workflowService->processAction($application, $user, 'approve', $request->remarks);

            return redirect()->route('vetting.dashboard')->with('success', $result['message'] ?? 'Security clearance report submitted successfully.');
        }

        // Record in application step_approvals for workflow tracking
        $approvals = $application->step_approvals ?? [];
        $approvals[$userRoleVal] = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'role' => $userRoleVal,
            'action' => $request->status,
            'remarks' => $request->remarks,
            'acted_at' => now()->toIso8601String(),
        ];
        $application->update(['step_approvals' => $approvals]);

        // Case 2: Parallel vetting dispatched to agencies (e.g. via JM Branch)
        $totalVettings = $application->vettings()->count();
        $completedVettings = $application->vettings()->whereIn('status', ['cleared', 'flagged'])->count();

        if ($totalVettings > 0 && $totalVettings === $completedVettings) {
            $hasFlags = $application->vettings()->where('status', 'flagged')->exists();

            // When all agencies clear a workflow-driven application, transfer to the next configured step (e.g. MoHA Desk)
            if (! $hasFlags && $application->workflow_type_id) {
                $nextStep = $workflowService->resolveNextStepAfterVetting($application);

                if ($nextStep) {
                    $nextStatus = $workflowService->resolveStatusForStep($nextStep);
                    $nextRole = $nextStep->primaryRoleKey();

                    $application->update([
                        'current_step_id' => $nextStep->id,
                        'current_actor_role' => $nextRole,
                        'status' => $nextStatus,
                        'step_approvals' => [],
                    ]);

                    ApplicationLog::create([
                        'application_id' => $application->id,
                        'action' => 'vetting_completed',
                        'from_status' => $previousStatus,
                        'to_status' => $nextStatus,
                        'actor_id' => $user->id,
                        'remarks' => 'All agency security clearances received. Application transferred to '.$nextStep->step_name.' ('.$nextStep->role_name.').',
                    ]);

                    return redirect()->route('vetting.dashboard')->with('success', 'Security clearance report submitted successfully. All clearances received — application transferred to '.$nextStep->step_name.'.');
                }
            }

            // Legacy fallback (or flagged cases): route back to JM Branch for review
            $nextStatus = $hasFlags ? 'vetted_flagged' : 'vetted_cleared';

            $application->update([
                'status' => $nextStatus,
                'current_actor_role' => Role::DcJmBranch->value,
            ]);

            ApplicationLog::create([
                'application_id' => $application->id,
                'action' => 'vetting_completed',
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'actor_id' => null,
                'remarks' => 'All agency security clearances received. Application sent to JM Branch for final review.',
            ]);

            return redirect()->route('vetting.dashboard')->with('success', 'Security clearance report submitted successfully.');
        }

        $pendingAgencies = $application->vettings()
            ->where('status', 'pending')
            ->pluck('agency')
            ->map(fn (string $pendingAgency): string => strtoupper($pendingAgency))
            ->implode(', ');

        $flashMessage = $pendingAgencies !== ''
            ? "Security clearance report submitted successfully. Awaiting remaining clearance(s) from: {$pendingAgencies}."
            : 'Security clearance report submitted successfully.';

        return redirect()->route('vetting.dashboard')->with('success', $flashMessage);
    }

    /**
     * Map user role to agency code.
     */
    protected function getAgencyByRole($role): ?string
    {
        $roleValue = $role instanceof Role ? $role->value : $role;

        return match ($roleValue) {
            Role::PoliceOfficer->value => 'police',
            Role::SpecialBranch->value => 'sb',
            Role::NsiOfficer->value => 'nsi',
            Role::DgfiOfficer->value => 'dgfi',
            default => null,
        };
    }
}
