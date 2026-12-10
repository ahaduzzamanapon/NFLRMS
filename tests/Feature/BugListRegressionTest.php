<?php

use App\Enums\Role;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Application;
use App\Models\ApplicationLog;
use App\Models\District;
use App\Models\Setting;
use App\Models\Upazila;
use App\Models\User;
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
