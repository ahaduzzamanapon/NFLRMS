<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Application;
use App\Models\ApplicationLog;
use App\Models\District;
use App\Models\License;
use App\Models\Setting;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class ApplicationController extends Controller
{
    /**
     * Display a listing of the applicant's applications.
     */
    public function index()
    {
        $user = auth()->user();
        PaymentController::syncUserPendingPayments($user);
        $applications = $user->applications()->latest()->get();
        $licenses = $user->licenses()->latest()->get();

        return view('citizen.dashboard', compact('applications', 'licenses'));
    }

    /**
     * Display a listing of applicant's applications for tracking.
     */
    public function tracking()
    {
        $user = auth()->user();
        PaymentController::syncUserPendingPayments($user);

        $applications = $user->applications()
            ->with(['district', 'upazila', 'logs.actor', 'currentStep.workflowType', 'workflowType.steps'])
            ->latest()
            ->get();

        return view('citizen.tracking', compact('applications'));
    }

    /**
     * Show the form for creating a new application.
     */
    public function create()
    {
        $user = auth()->user();
        $districts = District::orderBy('name')->get();
        $dealers = User::where('role', Role::DealerApplicant->value)->get();
        $fees = Setting::getFees();

        return view('citizen.apply', compact('user', 'districts', 'dealers', 'fees'));
    }

    public function store(Request $request)
    {
        $isDealer = auth()->user()->role === Role::DealerApplicant || $request->input('type') === 'new_dealing_license';

        if ($isDealer) {
            $request->validate([
                'firm_name' => ['required', 'string', 'max:255'],
                'trade_license' => ['required', 'string', 'max:255'],
                'business_address' => ['required', 'string'],
                'district_id' => ['required', 'integer', 'exists:districts,id'],
                'license_class' => ['required', 'string'],
                'nid' => ['required', 'string', 'min:10', 'max:17'],
                'mobile' => ['required', 'string'],
                'annual_income' => ['required', 'numeric', 'min:0'],
                'categories' => ['required', 'array', 'min:1'],
            ]);

            $appNumber = 'DEAL-'.strtoupper(Str::random(8)).'-'.date('Y');

            $application = Application::create([
                'application_number' => $appNumber,
                'user_id' => auth()->id(),
                'type' => 'new_dealing_license',
                'applicant_type' => 'dealer',
                'status' => 'payment_pending',
                'district_id' => $request->district_id,
                'upazila_id' => auth()->user()->upazila_id ?? Upazila::where('district_id', $request->district_id)->first()?->id,
                'applicant_details' => [
                    'nid' => $request->nid,
                    'firm_name' => $request->firm_name,
                    'trade_license' => $request->trade_license,
                    'business_address' => $request->business_address,
                    'license_class' => $request->license_class,
                    'mobile' => $request->mobile,
                    'annual_income' => $request->annual_income,
                ],
                'firearm_details' => [
                    'weapon_type' => 'Dealing License',
                    'categories' => $request->categories,
                ],
                'current_actor_role' => Role::DealerApplicant->value,
            ]);
        } else {
            $validBoresByWeapon = [
                'Pistol' => ['.32 Caliber', '.22 Caliber', '9mm'],
                'Revolver' => ['.32 Caliber', '.38 Caliber'],
                'Shotgun' => ['12 Bore', '12 Gauge'],
                'Rifle' => ['.22 Bore', '.30-06 Bore'],
            ];

            $request->validate([
                'nid' => ['required', 'string', 'min:10', 'max:17'],
                'dob' => ['required', 'date'],
                'father_name' => ['required', 'string', 'max:255'],
                'present_address' => ['required', 'string'],
                'permanent_address' => ['required', 'string'],
                'annual_income' => ['required', 'numeric', 'min:0'],
                'weapon_type' => ['required', 'string', 'in:Pistol,Revolver,Shotgun,Rifle'],
                'bore' => [
                    'required',
                    'string',
                    function (string $attribute, mixed $value, \Closure $fail) use ($request, $validBoresByWeapon): void {
                        $weapon = (string) $request->input('weapon_type');
                        if (isset($validBoresByWeapon[$weapon]) && ! in_array($value, $validBoresByWeapon[$weapon], true)) {
                            $fail(__('Selected bore/caliber is incompatible with the chosen weapon type.'));
                        }
                    },
                ],
                'purpose' => ['required', 'string', 'min:3', 'max:500'],
                'dealer_name' => ['nullable', 'string', 'max:255'],
                'dealer_id' => ['nullable', 'integer', 'exists:users,id'],
                'district_id' => ['required', 'integer', 'exists:districts,id'],
                'upazila_id' => ['required', 'integer', 'exists:upazilas,id'],
                'declare_no_duty_free_import' => ['required', 'accepted'],
                'declare_no_cancellation_history' => ['required', 'accepted'],
                'declare_no_other_license' => ['required', 'accepted'],
                'declare_no_criminal_history' => ['required', 'accepted'],
                'final_declaration' => ['required', 'accepted'],
                'nid_copy' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'tin_certificate' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'affidavit' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'birth_cert' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'edu_cert' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'tax_yr1' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'tax_yr2' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'tax_yr3' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'nationality_cert' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'photo' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ], [
                'purpose.required' => __('Please specify the purpose of your firearm license application.'),
                'nid_copy.required' => __('National ID copy is required.'),
                'tin_certificate.required' => __('TIN certificate is required.'),
                'affidavit.required' => __('Notarized affidavit is required.'),
                'final_declaration.accepted' => __('You must accept the final legal declaration before submitting.'),
            ]);

            $appNumber = 'FL-'.strtoupper(Str::random(8)).'-'.date('Y');

            $application = Application::create([
                'application_number' => $appNumber,
                'user_id' => auth()->id(),
                'dealer_id' => $request->input('dealer_id'),
                'type' => 'new',
                'applicant_type' => 'citizen',
                'status' => 'payment_pending',
                'district_id' => $request->district_id,
                'upazila_id' => $request->upazila_id,
                'applicant_details' => [
                    'nid' => $request->nid,
                    'dob' => $request->dob,
                    'father_name' => $request->father_name,
                    'present_address' => $request->present_address,
                    'permanent_address' => $request->permanent_address,
                    'annual_income' => $request->annual_income,
                ],
                'firearm_details' => [
                    'weapon_type' => $request->weapon_type,
                    'bore' => $request->bore,
                    'purpose' => $request->purpose,
                    'dealer_name' => $request->input('dealer_name') ?: 'M/S Metropolitan Arms Store',
                ],
                'current_actor_role' => Role::CitizenApplicant->value,
            ]);
        }

        $this->processApplicationDocuments($request, $application);

        // Create log entry
        ApplicationLog::create([
            'application_id' => $application->id,
            'action' => 'created',
            'from_status' => 'draft',
            'to_status' => 'payment_pending',
            'actor_id' => auth()->id(),
            'remarks' => 'Application created. Redirecting to payment checkout for platform service fee.',
        ]);

        return redirect()->route('payment.initiate', ['encryptedId' => Crypt::encryptString($application->id), 'type' => 'service_fee']);
    }

    /**
     * Helper to store uploaded application documents.
     */
    private function processApplicationDocuments(Request $request, Application $application): void
    {
        $documents = [];
        $docLabels = [
            'nid_copy' => 'National ID Copy',
            'tin_certificate' => 'TIN Certificate',
            'birth_cert' => 'Birth Certificate',
            'edu_cert' => 'Educational Certificate',
            'tax_yr1' => 'Income Tax Return (Year 1)',
            'tax_yr2' => 'Income Tax Return (Year 2)',
            'tax_yr3' => 'Income Tax Return (Year 3)',
            'affidavit' => 'Notarized Affidavit',
            'nationality_cert' => 'Nationality Certificate',
            'photo' => 'Passport Photograph',
            'firing_report' => 'Firing Range Report',
            'medical_cert' => 'Medical Fitness Certificate',
            'police_clearance' => 'Police Clearance Letter',
            'trade_cert' => 'Trade License Document',
            'bank_solvency' => 'Bank Solvency Certificate',
            'safe_photo' => 'Vault Photo',
        ];

        foreach ($request->allFiles() as $key => $file) {
            if ($file && $file->isValid()) {
                $path = $file->store('documents', 'public');
                $documents[$key] = [
                    'name' => $docLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)),
                    'path' => $path,
                    'file' => $file->getClientOriginalName(),
                    'size' => round($file->getSize() / 1024, 1).' KB',
                    'uploaded_at' => now()->toIso8601String(),
                ];
            }
        }

        if (! empty($documents)) {
            $application->update(['documents' => $documents]);
        }
    }

    /**
     * Display the specified application details.
     */
    /**
     * Display the specified application details.
     */
    public function show(string $encryptedId)
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException $e) {
            abort(404);
        }

        $application = Application::findOrFail($id);

        // Check if user is authorized to view this application
        $user = auth()->user();
        if ($user->role === Role::CitizenApplicant || $user->role === Role::DealerApplicant) {
            if ($application->user_id !== $user->id) {
                abort(403);
            }
        }

        PaymentController::syncUserPendingPayments($user);
        $application->refresh();

        return view('citizen.show', compact('application'));
    }

    /**
     * Show renewal apply form.
     */
    public function renewalForm(string $encryptedId)
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException $e) {
            abort(404);
        }

        $license = License::findOrFail($id);

        $user = auth()->user();
        if ($license->user_id !== $user->id) {
            abort(403);
        }

        $licenses = $user->licenses()->latest()->get();

        return view('citizen.apply_renewal', compact('license', 'user', 'licenses'));
    }

    /**
     * Submit renewal application.
     */
    public function storeRenewal(Request $request, string $encryptedId)
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException $e) {
            abort(404);
        }

        $license = License::findOrFail($id);

        $user = auth()->user();
        if ($license->user_id !== $user->id) {
            abort(403);
        }

        $request->validate([
            'selected_licence' => 'required|string',
            'firing_report_ack' => 'required|accepted',
            'medical_ack' => 'required|accepted',
            'police_ack' => 'required|accepted',
            'ammo_ledger' => 'required|string|max:255',
            'firing_report' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'medical_cert' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'police_clearance' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'payment_channel' => 'required|in:bkash,nagad,card',
            'declaration_ack' => 'required|accepted',
        ], [
            'firing_report_ack.accepted' => 'Please confirm the firing-range annual report checklist item.',
            'medical_ack.accepted' => 'Please confirm the medical fitness declaration.',
            'police_ack.accepted' => 'Please confirm the police clearance checklist item.',
            'firing_report.required' => 'Firing-range annual report is mandatory.',
            'police_clearance.required' => 'Local police station clearance letter is mandatory.',
            'declaration_ack.accepted' => 'Please confirm the declaration before submitting.',
        ]);

        $appNumber = 'RL-'.strtoupper(Str::random(8)).'-'.date('Y');

        $application = Application::create([
            'application_number' => $appNumber,
            'user_id' => $user->id,
            'type' => 'renewal',
            'applicant_type' => $user->role === Role::DealerApplicant ? 'dealer' : 'citizen',
            'status' => 'payment_pending',
            'district_id' => $user->district_id,
            'upazila_id' => $user->upazila_id,
            'applicant_details' => [
                'license_id' => $license->id,
                'license_number' => $license->license_number,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'firearm_details' => $license->firearm_details,
            'current_actor_role' => $user->role === Role::DealerApplicant ? Role::DealerApplicant->value : Role::CitizenApplicant->value,
        ]);

        $this->processApplicationDocuments($request, $application);

        ApplicationLog::create([
            'application_id' => $application->id,
            'action' => 'created',
            'from_status' => 'draft',
            'to_status' => 'payment_pending',
            'actor_id' => $user->id,
            'remarks' => 'Renewal application created. Redirecting to payment checkout for platform service fee.',
        ]);

        return redirect()->route('payment.initiate', ['encryptedId' => Crypt::encryptString($application->id), 'type' => 'service_fee']);
    }

    /**
     * Handle general renewal redirect from the sidebar link.
     */
    public function renewalGeneral()
    {
        $user = auth()->user();
        $license = $user->licenses()->first();
        if ($license) {
            return redirect()->route('citizen.renew', Crypt::encryptString($license->id));
        }
        $route = auth()->user()->role === Role::DealerApplicant ? 'dealer.dashboard' : 'citizen.dashboard';

        return redirect()->route($route)->with('error', 'You do not have any active licenses to renew.');
    }

    /**
     * Download or view statutory document file.
     */
    public function downloadDocument(Request $request)
    {
        $key = $request->query('key');
        $title = $request->query('title', 'Statutory Document');
        $appNo = $request->query('app', 'NFLRMS-DOC');
        $isInline = $request->boolean('inline') || $request->query('view') === '1';

        $application = Application::where('application_number', $appNo)->first();

        if ($application && is_array($application->documents) && ! empty($application->documents)) {
            $userDocs = $application->documents;
            $matchedDocData = null;

            // 1. Direct key match
            if ($key && isset($userDocs[$key])) {
                $matchedDocData = $userDocs[$key];
            }

            // 2. Alias group match
            if (! $matchedDocData) {
                $aliasGroups = [
                    'nid' => ['nid', 'nid_copy', 'nid_card', 'national_id', 'identity'],
                    'tin' => ['tin', 'tin_certificate', 'tax_yr1', 'tax_yr2', 'tax_yr3', 'tax_return', 'income_tax'],
                    'birth' => ['birth_cert', 'birth_certificate', 'birth'],
                    'edu' => ['edu_cert', 'edu', 'educational_cert', 'education'],
                    'affidavit' => ['affidavit', 'affidavit_copy', 'notarized'],
                    'nationality' => ['nationality_cert', 'nationality', 'citizenship'],
                    'photo' => ['photo', 'passport_photo', 'profile_photo', 'photograph'],
                    'firing' => ['firing_report', 'firing_cert', 'range'],
                    'medical' => ['medical', 'medical_cert', 'fitness_cert', 'doctor', 'health'],
                    'police' => ['police_clearance', 'police', 'clearance'],
                    'bank' => ['bank', 'bank_solvency', 'statement', 'bank_statement'],
                    'safe' => ['safe', 'safe_photo', 'vault'],
                    'trade' => ['trade', 'trade_cert', 'trade_license', 'business', 'trade_license_doc'],
                    'premises' => ['premises_photo', 'premises'],
                ];

                $searchTerms = array_filter(explode(' ', strtolower(preg_replace('/[^a-z0-9_\s]/i', ' ', ($key ?: '').' '.$title))));

                foreach ($aliasGroups as $group => $aliases) {
                    $hasGroupMatch = false;
                    foreach ($searchTerms as $term) {
                        if (in_array($term, $aliases) || Str::contains($term, $group)) {
                            $hasGroupMatch = true;
                            break;
                        }
                    }

                    if ($hasGroupMatch) {
                        foreach ($userDocs as $dKey => $dData) {
                            if (in_array(strtolower($dKey), $aliases) || Str::contains(strtolower($dKey), $group)) {
                                $matchedDocData = $dData;
                                break 2;
                            }
                        }
                    }
                }
            }

            // 3. Keyword / partial substring match
            if (! $matchedDocData) {
                $searchStr = strtolower(($key ?: '').' '.$title);
                foreach ($userDocs as $dKey => $dData) {
                    $dName = strtolower(is_array($dData) ? ($dData['name'] ?? '') : '');
                    $dKeyLower = strtolower($dKey);

                    if (Str::contains($searchStr, $dKeyLower) || Str::contains($dKeyLower, strtolower($key ?: 'xyz_never')) ||
                        ($dName && (Str::contains($searchStr, $dName) || Str::contains($dName, strtolower($title))))) {
                        $matchedDocData = $dData;
                        break;
                    }
                }
            }

            // 4. Fallback: if only 1 uploaded doc exists, return it
            if (! $matchedDocData && count($userDocs) === 1) {
                $matchedDocData = reset($userDocs);
            }

            // Serve matched document if found on storage disk
            if ($matchedDocData) {
                $docPath = is_array($matchedDocData) ? ($matchedDocData['path'] ?? $matchedDocData['file'] ?? '') : (is_string($matchedDocData) ? $matchedDocData : '');
                $fullPath = storage_path('app/public/'.$docPath);

                if (! empty($docPath) && file_exists($fullPath)) {
                    $downloadFileName = is_array($matchedDocData) ? ($matchedDocData['file'] ?? basename($fullPath)) : basename($fullPath);
                    $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

                    if ($isInline) {
                        return response()->file($fullPath, [
                            'Content-Type' => $mimeType,
                            'Content-Disposition' => 'inline; filename="'.$downloadFileName.'"',
                        ]);
                    }

                    return response()->download($fullPath, $downloadFileName);
                }
            }
        }

        // If no uploaded file exists on disk, return 404 Not Found
        abort(404, 'File Not Found: No document file was uploaded by the applicant for '.$title.'.');
    }

    /**
     * Download official digital license certificate view.
     */
    public function downloadLicense(string $encryptedId)
    {
        try {
            $id = Crypt::decryptString($encryptedId);
            $license = License::with(['user', 'application.district'])->findOrFail($id);
        } catch (\Exception $e) {
            abort(404, 'License certificate not found.');
        }

        return view('license_pdf', compact('license'));
    }
}
