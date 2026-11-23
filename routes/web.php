<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BladeIntegrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvacuationRequestController;
use App\Http\Controllers\EvacuationRouteController;
use App\Http\Controllers\FloodReportController;
use App\Http\Controllers\LogisticsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCitizenController;
use App\Http\Controllers\PublicDataController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\RoadConditionController;
use App\Http\Controllers\ShelterController;
use App\Http\Controllers\SystemAdminController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

// ── Public pages ──────────────────────────────────────────────────────────────
Route::get('/', fn () => view('home'))->name('home');
Route::get('/peta-banjir', [BladeIntegrationController::class, 'publicFloodMap'])->name('peta-banjir');
Route::get('/lokasi-pengungsian', [BladeIntegrationController::class, 'publicShelters'])->name('lokasi-pengungsian');
Route::get('/panduan-evakuasi', fn () => view('panduan-evakuasi'))->name('panduan-evakuasi');
Route::get('/lapor-banjir', [FloodReportController::class, 'publicCreate'])->name('lapor-banjir');
Route::post('/lapor-banjir', [FloodReportController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('lapor-banjir.store');
Route::get('/permintaan-evakuasi', [PublicCitizenController::class, 'evacuationForm'])->name('permintaan-evakuasi');
Route::post('/permintaan-evakuasi', [PublicCitizenController::class, 'submitEvacuationRequest'])
    ->middleware('throttle:3,1')
    ->name('permintaan-evakuasi.store');
Route::match(['get', 'post'], '/cek-status', [PublicCitizenController::class, 'track'])
    ->middleware('throttle:6,1')
    ->name('status-warga');

// ── Auth pages ────────────────────────────────────────────────────────────────
Route::get('/masuk', fn () => view('auth.masuk'))->name('masuk');
Route::post('/masuk', [AuthController::class, 'login'])->name('login');
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
Route::get('/daftar', fn () => view('auth.daftar'))->name('daftar');
Route::post('/daftar', [RegisterController::class, 'register'])->name('register');
Route::get('/lupa-sandi', fn () => view('auth.lupa-sandi'))->name('lupa-sandi');
Route::post('/lupa-sandi', [AuthController::class, 'sendResetLink'])
    ->middleware('throttle:3,1')
    ->name('password.email');
Route::get('/reset-sandi/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-sandi', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:6,1')
    ->name('password.update');

// ── Dashboard Petugas BPBD ────────────────────────────────────────────────────
Route::prefix('petugas')->name('petugas.')
    ->middleware(['auth', 'active', 'role:petugas_bpbd'])
    ->group(function () {
        // Operasional
        Route::get('/', [BladeIntegrationController::class, 'staffDashboard'])->name('dashboard');
        Route::get('/peta-monitoring', [FloodReportController::class, 'monitoringMap'])->name('peta-monitoring');
        Route::post('/peta-monitoring/kejadian', [FloodReportController::class, 'storeStaffIncident'])->name('peta-monitoring.store');
        Route::get('/verifikasi-laporan', [FloodReportController::class, 'verificationQueue'])->name('verifikasi-laporan');
        Route::post('/verifikasi-laporan/{report}', [FloodReportController::class, 'verify'])->name('verifikasi-laporan.update');
        Route::get('/laporan/{report}/foto/{photo}', [FloodReportController::class, 'photo'])->name('laporan-foto');
        Route::get('/data-kejadian', [BladeIntegrationController::class, 'incidentData'])->name('data-kejadian');
        Route::get('/kondisi-jalan', [BladeIntegrationController::class, 'roadConditions'])->name('kondisi-jalan');
        Route::get('/rute-evakuasi', [BladeIntegrationController::class, 'evacuationRoutes'])->name('rute-evakuasi');
        Route::get('/permintaan-evakuasi', [EvacuationRequestController::class, 'index'])->name('permintaan-evakuasi');
        Route::patch('/permintaan-evakuasi/{evacuationRequest}', [EvacuationRequestController::class, 'update'])->name('permintaan-evakuasi.update');
        Route::get('/lokasi-pengungsian', [BladeIntegrationController::class, 'staffShelters'])->name('lokasi-pengungsian');
        // Logistik
        Route::get('/dashboard-logistik', [BladeIntegrationController::class, 'staffLogisticsDashboard'])->name('dashboard-logistik');
        Route::get('/stok-bantuan', [BladeIntegrationController::class, 'staffStocks'])->name('stok-bantuan');
        Route::get('/kebutuhan-logistik', [BladeIntegrationController::class, 'staffLogisticsNeeds'])->name('kebutuhan-logistik');
        Route::get('/prioritas-kebutuhan', [BladeIntegrationController::class, 'staffPriorityNeeds'])->name('prioritas-kebutuhan');
        Route::get('/alokasi-bantuan', [BladeIntegrationController::class, 'staffAllocations'])->name('alokasi-bantuan');
        Route::get('/penyaluran-bantuan', [BladeIntegrationController::class, 'staffDistributions'])->name('penyaluran-bantuan');
        Route::get('/riwayat-logistik', [BladeIntegrationController::class, 'staffLogisticsHistory'])->name('riwayat-logistik');
        // Laporan
        Route::get('/statistik', fn () => view('petugas.statistik'))->name('statistik');
        Route::get('/profil', fn () => view('petugas.profil'))->name('profil');
    });

// ── Dashboard Koordinator Relawan ─────────────────────────────────────────────
Route::prefix('koordinator')->name('koordinator.')
    ->middleware(['auth', 'active', 'role:koordinator_relawan'])
    ->group(function () {
        // Relawan
        Route::get('/', fn () => view('koordinator.dashboard'))->name('dashboard');
        Route::get('/kebutuhan-relawan', [BladeIntegrationController::class, 'coordinatorVolunteerNeeds'])->name('kebutuhan-relawan');
        Route::get('/data-relawan', [BladeIntegrationController::class, 'coordinatorVolunteers'])->name('data-relawan');
        Route::get('/alokasi-relawan', [BladeIntegrationController::class, 'coordinatorVolunteerAllocation'])->name('alokasi-relawan');
        Route::get('/penugasan-aktif', [BladeIntegrationController::class, 'coordinatorAssignments'])->name('penugasan-aktif');
        Route::get('/riwayat-penugasan', [BladeIntegrationController::class, 'coordinatorAssignmentHistory'])->name('riwayat-penugasan');
        // Logistik
        Route::get('/dashboard-logistik', [BladeIntegrationController::class, 'coordinatorLogisticsDashboard'])->name('dashboard-logistik');
        Route::get('/bantuan-dihimpun', [BladeIntegrationController::class, 'coordinatorCollectedAid'])->name('bantuan-dihimpun');
        Route::get('/kebutuhan-lapangan', [BladeIntegrationController::class, 'coordinatorLogisticsNeeds'])->name('kebutuhan-lapangan');
        Route::get('/kebutuhan-berdasarkan-prioritas', fn () => view('koordinator.kebutuhan-berdasarkan-prioritas'))->name('kebutuhan-berdasarkan-prioritas');
        Route::get('/alokasi-penyaluran', [BladeIntegrationController::class, 'coordinatorDistributions'])->name('alokasi-penyaluran');
        Route::get('/konfirmasi-penerimaan', [BladeIntegrationController::class, 'coordinatorReceiptConfirmations'])->name('konfirmasi-penerimaan');
        Route::get('/riwayat-distribusi', [BladeIntegrationController::class, 'coordinatorDistributionHistory'])->name('riwayat-distribusi');
        // Lainnya
        Route::get('/laporan-kegiatan', fn () => view('koordinator.laporan-kegiatan'))->name('laporan-kegiatan');
        Route::get('/profil', fn () => view('koordinator.profil'))->name('profil');
    });

// ── Dashboard Admin Sistem ────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'active', 'role:admin_sistem'])
    ->group(function () {
        Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
        Route::get('/manajemen-pengguna', [AdminController::class, 'manajemenPengguna'])->name('manajemen-pengguna');
        Route::post('/manajemen-pengguna', [AdminController::class, 'tambahPengguna'])->name('manajemen-pengguna.store');
        Route::patch('/manajemen-pengguna/{user}/toggle', [AdminController::class, 'toggleStatus'])->name('manajemen-pengguna.toggle');
        Route::delete('/manajemen-pengguna/{user}', [AdminController::class, 'hapusPengguna'])->name('manajemen-pengguna.hapus');
        Route::get('/peran-hak-akses', [SystemAdminController::class, 'permissionsPage'])->name('peran-hak-akses');
        Route::get('/log-aktivitas', [SystemAdminController::class, 'activityLogPage'])->name('log-aktivitas');
        Route::get('/pengaturan-sistem', [SystemAdminController::class, 'settingsPage'])->name('pengaturan-sistem');
        Route::get('/profil', fn () => view('admin.profil'))->name('profil');
    });

// Backend endpoints are intentionally separate from Blade rendering.
Route::prefix('backend')->name('backend.')->group(function () {
    Route::prefix('public')->name('public.')->group(function () {
        Route::get('/evacuation-options', [PublicDataController::class, 'evacuationOptions'])->name('evacuation-options');
        Route::get('/flood-reports', [PublicDataController::class, 'floodReports'])->name('flood-reports');
        Route::post('/flood-reports', [FloodReportController::class, 'store'])
            ->middleware('throttle:5,1')->name('flood-reports.store');
        Route::get('/shelters', [PublicDataController::class, 'shelters'])->name('shelters');
        Route::post('/evacuation-requests', [PublicCitizenController::class, 'submitEvacuationRequest'])
            ->middleware('throttle:3,1')->name('evacuation-requests.store');
        Route::post('/status', [PublicCitizenController::class, 'track'])
            ->middleware('throttle:6,1')->name('status.lookup');
    });

    Route::middleware(['auth', 'active'])->prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->middleware('permission:profile,view')->name('show');
        Route::patch('/', [ProfileController::class, 'update'])->middleware('permission:profile,update')->name('update');
    });

    Route::middleware(['auth', 'active', 'role:petugas_bpbd'])
        ->prefix('petugas')->name('petugas.')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'petugas'])
                ->middleware('permission:petugas.dashboard,view')->name('dashboard');
            Route::get('/reports', [FloodReportController::class, 'backendIndex'])
                ->middleware('permission:petugas.reports,view')->name('reports.index');
            Route::post('/reports/incident', [FloodReportController::class, 'storeStaffIncident'])
                ->middleware('permission:petugas.reports,create')->name('reports.store');
            Route::patch('/reports/{report}/status', [FloodReportController::class, 'transitionStatus'])
                ->middleware('permission:petugas.reports,update')->name('reports.status');
            Route::get('/shelters', [ShelterController::class, 'index'])
                ->middleware('permission:petugas.shelters,view')->name('shelters.index');
            Route::post('/shelters', [ShelterController::class, 'store'])
                ->middleware('permission:petugas.shelters,create')->name('shelters.store');
            Route::patch('/shelters/{shelter}', [ShelterController::class, 'update'])
                ->middleware('permission:petugas.shelters,update')->name('shelters.update');
            Route::patch('/shelters/{shelter}/status', [ShelterController::class, 'updateStatus'])
                ->middleware('permission:petugas.shelters,update')->name('shelters.status');
            Route::post('/shelters/{shelter}/occupancy-adjustments', [ShelterController::class, 'adjustOccupancy'])
                ->middleware('permission:petugas.shelters,update')->name('shelters.occupancy-adjustments.store');
            Route::get('/roads', [RoadConditionController::class, 'index'])
                ->middleware('permission:petugas.roads,view')->name('roads.index');
            Route::post('/roads', [RoadConditionController::class, 'store'])
                ->middleware('permission:petugas.roads,create')->name('roads.store');
            Route::patch('/roads/{roadCondition}', [RoadConditionController::class, 'update'])
                ->middleware('permission:petugas.roads,update')->name('roads.update');
            Route::get('/evacuation-routes', [EvacuationRouteController::class, 'index'])
                ->middleware('permission:petugas.evacuation_routes,view')->name('evacuation-routes.index');
            Route::post('/evacuation-routes', [EvacuationRouteController::class, 'store'])
                ->middleware('permission:petugas.evacuation_routes,create')->name('evacuation-routes.store');
            Route::patch('/evacuation-routes/{evacuationRoute}', [EvacuationRouteController::class, 'update'])
                ->middleware('permission:petugas.evacuation_routes,update')->name('evacuation-routes.update');
            Route::patch('/evacuation-routes/{evacuationRoute}/status', [EvacuationRouteController::class, 'updateStatus'])
                ->middleware('permission:petugas.evacuation_routes,update')->name('evacuation-routes.status');
            Route::get('/statistics', [DashboardController::class, 'statistics'])
                ->middleware('permission:petugas.statistics,view')->name('statistics');
        });

    Route::middleware(['auth', 'active', 'role:petugas_bpbd,koordinator_relawan'])
        ->prefix('logistics')->name('logistics.')->group(function () {
            Route::get('/stocks', [LogisticsController::class, 'stocks'])
                ->middleware('permission:logistics.operations,view')->name('stocks.index');
            Route::post('/stocks', [LogisticsController::class, 'storeStock'])
                ->middleware('permission:logistics.operations,create')->name('stocks.store');
            Route::patch('/stocks/{stockItem}', [LogisticsController::class, 'updateStock'])
                ->middleware('permission:logistics.operations,update')->name('stocks.update');
            Route::post('/stocks/{stockItem}/movements', [LogisticsController::class, 'adjustStock'])
                ->middleware('permission:logistics.operations,update')->name('stocks.movements.store');
            Route::get('/movements', [LogisticsController::class, 'movements'])
                ->middleware('permission:logistics.operations,view')->name('movements.index');
            Route::get('/needs', [LogisticsController::class, 'needs'])
                ->middleware('permission:logistics.operations,view')->name('needs.index');
            Route::post('/needs', [LogisticsController::class, 'storeNeed'])
                ->middleware('permission:logistics.operations,create')->name('needs.store');
            Route::patch('/needs/{logisticsNeed}', [LogisticsController::class, 'updateNeed'])
                ->middleware('permission:logistics.operations,update')->name('needs.update');
            Route::patch('/needs/{logisticsNeed}/review', [LogisticsController::class, 'reviewNeed'])
                ->middleware('permission:logistics.operations,update')->name('needs.review');
            Route::get('/allocations', [LogisticsController::class, 'allocations'])
                ->middleware('permission:logistics.operations,view')->name('allocations.index');
            Route::post('/allocations', [LogisticsController::class, 'storeAllocation'])
                ->middleware('permission:logistics.operations,create')->name('allocations.store');
            Route::patch('/allocations/{reliefAllocation}/status', [LogisticsController::class, 'updateAllocationStatus'])
                ->middleware('permission:logistics.operations,approve')->name('allocations.status');
            Route::post('/allocations/{reliefAllocation}/dispatch', [LogisticsController::class, 'dispatch'])
                ->middleware('permission:logistics.operations,approve')->name('allocations.dispatch');
            Route::get('/distributions', [LogisticsController::class, 'distributions'])
                ->middleware('permission:logistics.operations,view')->name('distributions.index');
            Route::patch('/distributions/{reliefDistribution}', [LogisticsController::class, 'updateDistribution'])
                ->middleware('permission:logistics.operations,confirm')->name('distributions.update');
            Route::get('/history', [LogisticsController::class, 'history'])
                ->middleware('permission:logistics.operations,view')->name('history');
        });

    Route::middleware(['auth', 'active', 'role:koordinator_relawan'])
        ->prefix('koordinator')->name('koordinator.')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'koordinator'])
                ->middleware('permission:koordinator.dashboard,view')->name('dashboard');
            Route::get('/volunteers', [VolunteerController::class, 'volunteers'])
                ->middleware('permission:koordinator.volunteers,view')->name('volunteers.index');
            Route::post('/volunteers', [VolunteerController::class, 'storeVolunteer'])
                ->middleware('permission:koordinator.volunteers,create')->name('volunteers.store');
            Route::patch('/volunteers/{volunteer}', [VolunteerController::class, 'updateVolunteer'])
                ->middleware('permission:koordinator.volunteers,update')->name('volunteers.update');
            Route::patch('/volunteers/{volunteer}/status', [VolunteerController::class, 'updateVolunteerStatus'])
                ->middleware('permission:koordinator.volunteers,update')->name('volunteers.status');
            Route::get('/skills', [VolunteerController::class, 'skills'])
                ->middleware('permission:koordinator.volunteers,view')->name('skills.index');
            Route::post('/skills', [VolunteerController::class, 'storeSkill'])
                ->middleware('permission:koordinator.volunteers,create')->name('skills.store');
            Route::get('/volunteer-needs', [VolunteerController::class, 'needs'])
                ->middleware('permission:koordinator.volunteers,view')->name('volunteer-needs.index');
            Route::post('/volunteer-needs', [VolunteerController::class, 'storeNeed'])
                ->middleware('permission:koordinator.volunteers,create')->name('volunteer-needs.store');
            Route::patch('/volunteer-needs/{volunteerNeed}', [VolunteerController::class, 'updateNeed'])
                ->middleware('permission:koordinator.volunteers,update')->name('volunteer-needs.update');
            Route::patch('/volunteer-needs/{volunteerNeed}/status', [VolunteerController::class, 'updateNeedStatus'])
                ->middleware('permission:koordinator.volunteers,update')->name('volunteer-needs.status');
            Route::get('/assignments', [VolunteerController::class, 'assignments'])
                ->middleware('permission:koordinator.volunteers,view')->name('assignments.index');
            Route::post('/assignments', [VolunteerController::class, 'assign'])
                ->middleware('permission:koordinator.volunteers,create')->name('assignments.store');
            Route::patch('/assignments/{volunteerAssignment}', [VolunteerController::class, 'updateAssignment'])
                ->middleware('permission:koordinator.volunteers,update')->name('assignments.update');
        });

    Route::middleware(['auth', 'active', 'role:admin_sistem'])
        ->prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'admin'])
                ->middleware('permission:admin.dashboard,view')->name('dashboard');
            Route::get('/users', [AdminController::class, 'backendUsers'])
                ->middleware('permission:admin.users,view')->name('users.index');
            Route::post('/users', [AdminController::class, 'tambahPengguna'])
                ->middleware('permission:admin.users,create')->name('users.store');
            Route::patch('/users/{user}', [AdminController::class, 'updateUser'])
                ->middleware('permission:admin.users,update')->name('users.update');
            Route::patch('/users/{user}/toggle', [AdminController::class, 'toggleStatus'])
                ->middleware('permission:admin.users,update')->name('users.toggle');
            Route::delete('/users/{user}', [AdminController::class, 'hapusPengguna'])
                ->middleware('permission:admin.users,update')->name('users.destroy');
            Route::get('/activity-logs', [SystemAdminController::class, 'activityLogs'])
                ->middleware('permission:admin.activity_logs,view')->name('activity-logs.index');
            Route::get('/settings', [SystemAdminController::class, 'settings'])
                ->middleware('permission:admin.settings,view')->name('settings.index');
            Route::put('/settings', [SystemAdminController::class, 'updateSettings'])
                ->middleware('permission:admin.settings,update')->name('settings.update');
            Route::get('/permissions', [SystemAdminController::class, 'permissions'])
                ->middleware('permission:admin.permissions,view')->name('permissions.index');
            Route::put('/permissions', [SystemAdminController::class, 'updatePermissions'])
                ->middleware('permission:admin.permissions,update')->name('permissions.update');
        });
});
