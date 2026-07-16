<?php

use App\Actions\AuthenticatePortalUser;
use App\Http\Controllers\PrintFamilyCardController;
use App\Http\Controllers\ShowFamilyCardDocumentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$portalRoles = [
    'super-admin' => [
        'label' => 'Super Admin',
        'headline' => 'Masuk ke pusat kendali sistem',
        'icon' => 'shield',
    ],
    'citizen' => [
        'label' => 'Masyarakat',
        'headline' => 'Masuk ke layanan warga',
        'icon' => 'user',
    ],
    'village' => [
        'label' => 'Desa',
        'headline' => 'Masuk ke dashboard desa',
        'icon' => 'building',
    ],
    'district' => [
        'label' => 'Kecamatan',
        'headline' => 'Masuk ke dashboard kecamatan',
        'icon' => 'landmark',
    ],
    'regency' => [
        'label' => 'Kabupaten',
        'headline' => 'Masuk ke monitoring kabupaten',
        'icon' => 'map',
    ],
];

Route::get('/', function () {
    if (session()->has('smart_village_role')) {
        return redirect()->route('dashboard');
    }

    return view('pages.role-picker');
})->name('role-picker');
Route::get('/login/{role}', function (string $role) use ($portalRoles) {
    if (session()->has('smart_village_role')) {
        return redirect()->route('dashboard');
    }

    abort_unless(array_key_exists($role, $portalRoles), 404);

    return view('pages.login', [
        'role' => $role,
        'roleData' => $portalRoles[$role],
    ]);
})->name('login');
Route::post('/login/{role}', function (Request $request, string $role, AuthenticatePortalUser $authenticate) {
    $credentials = $request->validate([
        'login' => ['required', 'string', 'min:3'],
        'password' => ['required', 'string'],
    ]);

    [$user, $roleCode] = $authenticate->handle($role, $credentials['login'], $credentials['password']);

    Auth::login($user);
    $request->session()->regenerate();
    $user->forceFill(['last_login_at' => now()])->save();

    session([
        'smart_village_role' => $role,
        'smart_village_role_code' => $roleCode,
        'smart_village_user_id' => $user->id,
        'smart_village_user_name' => $user->name,
        'smart_village_user_email' => $user->email,
    ]);

    return redirect()->route('dashboard');
})->name('login.submit');
Route::view('/dashboard', 'pages.dashboard')->name('dashboard');
Route::get('/kependudukan/kartu-keluarga/{uid}/cetak', PrintFamilyCardController::class)->name('family-cards.print');
Route::get('/kependudukan/kartu-keluarga/dokumen/{uid}', ShowFamilyCardDocumentController::class)->name('family-cards.documents.show');

Route::get('/logout', function () {
    auth()->logout();
    session()->invalidate();
    session()->regenerateToken();

    return redirect()->route('role-picker');
})->name('logout');
