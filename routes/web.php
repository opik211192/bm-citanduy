<?php

use App\Http\Controllers\AirBakuController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\AsetPhotoController;
use App\Http\Controllers\BenchmarkController;
use App\Http\Controllers\BmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DependantDropdownController;
use App\Http\Controllers\BencanaController;
use App\Http\Controllers\GeojsonController;
use App\Http\Controllers\LaporBencanaController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KonsultanController;
use App\Http\Controllers\RoleandPermissionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Auth::routes();

Route::middleware(['auth'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    

    Route::get('/benchmark/print/{id}', [BenchmarkController::class, 'print'])->name('benchmark.print');
    Route::get('/benchmark/download/{id}', [BenchmarkController::class, 'download'])->name('benchmark.download');



    Route::get('/aset/print/{id}', [AsetController::class, 'print'])->name('aset.print');
    Route::get('/airbaku/print/{id}', [AirBakuController::class, 'print'])->name('airbaku.print');


});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'permission:view dashboard'])
    ->name('dashboard');

    // Route publik untuk scan QR/NFC (tanpa login)
    Route::get('/bm/scan/{kode_bm}', [BmController::class, 'showPublic'])->name('bm.scan');
    
    Route::prefix('bm')->middleware(['auth'])->group(function () {
        Route::get('/data', [BmController::class, 'index'])->middleware('permission:view benchmark')->name('bm.index');
        Route::post('/preview', [BmController::class, 'preview'])->middleware('permission:import benchmark')->name('bm.preview');
        Route::post('/import', [BmController::class, 'import'])->middleware('permission:import benchmark')->name('bm.import');
        Route::put('/update/{id}', [BmController::class, 'update'])->middleware('permission:edit benchmark')->name('bm.update');
        Route::get('/show/{id}', [BmController::class, 'show'])->middleware('permission:view benchmark')->name('bm.show');

        // Photos
        Route::get('/{id}/photos', [BmController::class, 'getPhotos'])->middleware('permission:view benchmark')->name('bm.photos');
        Route::post('/photos', [BmController::class, 'photosStore'])->middleware('permission:edit benchmark')->name('bm.photos.store');
        Route::delete('/photos/{id}', [BmController::class, 'photosDestroy'])->middleware('permission:edit benchmark')->name('bm.photos.destroy');

        // QR Code
        Route::get('/qr/{id}', [BmController::class, 'qrCode'])->middleware('permission:view benchmark')->name('bm.qr');
        Route::get('/qr-all', [BmController::class, 'qrCodeAll'])->middleware('permission:view benchmark')->name('bm.qr.all');
    });



Route::prefix('benchmark')->middleware(['auth'])->group(function () {
    Route::get('/data', [BenchmarkController::class, 'index'])->middleware('permission:view benchmark')->name('benchmark.index');
    Route::get('/create', [BenchmarkController::class, 'create'])->middleware('permission:create benchmark')->name('benchmark.create');
    Route::post('/create', [BenchmarkController::class, 'store'])->middleware('permission:create benchmark')->name('benchmark.store');
    Route::get('/show/{benchmark}', [BenchmarkController::class, 'show'])->middleware('permission:view benchmark')->name('benchmark.show');
    Route::get('/edit/{benchmark}', [BenchmarkController::class, 'edit'])->middleware('permission:edit benchmark')->name('benchmark.edit');
    Route::put('/edit/{benchmark}', [BenchmarkController::class, 'update'])->middleware('permission:edit benchmark')->name('benchmark.update');
    Route::delete('/delete/{benchmark}', [BenchmarkController::class, 'destroy'])->middleware('permission:delete benchmark')->name('benchmark.destroy');

    Route::get('/data/konsultan', [KonsultanController::class, 'index'])
        ->middleware('permission:view benchmark')->name('benchmark.data.konsultan');

    Route::post('/data/konsultan/store', [KonsultanController::class, 'store'])
        ->middleware('permission:create benchmark')->name('benchmark.data.konsultan.store');

    Route::get('/data/konsultan/{id}', [KonsultanController::class, 'show'])
        ->middleware('permission:view benchmark')->name('benchmark.data.konsultan.show');

    Route::delete('/data/konsultan/{id}', [KonsultanController::class, 'destroy'])
        ->middleware('permission:delete benchmark')->name('benchmark.data.konsultan.destroy');
});

// Route untuk aset (Infrastruktur)
Route::prefix('infrastruktur')->middleware(['auth'])->group(function () {
    // Hanya yang punya permission 'view infrastruktur' bisa akses index & show
    Route::get('/data', [AsetController::class, 'index'])->middleware('permission:view infrastruktur')->name('aset.index');
    Route::get('/show/{id}', [AsetController::class, 'show'])->middleware('permission:view infrastruktur')->name('aset.show');

    // Hanya yang punya permission 'import infrastruktur' bisa akses create & store
    Route::get('/create', [AsetController::class, 'create'])->middleware('permission:import infrastruktur')->name('aset.create');

    Route::post('/create', [AsetController::class, 'store'])->middleware('permission:import infrastruktur')->name('aset.store');

    // Edit & update (permission disesuaikan)
    Route::get('/edit/{aset}', [AsetController::class, 'edit'])->middleware('permission:upload foto infrastruktur') ->name('aset.edit');

    Route::put('/edit/{aset}', [AsetController::class, 'update'])->middleware('permission:upload foto infrastruktur')->name('aset.update');

    Route::delete('/delete/{aset}', [AsetController::class, 'destroy']) ->middleware('permission:delete infrastruktur') ->name('aset.destroy');

    Route::post('/import', [AsetController::class, 'import'])->middleware('permission:import infrastruktur')->name('aset.import');

    Route::get('/photos/{kode_integrasi}', [AsetController::class, 'getPhotos'])->middleware('permission:view infrastruktur')->name('aset.photos');

    Route::delete('/photos/{kode_integrasi}', [AsetController::class, 'photos_destroy'])->middleware('permission:upload foto infrastruktur')->name('photos.destroy');

    Route::post('/photos', [AsetController::class, 'photos_store'])->middleware('permission:upload foto infrastruktur')->name('photos.store');

    Route::delete('/foto-aset/{id}', [AsetController::class, 'hapusFoto'])->middleware('permission:upload foto infrastruktur') ->name('foto-aset.hapus');
});


//Route untuk air baku
Route::prefix('airbaku')->middleware(['auth'])->group(function () {
    Route::get('/', [AirBakuController::class, 'index'])->middleware('permission:view airbaku')->name('airbaku.index');
    Route::post('/import', [AirBakuController::class, 'import'])->middleware('permission:import airbaku')->name('airbaku.import');

    // Photos
    Route::get('/{kode_integrasi}/photos', [AirBakuController::class, 'getPhotos'])->middleware('permission:view airbaku')->name('airbaku.photos');
    Route::post('/photos', [AirBakuController::class, 'photos_store'])->middleware('permission:upload foto airbaku')->name('airbaku.photos.store');
    Route::delete('/photos/{id}', [AirBakuController::class, 'photos_destroy'])->middleware('permission:upload foto airbaku')->name('airbaku.photos.destroy');

    // Print
});

// Route untuk manajemen user
Route::middleware(['auth', 'permission:manage users'])->group(function () {
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
});

// Hak akses: matriks role x permission (diatur Superadmin)
Route::middleware(['auth', 'permission:manage roles'])->group(function () {
    Route::get('/hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index');
    Route::post('/hak-akses/toggle', [HakAksesController::class, 'toggle'])->name('hak-akses.toggle');
});

Route::prefix('roles')->middleware(['auth', 'permission:manage roles'])->group(function(){
    //roles
    Route::get('/', [RoleandPermissionController::class, 'index'])->name('roles.index');
    Route::post('/', [RoleandPermissionController::class, 'store'])->name('roles.store');
    Route::put('/{id}', [RoleandPermissionController::class, 'update'])->name('roles.update');
    Route::delete('/{id}', [RoleandPermissionController::class, 'destroy'])->name('roles.destroy');

    //permissions
    Route::post('/permissions', [RoleandPermissionController::class, 'storePermission'])->name('permissions.store');
    Route::put('/permissions/{id}', [RoleandPermissionController::class, 'updatePermission'])->name('permissions.update');
    Route::delete('/permissions/{id}', [RoleandPermissionController::class, 'destroyPermission'])->name('permissions.destroy');
     
    //assign permission
    Route::post('/assign-permission', [RoleandPermissionController::class, 'assignPermission'])->name('roles.assign-permission');
    Route::delete('/{id}/revoke-all', [RoleandPermissionController::class, 'revokeAll'])->name('roles.revoke-all');

    //get roles
    Route::get('/get-roles', [RoleandPermissionController::class, 'getRoles'])->name('roles.get-roles');
    //form check
    Route::get('/permissions/form-check', [RoleandPermissionController::class, 'formCheck'])->name('roles.form-check');

});

Route::prefix('das')->middleware(['auth', 'permission:manage das'])->group(function () {

    Route::get('/batas-das', [GeojsonController::class, 'index'])->name('batas-das.index');
    Route::post('/batas-das/create', [GeojsonController::class, 'store'])->name('batas-das.store');
    Route::put('/batas-das/edit/{id}', [GeojsonController::class, 'update'])->name('batas-das.update');
    Route::delete('/batas-das/delete/{id}', [GeojsonController::class, 'destroy'])->name('batas-das.destroy');

    // Route::post('/batas-das/upload', [GeojsonController::class, 'uploadDas'])->name('batas-das.upload');

    // Route::get('/sungai', [GeojsonController::class, 'sungaiIndex'])->name('sungai.index');
    // Route::post('/sungai/upload', [GeojsonController::class, 'uploadSungai'])->name('sungai.upload');
});

Route::get('/provinces', [DependantDropdownController::class, 'provinces'])->name('provinces');
Route::get('/cities', [DependantDropdownController::class, 'cities'])->name('cities');
Route::get('/districts', [DependantDropdownController::class, 'districts'])->name('districts');
Route::get('/villages', [DependantDropdownController::class, 'villages'])->name('villages');

//log-viewers
Route::get('log-viewers', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index'])
        ->middleware(['auth', 'permission:view log'])
        ->name('log-viewers');
/*
|--------------------------------------------------------------------------
| Pelaporan Bencana
|--------------------------------------------------------------------------
| - Petugas lapangan  : /lapor-bencana (permission: create laporan bencana)
| - Admin/verifikator : /admin/bencana (view / verify / delete laporan bencana)
| - Peta Home         : /bencana/peta-data (hanya laporan terverifikasi)
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/lapor-bencana', [LaporBencanaController::class, 'create'])
        ->middleware('permission:create laporan bencana')->name('bencana.lapor');
    Route::post('/lapor-bencana', [LaporBencanaController::class, 'store'])
        ->middleware('permission:create laporan bencana')->name('bencana.lapor.store');

    Route::prefix('admin/bencana')->name('bencana.admin.')->group(function () {
        Route::get('/', [BencanaController::class, 'index'])->middleware('permission:view laporan bencana')->name('index');
        Route::get('/{laporan}', [BencanaController::class, 'show'])->middleware('permission:view laporan bencana')->name('show');
        Route::post('/{laporan}/verifikasi', [BencanaController::class, 'verifikasi'])->middleware('permission:verify laporan bencana')->name('verifikasi');
        Route::delete('/{laporan}', [BencanaController::class, 'destroy'])->middleware('permission:delete laporan bencana')->name('destroy');
    });

    Route::get('/bencana/peta-data', [BencanaController::class, 'peta'])->name('bencana.peta');
    Route::get('/bencana/{laporan}/foto', [BencanaController::class, 'foto'])->name('bencana.foto');
    Route::get('/bencana/{laporan}', [BencanaController::class, 'detail'])->name('bencana.detail');

    // Notifikasi di aplikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{id}/buka', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
});
