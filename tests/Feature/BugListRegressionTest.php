<?php

use App\Enums\Role;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Application;
use App\Models\ApplicationLog;
use App\Models\District;
use App\Models\License;
use App\Models\Setting;
use App\Models\Upazila;
use App\Models\User;
use App\Models\Vetting;
use App\Models\WorkflowType;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
});

test('registration rejects invalid english name, non-bengali name_bn, and duplicate phone', function () {
    $existing = User::where('role', Role::CitizenApplicant)->first();
    $district = District::first();
    $upazila = Upazila::where('district_id', $district->id)->first();

    $response = $this->from(route('register'))->post(route('register'), [
        'name' => '12345!@#',
        'name_bn' => 'English Only',
        'email' => 'unique-test@example.com',
        'phone' => $existing->phone,
        'nid' => '1234567890',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role' => 'citizen_applicant',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
    ]);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors(['name', 'name_bn', 'phone']);
});

test('deactivated user cannot authenticate via login', function () {
    $user = User::where('role', Role::CitizenApplicant)->first();
    $user->update(['is_active' => false]);

    $response = $this->from(route('login'))->post(route('login'), [
        'phone' => $user->phone,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['auth', 'phone']);
    $this->assertGuest();
});

test('strict csrf middleware does not bypass token validation for same-origin requests', function () {
    $middleware = new class(app(), app('encrypter')) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    };

    $session = app('session.store');
    $session->start();

    $request = Request::create('/profile', 'POST', ['_token' => 'tampered-token']);
    $request->headers->set('Sec-Fetch-Site', 'same-origin');
    $request->setLaravelSession($session);

    expect(fn () => $middleware->handle($request, fn () => response('ok')))
        ->toThrow(TokenMismatchException::class);
});

test('citizen application server validation blocks missing documents, unchecked declarations, incompatible bore, and missing purpose', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->first();
    $district = District::first();
    $upazila = Upazila::where('district_id', $district->id)->first();

    $response = $this->actingAs($citizen)
        ->from(route('citizen.apply'))
        ->post(route('citizen.apply'), [
            'nid' => '1991234567890',
            'dob' => '1990-01-01',
            'father_name' => 'Father Name',
            'present_address' => 'Dhaka',
            'permanent_address' => 'Bogura',
            'annual_income' => '1000000',
            'weapon_type' => 'Revolver',
            'bore' => '12 Bore',
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
        ]);

    $response->assertRedirect(route('citizen.apply'))
        ->assertSessionHasErrors([
            'bore',
            'purpose',
            'nid_copy',
            'tin_certificate',
            'affidavit',
            'final_declaration',
        ]);
});

test('citizen application rejects unsupported file types and oversized uploads on server', function () {
    Storage::fake('public');
    $citizen = User::where('role', Role::CitizenApplicant)->first();
    $district = District::first();
    $upazila = Upazila::where('district_id', $district->id)->first();

    $response = $this->actingAs($citizen)
        ->from(route('citizen.apply'))
        ->post(route('citizen.apply'), [
            'nid' => '1991234567890',
            'dob' => '1990-01-01',
            'father_name' => 'Father Name',
            'present_address' => 'Dhaka',
            'permanent_address' => 'Bogura',
            'annual_income' => '1000000',
            'weapon_type' => 'Shotgun',
            'bore' => '12 Bore',
            'purpose' => 'Self-defense',
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'declare_no_duty_free_import' => '1',
            'declare_no_cancellation_history' => '1',
            'declare_no_other_license' => '1',
            'declare_no_criminal_history' => '1',
            'final_declaration' => '1',
            'nid_copy' => UploadedFile::fake()->create('fake.txt', 10, 'text/plain'),
            'tin_certificate' => UploadedFile::fake()->create('oversized.pdf', 6000, 'application/pdf'),
            'affidavit' => UploadedFile::fake()->create('affidavit.pdf', 100, 'application/pdf'),
        ]);

    $response->assertRedirect(route('citizen.apply'))
        ->assertSessionHasErrors(['nid_copy', 'tin_certificate']);
});

test('profile rejects future dob, invalid tin, negative income, invalid names, and missing spouse when married', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->first();

    $this->actingAs($citizen)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'active_tab' => 'personal',
            'name' => '12345!@#',
            'name_bn' => 'English Only',
            'email' => $citizen->email,
            'dob' => '2099-01-01',
            'marital_status' => 'Married',
            'spouse_name' => '',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['name', 'name_bn', 'dob', 'spouse_name']);

    $this->actingAs($citizen)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'active_tab' => 'education',
            'annual_income' => -50000,
            'tin_number' => 'abc',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['annual_income', 'tin_number']);
});

test('acl matrix enforces Reports permission for senior secretary on route and sidebar', function () {
    $seniorSec = User::where('role', Role::SeniorSecretary)->first();

    Setting::set('acl_matrix', json_encode([
        'Reports' => [
            'system_admin' => 'approve',
            'senior_secretary' => 'none',
            'executive' => 'read',
        ],
    ]));

    $this->actingAs($seniorSec)
        ->get(route('admin.reports'))
        ->assertForbidden();

    $this->actingAs($seniorSec)
        ->get(route('senior_secretary.dashboard'))
        ->assertSuccessful()
        ->assertDontSee(route('admin.reports'));
});

test('admin reports export-all excel, export-all pdf, and R-10 pdf return downloadable files without 500 error', function () {
    $admin = User::where('role', Role::SystemAdmin)->first();

    $this->actingAs($admin)
        ->get(route('admin.reports.export_all', 'excel'))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $pdfAll = $this->actingAs($admin)
        ->get(route('admin.reports.export_all', 'pdf'))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($pdfAll->getContent())->toStartWith('%PDF-1.4');

    $pdfR10 = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['R-10', 'pdf']))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($pdfR10->getContent())->toStartWith('%PDF-1.4');
});

test('fee config rejects negative values and propagates updated fee_platform_new to citizen apply', function () {
    $admin = User::where('role', Role::SystemAdmin)->first();
    $citizen = User::where('role', Role::CitizenApplicant)->first();

    $this->actingAs($admin)
        ->from(route('admin.fee_config'))
        ->post(route('admin.fee_config.save'), [
            'fee_platform_new' => -500,
        ])
        ->assertRedirect(route('admin.fee_config'))
        ->assertSessionHasErrors(['fee_platform_new']);

    $this->actingAs($admin)
        ->post(route('admin.fee_config.save'), [
            'fee_platform_new' => 999,
            'active_tab' => 'citizen',
        ])
        ->assertRedirect();

    $this->actingAs($citizen)
        ->withSession(['locale' => 'en'])
        ->get(route('citizen.apply'))
        ->assertSuccessful()
        ->assertSee('999');
});

test('admin roles and acl include national screening committee and executive', function () {
    $admin = User::where('role', Role::SystemAdmin)->first();

    $this->actingAs($admin)
        ->get(route('admin.roles'))
        ->assertSuccessful()
        ->assertSee('National Screening Committee')
        ->assertSee('Executive');

    $this->actingAs($admin)
        ->get(route('admin.acl'))
        ->assertSuccessful()
        ->assertSee('National Screening Committee')
        ->assertSee('Executive');
});

test('admin user creation rejects noisy name, stores phone, and logs audit trail', function () {
    $admin = User::where('role', Role::SystemAdmin)->first();

    $this->actingAs($admin)
        ->from(route('admin.users'))
        ->post(route('admin.users.store'), [
            'name' => '12345!@#',
            'email' => 'badname@example.com',
            'password' => 'password123',
            'role' => 'moha_desk',
        ])
        ->assertRedirect(route('admin.users'))
        ->assertSessionHasErrors(['name']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Md. Kamal Uddin',
            'email' => 'kamal.uddin@example.com',
            'phone' => '01799887766',
            'password' => 'password123',
            'role' => 'moha_desk',
        ])
        ->assertRedirect(route('admin.users'));

    $this->assertDatabaseHas('users', [
        'email' => 'kamal.uddin@example.com',
        'phone' => '01799887766',
    ]);

    expect(ApplicationLog::where('action', 'admin_user_created')->exists())->toBeTrue();
});

test('dealer renew page cancel link routes to dealer dashboard', function () {
    $dealer = User::where('role', Role::DealerApplicant)->first();

    $this->actingAs($dealer)
        ->get(route('dealer.renew'))
        ->assertSuccessful()
        ->assertSee(route('dealer.dashboard'));
});

test('application tracking accurately reflects payment_pending and active workflow stages', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->first();
    $district = District::first();
    $upazila = Upazila::where('district_id', $district->id)->first();

    $pendingApp = Application::create([
        'application_number' => 'FL-TRACK-TEST-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'payment_pending',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'current_actor_role' => Role::CitizenApplicant->value,
        'firearm_details' => ['weapon_type' => 'Shotgun', 'bore' => '12 Bore', 'purpose' => 'Self-defense'],
    ]);

    expect($pendingApp->getStageLabel())->toBe(__('Payment Required (Service Fee)'));
    expect($pendingApp->fresh()->current_step_id)->toBeNull();

    $this->actingAs($citizen)
        ->get(route('citizen.show', Crypt::encryptString($pendingApp->id)))
        ->assertSuccessful()
        ->assertSee('FL-TRACK-TEST-2026');
});

test('workflow-driven application transfers from DGFI to MoHA Desk when all vetting agencies clear', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->first();
    $police = User::where('role', Role::PoliceOfficer)->first();
    $sb = User::where('role', Role::SpecialBranch)->first();
    $nsi = User::where('role', Role::NsiOfficer)->first();
    $dgfi = User::where('role', Role::DgfiOfficer)->first();
    $mohaDesk = User::where('role', Role::MohaDesk)->first();
    $district = District::where('name', 'Dhaka')->first();
    $upazila = Upazila::where('district_id', $district->id)->first();
    $workflow = WorkflowType::where('key', 'citizen_new')->firstOrFail();

    $app = Application::create([
        'application_number' => 'FL-DGFI-MOHA-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'pending_vetting',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'workflow_type_id' => $workflow->id,
        'current_actor_role' => Role::DcJmBranch->value,
        'firearm_details' => ['weapon_type' => 'Rifle', 'bore' => '.22 Bore', 'purpose' => 'Self-defense'],
    ]);

    $agencies = [
        'police' => $police,
        'sb' => $sb,
        'nsi' => $nsi,
        'dgfi' => $dgfi,
    ];

    foreach ($agencies as $agency => $officer) {
        Vetting::create([
            'application_id' => $app->id,
            'agency' => $agency,
            'status' => 'pending',
        ]);
    }

    foreach ($agencies as $agency => $officer) {
        $vetting = Vetting::where('application_id', $app->id)->where('agency', $agency)->firstOrFail();

        $this->actingAs($officer)
            ->post(route('vetting.submit', Crypt::encryptString($vetting->id)), [
                'status' => 'cleared',
                'remarks' => strtoupper($agency).' security clearance approved.',
            ])
            ->assertRedirect(route('vetting.dashboard'));
    }

    $mohaStep = $workflow->activeSteps()->where('role_key', Role::MohaDesk->value)->firstOrFail();

    $app->refresh();
    expect($app->status)->toBe('referred_moha');
    expect($app->current_actor_role)->toBe(Role::MohaDesk->value);
    expect($app->current_step_id)->toBe($mohaStep->id);

    $this->actingAs($mohaDesk)
        ->get(route('moha.dashboard'))
        ->assertSuccessful()
        ->assertSee('FL-DGFI-MOHA-2026');
});

test('dynamic workflow application assigned to DGFI step transfers directly to MoHA Desk upon clearance', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->first();
    $dgfi = User::where('role', Role::DgfiOfficer)->first();
    $mohaDesk = User::where('role', Role::MohaDesk)->first();
    $district = District::where('name', 'Dhaka')->first();
    $upazila = Upazila::where('district_id', $district->id)->first();
    $workflow = WorkflowType::where('key', 'citizen_new')->firstOrFail();
    $dgfiStep = $workflow->activeSteps()->where('role_key', Role::DgfiOfficer->value)->firstOrFail();
    $mohaStep = $workflow->activeSteps()->where('role_key', Role::MohaDesk->value)->firstOrFail();

    $app = Application::create([
        'application_number' => 'FL-DGFI-STEP-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'pending_vetting',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'workflow_type_id' => $workflow->id,
        'current_step_id' => $dgfiStep->id,
        'current_actor_role' => Role::DgfiOfficer->value,
        'firearm_details' => ['weapon_type' => 'Pistol', 'bore' => '9mm', 'purpose' => 'Self-defense'],
    ]);

    // Opening DGFI dashboard should automatically sync the pending DGFI vetting task
    $this->actingAs($dgfi)
        ->get(route('vetting.dashboard'))
        ->assertSuccessful()
        ->assertSee('FL-DGFI-STEP-2026');

    $dgfiVetting = Vetting::where('application_id', $app->id)->where('agency', 'dgfi')->firstOrFail();

    $this->actingAs($dgfi)
        ->post(route('vetting.submit', Crypt::encryptString($dgfiVetting->id)), [
            'status' => 'cleared',
            'remarks' => 'DGFI national security screening cleared.',
        ])
        ->assertRedirect(route('vetting.dashboard'));

    $app->refresh();
    expect($app->status)->toBe('referred_moha');
    expect($app->current_actor_role)->toBe(Role::MohaDesk->value);
    expect($app->current_step_id)->toBe($mohaStep->id);

    $this->actingAs($mohaDesk)
        ->get(route('moha.dashboard'))
        ->assertSuccessful()
        ->assertSee('FL-DGFI-STEP-2026');
});

test('flagged DGFI vetting report routes to JM Branch and late vetting does not regress approved application', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->first();
    $dgfi = User::where('role', Role::DgfiOfficer)->first();
    $district = District::where('name', 'Dhaka')->first();
    $upazila = Upazila::where('district_id', $district->id)->first();
    $workflow = WorkflowType::where('key', 'citizen_new')->firstOrFail();
    $dgfiStep = $workflow->activeSteps()->where('role_key', Role::DgfiOfficer->value)->firstOrFail();

    $flaggedApp = Application::create([
        'application_number' => 'FL-DGFI-FLAG-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'pending_vetting',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'workflow_type_id' => $workflow->id,
        'current_step_id' => $dgfiStep->id,
        'current_actor_role' => Role::DgfiOfficer->value,
        'firearm_details' => ['weapon_type' => 'Shotgun', 'bore' => '12 Bore', 'purpose' => 'Self-defense'],
    ]);

    $flaggedVetting = Vetting::create([
        'application_id' => $flaggedApp->id,
        'agency' => 'dgfi',
        'status' => 'pending',
    ]);

    $this->actingAs($dgfi)
        ->post(route('vetting.submit', Crypt::encryptString($flaggedVetting->id)), [
            'status' => 'flagged',
            'remarks' => 'Adverse security observation.',
        ])
        ->assertRedirect(route('vetting.dashboard'));

    expect($flaggedApp->fresh()->status)->toBe('vetted_flagged');
    expect($flaggedApp->fresh()->current_actor_role)->toBe(Role::DcJmBranch->value);

    // Late vetting report on already-approved app must not regress status
    $approvedApp = Application::create([
        'application_number' => 'FL-LATE-VET-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'waiting_for_license_fee',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'workflow_type_id' => $workflow->id,
        'current_actor_role' => Role::CitizenApplicant->value,
        'firearm_details' => ['weapon_type' => 'Rifle', 'bore' => '.22 Bore', 'purpose' => 'Self-defense'],
    ]);

    $lateVetting = Vetting::create([
        'application_id' => $approvedApp->id,
        'agency' => 'dgfi',
        'status' => 'pending',
    ]);

    $this->actingAs($dgfi)
        ->post(route('vetting.submit', Crypt::encryptString($lateVetting->id)), [
            'status' => 'cleared',
            'remarks' => 'Late clearance submitted.',
        ])
        ->assertRedirect(route('vetting.dashboard'));

    expect($approvedApp->fresh()->status)->toBe('waiting_for_license_fee');
    expect($approvedApp->fresh()->current_actor_role)->toBe(Role::CitizenApplicant->value);
    expect(app(WorkflowService::class)->resolveNextStepAfterVetting($approvedApp)?->primaryRoleKey())->toBe(Role::MohaDesk->value);
});

test('all 10 system admin routes render Bangla headings under bn locale including custom comments', function () {
    $admin = User::where('role', Role::SystemAdmin)->firstOrFail();

    $this->actingAs($admin)->get(route('lang.switch', 'bn'));

    $expectedHeadings = [
        route('admin.dashboard') => 'অ্যাডমিন হোম ড্যাশবোর্ড',
        route('admin.users') => 'ব্যবহারকারী ব্যবস্থাপনা',
        route('admin.roles') => 'ভূমিকা ব্যবস্থাপনা',
        route('admin.workflow_organogram.index') => 'ওয়ার্কফ্লো কনফিগ',
        route('admin.fee_config') => 'ফি ও জরিমানা কনফিগারেশন',
        route('admin.acl') => 'অ্যাক্সেস কন্ট্রোল লিস্ট',
        route('admin.audit_log') => 'অপরিবর্তনীয় অডিট লগ',
        route('admin.reports') => 'প্রতিবেদন ও বিশ্লেষণ',
        route('admin.api_config') => 'এপিআই কনফিগারেশন',
        route('custom_comment.index') => 'কাস্টম মন্তব্যসমূহ',
    ];

    foreach ($expectedHeadings as $url => $heading) {
        $this->actingAs($admin)
            ->withSession(['locale' => 'bn'])
            ->get($url)
            ->assertSuccessful()
            ->assertSee($heading);
    }
});

test('application document viewer modal button says Download only and notes display actor designation', function () {
    $citizen = User::where('role', Role::CitizenApplicant)->firstOrFail();
    $frontDesk = User::where('role', Role::DcFrontDesk)->firstOrFail();
    $jmBranch = User::where('role', Role::DcJmBranch)->firstOrFail();
    $district = District::where('name', 'Dhaka')->firstOrFail();
    $upazila = Upazila::where('district_id', $district->id)->firstOrFail();

    $app = Application::create([
        'application_number' => 'FL-UI-POLISH-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'received',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'current_actor_role' => Role::DcJmBranch->value,
        'firearm_details' => ['weapon_type' => 'Shotgun', 'bore' => '12 Bore', 'purpose' => 'Self-defense'],
    ]);

    ApplicationLog::create([
        'application_id' => $app->id,
        'action' => 'received',
        'from_status' => 'submitted',
        'to_status' => 'received',
        'actor_id' => $frontDesk->id,
        'remarks' => 'Documents verified.',
    ]);

    $this->actingAs($citizen)
        ->get(route('citizen.show', Crypt::encryptString($app->id)))
        ->assertSuccessful()
        ->assertSee('Download</span>', false)
        ->assertDontSee('Download PDF</span>', false);

    $this->actingAs($jmBranch)
        ->withSession(['locale' => 'en'])
        ->get(route('jm_branch.show', Crypt::encryptString($app->id)))
        ->assertSuccessful()
        ->assertSee('Download</span>', false)
        ->assertDontSee('Download PDF</span>', false)
        ->assertSee($frontDesk->name)
        ->assertSee($frontDesk->roleLabel());
});

test('police vetting report displays applicant photo in applicant section', function () {
    Storage::fake('public');

    $citizen = User::where('role', Role::CitizenApplicant)->firstOrFail();
    $police = User::where('role', Role::PoliceOfficer)->firstOrFail();
    $district = District::where('name', 'Dhaka')->firstOrFail();
    $upazila = Upazila::where('district_id', $district->id)->firstOrFail();

    $citizen->update(['profile_photo_path' => 'profile-photos/applicant-test.jpg']);

    $app = Application::create([
        'application_number' => 'FL-VET-PHOTO-2026',
        'user_id' => $citizen->id,
        'type' => 'new',
        'applicant_type' => 'citizen',
        'status' => 'pending_vetting',
        'district_id' => $district->id,
        'upazila_id' => $upazila->id,
        'current_actor_role' => Role::DcJmBranch->value,
        'firearm_details' => ['weapon_type' => 'Rifle', 'bore' => '.22 Bore', 'purpose' => 'Self-defense'],
    ]);

    $vetting = Vetting::create([
        'application_id' => $app->id,
        'agency' => 'police',
        'status' => 'pending',
    ]);

    $this->actingAs($police)
        ->get(route('vetting.show', Crypt::encryptString($vetting->id)))
        ->assertSuccessful()
        ->assertSee($citizen->photo_url)
        ->assertSee($citizen->name);
});

test('citizen license renewal form uses encrypted action url and submits without 404', function () {
    Storage::fake('public');

    $citizen = User::where('role', Role::CitizenApplicant)->firstOrFail();
    $license = License::where('user_id', $citizen->id)->firstOrFail();
    $encryptedLicenseId = Crypt::encryptString($license->id);

    $page = $this->actingAs($citizen)
        ->get(route('citizen.renew', $encryptedLicenseId))
        ->assertSuccessful()
        ->assertDontSee('form.action = `/citizen/licenses/${licId}/renew`', false);

    preg_match('/data-action="([^"]+)"/', $page->getContent(), $matches);
    expect($matches[1] ?? null)->not->toBeNull();
    expect($matches[1])->toContain('/citizen/licenses/');
    expect($matches[1])->not->toContain('/citizen/licenses/'.$license->id.'/renew');

    $response = $this->actingAs($citizen)
        ->post($matches[1], [
            'selected_licence' => $license->license_number,
            'firing_report_ack' => '1',
            'medical_ack' => '1',
            'police_ack' => '1',
            'ammo_ledger' => '18 / 24',
            'firing_report' => UploadedFile::fake()->create('firing.pdf', 100, 'application/pdf'),
            'police_clearance' => UploadedFile::fake()->create('police.pdf', 100, 'application/pdf'),
            'payment_channel' => 'bkash',
            'declaration_ack' => '1',
        ]);

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('/payment/initiate/');
});
