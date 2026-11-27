<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\BookingServisController;
// [DISABLED - Fitur penjualan sparepart online dihapus]
// use App\Http\Controllers\OrderSparePartController;
// use App\Http\Controllers\SparePartController;
// use App\Http\Controllers\KategoriSparePartController;
// use App\Http\Controllers\OrderDetailController;
// use App\Http\Controllers\PengirimanController;
// use App\Http\Controllers\EkspedisiController;
// use App\Http\Controllers\PelangganSparePartController;
// use App\Http\Controllers\AdminPesananSparePartController;
use App\Http\Controllers\HomeServisController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\TeknisiController;
use App\Http\Controllers\PenugasanTeknisiController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminCabangController;
use App\Http\Controllers\OperasionalCabangController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\LayananServisController;
use App\Http\Controllers\DetailServisController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\MetodePembayaranController;
use App\Http\Controllers\MontirLapanganController;
use App\Http\Controllers\PelangganBookingController;
use App\Http\Controllers\PelangganKendaraanController;
use App\Http\Controllers\PelangganPembayaranController;
use App\Http\Controllers\PelangganRatingController;
use App\Http\Controllers\DashboardMontirLapanganController;
use App\Http\Controllers\PembayaranHomeServisController;
use App\Http\Controllers\LaporanCabangController;
use App\Http\Controllers\LaporanSuperAdminController;
use App\Http\Controllers\BookingOfflineController;

/*
|--------------------------------------------------------------------------
| FEAT-003: KOMISI TEKNISI
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\KomisiController;

/*
|--------------------------------------------------------------------------
| LOGIN DAN REGISTRASI
|--------------------------------------------------------------------------
*/

Route::get('/login', [LoginController::class, 'showLogin']);
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout']);

Route::get('/register', [RegistrasiController::class, 'showRegister']);
Route::post('/register', [RegistrasiController::class, 'register']);

/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('public.welcome');
});

Route::get('/layanan-publik', function () {
    $layanans = \App\Models\LayananServis::all();

    return view('public.layanan', compact('layanans'));
});

Route::get('/home-service-publik', function () {
    return view('public.home-service-publik');
});

// [DISABLED - Fitur penjualan sparepart online dihapus]
// Route::get('/sparepart-publik', function () {
//     return view('public.sparepart');
// });

/*
|--------------------------------------------------------------------------
| DASHBOARD UMUM DAN PELANGGAN
|--------------------------------------------------------------------------
*/



Route::middleware('role:1,2,3,4,5,6')->group(function () {
    Route::get('/dashboard', function () {
        return match ((int) session('role_id')) {
            1 => redirect('/dashboard-super-admin'),
            2 => redirect('/dashboard-admin-cabang'),
            3 => redirect('/dashboard-petugas-service'),
            4 => redirect('/dashboard-teknisi'),
            5 => redirect('/dashboard-montir-lapangan'),
            6 => redirect('/dashboard-pelanggan'),
            // [DISABLED - Role 9 & 10 terkait fitur sparepart online yang dihapus]
            // 9 => redirect('/dashboard-petugas-sparepart'),
            // 10 => redirect('/dashboard-petugas-pengiriman'),
            default => abort(403, 'Role tidak dikenal atau tidak aktif.'),
        };
    });
});


Route::middleware('role:6')->group(function () {
    Route::get('/dashboard-pelanggan', function () {
        return view('dashboard-pelanggan');
    });

    // [DISABLED - Fitur penjualan sparepart online dihapus]
    // Route::get('/pembayaran-sparepart/{id_order}', [
    //     \App\Http\Controllers\PelangganPembayaranController::class,
    //     'formSparePart'
    // ]);

    // Route::post('/pembayaran-sparepart/{id_order}', [
    //     \App\Http\Controllers\PelangganPembayaranController::class,
    //     'storeSparePart'
    // ]);

    // Form booking khusus pelanggan
    Route::get(
        '/booking-pelanggan/create',
        [PelangganBookingController::class, 'create']
    );

    // Menyimpan booking pelanggan
    Route::post(
        '/booking-pelanggan',
        [PelangganBookingController::class, 'store']
    );
    
    
Route::get('/booking-pelanggan', [
    \App\Http\Controllers\PelangganBookingController::class,
    'index'
]);

Route::middleware('role:6')->group(function () {
    Route::get('/pembayaran-pelanggan', [
        PelangganPembayaranController::class,
        'index'
    ]);
});

});

Route::get('/kendaraan-pelanggan', [
    PelangganKendaraanController::class, 'index'
]);

Route::get('/kendaraan-pelanggan/create', [
    PelangganKendaraanController::class, 'create'
]);

Route::post('/kendaraan-pelanggan', [
    PelangganKendaraanController::class, 'store'
]);

Route::delete('/kendaraan-pelanggan/{id}', [
    PelangganKendaraanController::class, 'destroy'
]);

// PEMBAYARAN PELANGGAN
Route::middleware('role:6')->group(function () {
    Route::get(
        '/pembayaran-pelanggan',
        [PelangganPembayaranController::class, 'index']
    );

    Route::post(
        '/pembayaran-pelanggan/{id_booking}',
        [PelangganPembayaranController::class, 'store']
    );
});


Route::middleware('role:1,2,3')->group(function () {
    Route::get(
        '/pengelolaan-booking',
        [\App\Http\Controllers\PengelolaanBookingController::class, 'index']
    )->name('pengelolaan-booking.index');

    Route::put(
        '/pengelolaan-booking/{id}',
        [\App\Http\Controllers\PengelolaanBookingController::class, 'update']
    )->name('pengelolaan-booking.update');
});


Route::middleware('role:1')->group(function () {
    Route::get('/dashboard-super-admin', function () {
        return view('dashboard-super-admin');
    });
});

// =====================================================
// HALAMAN LAYANAN SERVIS KHUSUS PELANGGAN
// =====================================================

Route::middleware('role:6')->group(function () {
    Route::get('/layanan-pelanggan', function () {
        $layanans = \App\Models\LayananServis::orderBy('nama_layanan')
            ->get();

        return view('pelanggan.layanan.index', compact('layanans'));
    });
});


// [DISABLED - Fitur penjualan sparepart online dihapus]
// Route::middleware('role:6')->group(function () {
//     Route::get(
//         '/order-pelanggan',
//         [OrderSparePartController::class, 'pesananPelanggan']
//     );
//
//     Route::get('/pembayaran-sparepart/{id_order}', [
//         \App\Http\Controllers\PelangganPembayaranController::class,
//         'formSparePart'
//     ]);
//
//     Route::post('/pembayaran-sparepart/{id_order}', [
//         \App\Http\Controllers\PelangganPembayaranController::class,
//         'storeSparePart'
//     ]);
// });

// RATING DAN ULASAN KHUSUS PELANGGAN
Route::middleware('role:6')->group(function () {
    Route::get('/rating-pelanggan', [
        PelangganRatingController::class,
        'index'
    ]);

    Route::post('/rating-pelanggan', [
        PelangganRatingController::class,
        'store'
    ]);

    Route::delete('/rating-pelanggan/{id}', [
        PelangganRatingController::class,
        'destroy'
    ]);
});


// [DISABLED - Fitur penjualan sparepart online dihapus]
// KATALOG, KERANJANG, DAN CHECKOUT SPARE PART PELANGGAN
// Route::middleware('role:6')->group(function () {
//     Route::get('/sparepart-pelanggan', [
//         PelangganSparePartController::class,
//         'index'
//     ]);
//
//     Route::post('/keranjang-sparepart', [
//         PelangganSparePartController::class,
//         'tambahKeranjang'
//     ]);
//
//     Route::get('/keranjang-sparepart', [
//         PelangganSparePartController::class,
//         'keranjang'
//     ]);
//
//     Route::delete('/keranjang-sparepart/{id}', [
//         PelangganSparePartController::class,
//         'hapusKeranjang'
//     ]);
//
//     Route::get('/checkout-sparepart', [
//         PelangganSparePartController::class,
//         'checkout'
//     ]);
//
//     Route::post('/checkout-sparepart', [
//         PelangganSparePartController::class,
//         'prosesCheckout'
//     ]);
//
//     Route::get('/checkout-sparepart/berhasil/{id}', [
//         PelangganSparePartController::class,
//         'pesananBerhasil'
//     ]);
// });




// [DISABLED - Fitur penjualan sparepart online dihapus]
// ADMIN - PENGELOLAAN PESANAN SPARE PART
// Route::middleware('role:1,2,9')->group(function () {
//     Route::get(
//         '/admin-pesanan-sparepart',
//         [AdminPesananSparePartController::class, 'index']
//     );
//
//     Route::put(
//         '/admin-pesanan-sparepart/{id}/status',
//         [AdminPesananSparePartController::class, 'updateStatus']
//     );
// });

/*
|--------------------------------------------------------------------------
| CRUD PENGGUNA - KHUSUS SUPER ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware('role:1')->group(function () {
    Route::get('/user', [UserController::class, 'index'])
        ->name('user.index');

    Route::get('/user/create', [UserController::class, 'create'])
        ->name('user.create');

    Route::post('/user', [UserController::class, 'store'])
        ->name('user.store');

    Route::get('/user/{id}/edit', [UserController::class, 'edit'])
        ->name('user.edit');

    Route::put('/user/{id}', [UserController::class, 'update'])
        ->name('user.update');

    Route::delete('/user/{id}', [UserController::class, 'destroy'])
        ->name('user.destroy');
});

// CRUD ROLE - khusus Super Admin
Route::middleware('role:1')->group(function () {
    Route::get('/role', [RoleController::class, 'index'])->name('role.index');
    Route::get('/role/create', [RoleController::class, 'create'])->name('role.create');
    Route::post('/role', [RoleController::class, 'store'])->name('role.store');
    Route::get('/role/{id}/edit', [RoleController::class, 'edit'])->name('role.edit');
    Route::put('/role/{id}', [RoleController::class, 'update'])->name('role.update');
    Route::delete('/role/{id}', [RoleController::class, 'destroy'])->name('role.destroy');
}); 

// CRUD ADMIN CABANG - khusus Super Admin
Route::middleware('role:1')->group(function () {
    Route::get('/admincabang', [AdminCabangController::class, 'index'])
        ->name('admincabang.index');

    Route::get('/admincabang/create', [AdminCabangController::class, 'create'])
        ->name('admincabang.create');

    Route::post('/admincabang', [AdminCabangController::class, 'store'])
        ->name('admincabang.store');

    Route::get('/admincabang/{id}/edit', [AdminCabangController::class, 'edit'])
        ->name('admincabang.edit');

    Route::put('/admincabang/{id}', [AdminCabangController::class, 'update'])
        ->name('admincabang.update');

    Route::delete('/admincabang/{id}', [AdminCabangController::class, 'destroy'])
        ->name('admincabang.destroy');
});


/*
|--------------------------------------------------------------------------
| CRUD CABANG
|--------------------------------------------------------------------------
*/

Route::middleware('role:1')->group(function () {
    Route::get('/cabang', [CabangController::class, 'index'])
        ->name('cabang.index');

    Route::get('/cabang/create', [CabangController::class, 'create'])
        ->name('cabang.create');

    Route::post('/cabang', [CabangController::class, 'store'])
        ->name('cabang.store');

    Route::get('/cabang/{id}/edit', [CabangController::class, 'edit'])
        ->name('cabang.edit');

    Route::put('/cabang/{id}', [CabangController::class, 'update'])
        ->name('cabang.update');

    Route::delete('/cabang/{id}', [CabangController::class, 'destroy'])
        ->name('cabang.destroy');
});

Route::middleware('role:1,2')->group(function () {
    Route::get('/operasional', [OperasionalCabangController::class, 'index'])
        ->name('operasional.index');

    Route::get('/operasional/create', [OperasionalCabangController::class, 'create'])
        ->name('operasional.create');

    Route::post('/operasional', [OperasionalCabangController::class, 'store'])
        ->name('operasional.store');

    Route::get('/operasional/{id}/edit', [OperasionalCabangController::class, 'edit'])
        ->name('operasional.edit');

    Route::put('/operasional/{id}', [OperasionalCabangController::class, 'update'])
        ->name('operasional.update');

    Route::delete('/operasional/{id}', [OperasionalCabangController::class, 'destroy'])
        ->name('operasional.destroy');
});


Route::middleware('role:1,2,3')->group(function () {
    Route::get('/pelanggan', [PelangganController::class, 'index'])
        ->name('pelanggan.index');

    Route::get('/pelanggan/create', [PelangganController::class, 'create'])
        ->name('pelanggan.create');

    Route::post('/pelanggan', [PelangganController::class, 'store'])
        ->name('pelanggan.store');

    Route::get('/pelanggan/{id}/edit', [PelangganController::class, 'edit'])
        ->name('pelanggan.edit');

    Route::put('/pelanggan/{id}', [PelangganController::class, 'update'])
        ->name('pelanggan.update');

    Route::delete('/pelanggan/{id}', [PelangganController::class, 'destroy'])
        ->name('pelanggan.destroy');
});


Route::middleware('role:1,2,3')->group(function () {
    Route::get('/kendaraan', [KendaraanController::class, 'index'])
        ->name('kendaraan.index');

    Route::get('/kendaraan/create', [KendaraanController::class, 'create'])
        ->name('kendaraan.create');

    Route::post('/kendaraan', [KendaraanController::class, 'store'])
        ->name('kendaraan.store');

    Route::get('/kendaraan/{id}/edit', [KendaraanController::class, 'edit'])
        ->name('kendaraan.edit');

    Route::put('/kendaraan/{id}', [KendaraanController::class, 'update'])
        ->name('kendaraan.update');

    Route::delete('/kendaraan/{id}', [KendaraanController::class, 'destroy'])
        ->name('kendaraan.destroy');
});

Route::redirect('/booking', '/pengelolaan-booking')->name('booking.redirect');

// LAYANAN SERVIS
Route::middleware('role:1,2,3')->group(function () {
    Route::resource('/layanan', \App\Http\Controllers\LayananServisController::class)
        ->except(['show']);
});

// DETAIL SERVIS
Route::middleware('role:1,2,3')->group(function () {
    Route::resource(
        '/detailservis',
        \App\Http\Controllers\DetailServisController::class
    )->except(['show']);
});

// PENUGASAN TEKNISI
Route::middleware('role:1,2,3')->group(function () {
    Route::resource(
        '/penugasan',
        \App\Http\Controllers\PenugasanTeknisiController::class
    )->except(['show']);
});

// DATA TEKNISI
Route::middleware('role:1,2')->group(function () {
    Route::resource(
        '/teknisi',
        \App\Http\Controllers\TeknisiController::class
    )->except(['show']);
});

// MONTIR LAPANGAN
Route::middleware('role:1,2')->group(function () {
    Route::resource(
        '/montirlapangan',
        \App\Http\Controllers\MontirLapanganController::class
    )->except(['show']);
});

// [DISABLED - Fitur penjualan sparepart online dihapus]
// KATEGORI SPAREPART
// Route::middleware('role:1,2,9')->group(function () {
//     Route::resource(
//         '/kategori-sparepart',
//         KategoriSparePartController::class
//     )->except(['show']);
// });

// [DISABLED - Fitur penjualan sparepart online dihapus]
// DATA SPAREPART
// Route::middleware('role:1,2,9')->group(function () {
//     Route::resource(
//         '/sparepart',
//         SparePartController::class
//     )->except(['show']);
// });

// HOME SERVICE
Route::middleware('role:1,2')->group(function () {
    Route::resource(
        '/homeservice',
        \App\Http\Controllers\HomeServisController::class
    )->except(['show']);
});


// [DISABLED - Fitur penjualan sparepart online dihapus]
// ORDER SPAREPART
// Route::middleware('role:1,2,9')->group(function () {
//     Route::resource(
//         '/order',
//         OrderSparePartController::class
//     )->except(['show']);
// });

// [DISABLED - Fitur penjualan sparepart online dihapus]
// ORDER DETAIL
// Route::middleware('role:1,2,9')->group(function () {
//     Route::resource(
//         '/orderdetail',
//         OrderDetailController::class
//     )->except(['show']);
// });

// [DISABLED - Fitur penjualan sparepart online dihapus]
// PENGIRIMAN
// Route::middleware('role:1,2,9')->group(function () {
//     Route::resource(
//         '/pengiriman',
//         PengirimanController::class
//     )->except(['show']);
// });

// [DISABLED - Fitur penjualan sparepart online dihapus]
// EKSPEDISI
// Route::middleware('role:1,2,9')->group(function () {
//     Route::resource(
//         '/ekspedisi',
//         EkspedisiController::class
//     )->except(['show']);
// });


/*
|--------------------------------------------------------------------------
| PEMBAYARAN ADMIN DAN PETUGAS SERVICE
|--------------------------------------------------------------------------
*/

Route::middleware('role:1,3')->group(function () {
    Route::resource(
        '/pembayaran',
        \App\Http\Controllers\PembayaranController::class
    )->except(['show']);
});

// METODE PEMBAYARAN
Route::resource(
    '/metodepembayaran',
    \App\Http\Controllers\MetodePembayaranController::class
)->except(['show']);

// PROMO
Route::resource(
    '/promo',
    \App\Http\Controllers\PromoController::class
)->except(['show']);

// RATING ADMIN
Route::resource(
    '/rating',
    \App\Http\Controllers\RatingController::class
)->except(['show']);

// DASHBOARD KHUSUS PETUGAS SERVICE
Route::middleware('role:3')->group(function () {
    Route::get('/dashboard-petugas-service', function () {
        return view('dashboard-petugas-service');
    });
});


    
/*
|--------------------------------------------------------------------------
| PEMBAYARAN HOME SERVICE
|--------------------------------------------------------------------------
| Akses untuk Super Admin, Admin Cabang, dan Petugas Service.
*/

Route::middleware('role:1,2,3')->group(function () {
    Route::get(
        '/pembayaran-home-service',
        [PembayaranHomeServisController::class, 'index']
    )->name('pembayaran-home-service.index');

    Route::get(
        '/pembayaran-home-service/create',
        [PembayaranHomeServisController::class, 'create']
    )->name('pembayaran-home-service.create');

    Route::post(
        '/pembayaran-home-service',
        [PembayaranHomeServisController::class, 'store']
    )->name('pembayaran-home-service.store');
});

// DASHBOARD KHUSUS ADMIN CABANG
Route::middleware('role:2')->group(function () {
    Route::get('/dashboard-admin-cabang', function () {
        return view('dashboard-admin-cabang');
    });
});

/*
|--------------------------------------------------------------------------
| FEAT-001: BOOKING OFFLINE — Admin Cabang (role:2)
|--------------------------------------------------------------------------
*/

Route::middleware('role:2')->group(function () {
    Route::get(
        '/booking-offline',
        [BookingOfflineController::class, 'index']
    )->name('booking-offline.index');

    Route::get(
        '/booking-offline/create',
        [BookingOfflineController::class, 'create']
    )->name('booking-offline.create');

    Route::post(
        '/booking-offline',
        [BookingOfflineController::class, 'store']
    )->name('booking-offline.store');

    Route::get(
        '/booking-offline/cari-pelanggan',
        [BookingOfflineController::class, 'cariPelanggan']
    )->name('booking-offline.cari-pelanggan');

    Route::get(
        '/booking-offline/cari-kendaraan',
        [BookingOfflineController::class, 'cariKendaraan']
    )->name('booking-offline.cari-kendaraan');

    // BARU: daftar teknisi aktif di cabang (untuk dropdown form)
    Route::get(
        '/booking-offline/teknisi-cabang',
        [BookingOfflineController::class, 'daftarTeknisi']
    )->name('booking-offline.teknisi-cabang');
});

/*
|--------------------------------------------------------------------------
| FEAT-004: LAPORAN CABANG — Admin Cabang (role:2)
|--------------------------------------------------------------------------
*/

Route::middleware('role:2')->group(function () {
    Route::get(
        '/laporan-cabang',
        [LaporanCabangController::class, 'index']
    )->name('laporan.cabang');

    Route::get(
        '/laporan-cabang/pdf',
        [LaporanCabangController::class, 'exportPdf']
    )->name('laporan.cabang.pdf');
});

/*
|--------------------------------------------------------------------------
| FEAT-004: LAPORAN EKSEKUTIF — Super Admin (role:1)
|--------------------------------------------------------------------------
*/

Route::middleware('role:1')->group(function () {
    Route::get(
        '/laporan-superadmin',
        [LaporanSuperAdminController::class, 'index']
    )->name('laporan.superadmin');

    Route::get(
        '/laporan-superadmin/pdf',
        [LaporanSuperAdminController::class, 'exportPdf']
    )->name('laporan.superadmin.pdf');
});


 // DASHBOARD KHUSUS TEKNISI
Route::middleware('role:4')->group(function () {
    Route::get(
        '/dashboard-teknisi',
        [\App\Http\Controllers\DashboardTeknisiController::class, 'index']
    )->name('dashboard.teknisi');

    Route::put(
        '/teknisi/penugasan/{id}/status',
        [\App\Http\Controllers\DashboardTeknisiController::class, 'updateStatus']
    )->name('teknisi.penugasan.status');
});

Route::middleware('role:4')->group(function () {
    Route::get(
        '/teknisi/rating',
        [\App\Http\Controllers\TeknisiRatingController::class, 'index']
    )->name('teknisi.rating.index');
});

// DASHBOARD DAN TUGAS MONTIR LAPANGAN

Route::middleware('role:5')->group(function () {
    Route::get(
        '/dashboard-montir-lapangan',
        [DashboardMontirLapanganController::class, 'index']
    )->name('montir-lapangan.dashboard');

    Route::get(
        '/montir-lapangan/tugas',
        [DashboardMontirLapanganController::class, 'tugas']
    )->name('montir-lapangan.tugas.index');

    Route::put(
        '/montir-lapangan/tugas/{id}/status',
        [DashboardMontirLapanganController::class, 'updateStatus']
    )->name('montir-lapangan.tugas.status');
});

// [DISABLED - Fitur penjualan sparepart online dihapus]
// DASHBOARD PETUGAS SPARE PART
// Route::middleware('role:9')->group(function () {
//     Route::get('/dashboard-petugas-sparepart', function () {
//         return view('dashboard-petugas-sparepart');
//     })->name('dashboard.petugas-sparepart');
// });

// [DISABLED - Fitur penjualan sparepart online dihapus]
// DASHBOARD PETUGAS PENGIRIMAN
// Route::middleware('role:10')->group(function () {
//     Route::get('/dashboard-petugas-pengiriman', function () {
//         return view('dashboard-petugas-pengiriman');
//     })->name('dashboard.petugas-pengiriman');
// });


/*
|--------------------------------------------------------------------------
| Laporan Pembayaran
|--------------------------------------------------------------------------
| Akses hanya untuk Super Admin dan Petugas Service.
*/
Route::middleware('role:1,3')->group(function () {
    Route::get('/laporan-pembayaran', [
        \App\Http\Controllers\LaporanPembayaranController::class,
        'index'
    ])->name('laporan-pembayaran.index');

    Route::get('/laporan-pembayaran/pdf', [
        \App\Http\Controllers\LaporanPembayaranController::class,
        'download'
    ])->name('laporan-pembayaran.download');
});


/*
|--------------------------------------------------------------------------
| PENGAJUAN HOME SERVICE PELANGGAN
|--------------------------------------------------------------------------
*/

Route::middleware('role:6')->group(function () {
    Route::get(
        '/home-service-pelanggan',
        [\App\Http\Controllers\PengajuanHomeServisController::class, 'create']
    )->name('pelanggan.home-service.create');

    Route::post(
        '/home-service-pelanggan',
        [\App\Http\Controllers\PengajuanHomeServisController::class, 'store']
    )->name('pelanggan.home-service.store');
});

/*
|--------------------------------------------------------------------------
| FEAT-002: LAPORAN SERVIS TEKNISI (role:4)
|--------------------------------------------------------------------------
*/

Route::middleware('role:4')->group(function () {
    Route::get(
        '/laporan-servis-teknisi',
        [\App\Http\Controllers\LaporanServisTeknisiController::class, 'index']
    )->name('laporan-servis-teknisi.index');

    Route::get(
        '/laporan-servis-teknisi/create/{id_penugasan}',
        [\App\Http\Controllers\LaporanServisTeknisiController::class, 'create']
    )->name('laporan-servis-teknisi.create');

    Route::post(
        '/laporan-servis-teknisi',
        [\App\Http\Controllers\LaporanServisTeknisiController::class, 'store']
    )->name('laporan-servis-teknisi.store');

    Route::get(
        '/laporan-servis-teknisi/{id}/edit',
        [\App\Http\Controllers\LaporanServisTeknisiController::class, 'edit']
    )->name('laporan-servis-teknisi.edit');

    Route::put(
        '/laporan-servis-teknisi/{id}',
        [\App\Http\Controllers\LaporanServisTeknisiController::class, 'update']
    )->name('laporan-servis-teknisi.update');

    Route::put(
        '/laporan-servis-teknisi/{id}/submit',
        [\App\Http\Controllers\LaporanServisTeknisiController::class, 'submit']
    )->name('laporan-servis-teknisi.submit');
});

/*
|--------------------------------------------------------------------------
| FEAT-002: VERIFIKASI LAPORAN (role:2 — Admin Cabang)
|--------------------------------------------------------------------------
*/

Route::middleware('role:2')->group(function () {
    Route::get(
        '/verifikasi-laporan',
        [\App\Http\Controllers\VerifikasiLaporanController::class, 'index']
    )->name('verifikasi-laporan.index');

    Route::get(
        '/verifikasi-laporan/{id}',
        [\App\Http\Controllers\VerifikasiLaporanController::class, 'show']
    )->name('verifikasi-laporan.show');

    Route::put(
        '/verifikasi-laporan/{id}/approve',
        [\App\Http\Controllers\VerifikasiLaporanController::class, 'setujui']
    )->name('verifikasi-laporan.setujui');

    Route::put(
        '/verifikasi-laporan/{id}/revisi',
        [\App\Http\Controllers\VerifikasiLaporanController::class, 'minta_revisi']
    )->name('verifikasi-laporan.minta-revisi');
});

/*
|--------------------------------------------------------------------------
| FEAT-002: LAPORAN SERVIS PELANGGAN (role:6)
|--------------------------------------------------------------------------
*/

Route::middleware('role:6')->group(function () {
    Route::get(
        '/laporan-servis-pelanggan',
        [\App\Http\Controllers\LaporanServisPelangganController::class, 'index']
    )->name('laporan-servis-pelanggan.index');

    Route::get(
        '/laporan-servis-pelanggan/{id}',
        [\App\Http\Controllers\LaporanServisPelangganController::class, 'show']
    )->name('laporan-servis-pelanggan.show');

    Route::get(
        '/laporan-servis-pelanggan/{id}/pdf',
        [\App\Http\Controllers\LaporanServisPelangganController::class, 'downloadPdf']
    )->name('laporan-servis-pelanggan.pdf');
});

/*
|--------------------------------------------------------------------------
| FEAT-002: LAPORAN SERVIS ADMIN CABANG — cetak offline (role:2)
|--------------------------------------------------------------------------
*/

Route::middleware('role:2')->group(function () {
    Route::get(
        '/admin/laporan-servis',
        [\App\Http\Controllers\LaporanServisPelangganController::class, 'indexAdmin']
    )->name('admin.laporan-servis.index');

    Route::get(
        '/admin/laporan-servis/{id}/pdf',
        [\App\Http\Controllers\LaporanServisPelangganController::class, 'downloadPdfAdmin']
    )->name('admin.laporan-servis.pdf');
});

/*
|--------------------------------------------------------------------------
| FEAT-005: PENGHARGAAN TEKNISI — Super Admin & Admin Cabang (role:1,2)
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\PenghargaanController;

Route::middleware('role:1,2')->group(function () {
    Route::get(
        '/penghargaan',
        [PenghargaanController::class, 'index']
    )->name('penghargaan.index');

    Route::post(
        '/penghargaan/generate',
        [PenghargaanController::class, 'generate']
    )->name('penghargaan.generate');
});

/*
|--------------------------------------------------------------------------
| FEAT-003: KONFIGURASI KOMISI — Super Admin (role:1)
|--------------------------------------------------------------------------
*/

Route::middleware('role:1')->group(function () {
    Route::get(
        '/komisi/konfigurasi',
        [KomisiController::class, 'indexKonfigurasi']
    )->name('komisi.konfigurasi.index');

    Route::get(
        '/komisi/konfigurasi/create',
        [KomisiController::class, 'createKonfigurasi']
    )->name('komisi.konfigurasi.create');

    Route::post(
        '/komisi/konfigurasi',
        [KomisiController::class, 'storeKonfigurasi']
    )->name('komisi.konfigurasi.store');
});

/*
|--------------------------------------------------------------------------
| FEAT-003: DATA KOMISI — Super Admin & Admin Cabang (role:1,2)
|--------------------------------------------------------------------------
*/

Route::middleware('role:1,2')->group(function () {
    Route::get(
        '/komisi',
        [KomisiController::class, 'indexKomisi']
    )->name('komisi.index');

    Route::put(
        '/komisi/{id}/bayar',
        [KomisiController::class, 'markDibayar']
    )->name('komisi.bayar');
});

/*
|--------------------------------------------------------------------------
| FEAT: KONFIRMASI PEMBAYARAN — Admin Cabang (role:2)
|--------------------------------------------------------------------------
| Admin Cabang dapat melihat daftar pembayaran Booking Servis dan
| Home Service yang berstatus "menunggu" di cabangnya, lalu
| meng-ACC (lunas) atau Menolak (gagal).
*/

use App\Http\Controllers\KonfirmasiPembayaranController;

Route::middleware('role:2')->group(function () {
    Route::get(
        '/konfirmasi-pembayaran',
        [KonfirmasiPembayaranController::class, 'index']
    )->name('konfirmasi-pembayaran.index');

    Route::post(
        '/konfirmasi-pembayaran/{id}/acc',
        [KonfirmasiPembayaranController::class, 'acc']
    )->name('konfirmasi-pembayaran.acc');

    Route::post(
        '/konfirmasi-pembayaran/{id}/tolak',
        [KonfirmasiPembayaranController::class, 'tolak']
    )->name('konfirmasi-pembayaran.tolak');
});

/*
|--------------------------------------------------------------------------
| TAHAP 3: DIAGNOSIS KERUSAKAN & ESTIMASI BIAYA
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\JenisKerusakanController;
use App\Http\Controllers\DiagnosisServisController;
use App\Http\Controllers\PersetujuanDiagnosisController;

// Master data jenis kerusakan — Super Admin & Admin Cabang (role:1,2)
Route::middleware('role:1,2')->group(function () {
    Route::resource('/jenis-kerusakan', JenisKerusakanController::class)->except(['show']);
});

// Diagnosis servis — Teknisi (role:4)
Route::middleware('role:4')->group(function () {
    Route::get('/diagnosis/buat/{id_penugasan}', [DiagnosisServisController::class, 'create'])->name('diagnosis.create');
    Route::post('/diagnosis', [DiagnosisServisController::class, 'store'])->name('diagnosis.store');
    Route::get('/diagnosis/{id}', [DiagnosisServisController::class, 'show'])->name('diagnosis.show');
    Route::get('/diagnosis/{id}/edit', [DiagnosisServisController::class, 'edit'])->name('diagnosis.edit');
    Route::put('/diagnosis/{id}', [DiagnosisServisController::class, 'update'])->name('diagnosis.update');
    Route::put('/diagnosis/{id}/ajukan', [DiagnosisServisController::class, 'ajukanPersetujuan'])->name('diagnosis.ajukan');
});

// Persetujuan diagnosis — Admin Cabang & Petugas Service (role:2,3)
Route::middleware('role:2,3')->group(function () {
    Route::get('/persetujuan-diagnosis', [PersetujuanDiagnosisController::class, 'index'])->name('persetujuan-diagnosis.index');
    Route::get('/persetujuan-diagnosis/{id}', [PersetujuanDiagnosisController::class, 'show'])->name('persetujuan-diagnosis.show');
    Route::put('/persetujuan-diagnosis/{id}/setujui', [PersetujuanDiagnosisController::class, 'setujui'])->name('persetujuan-diagnosis.setujui');
    Route::put('/persetujuan-diagnosis/item/{id_item}/toggle', [PersetujuanDiagnosisController::class, 'toggleItem'])->name('persetujuan-diagnosis.toggle-item');
    Route::put('/persetujuan-diagnosis/{id}/tolak', [PersetujuanDiagnosisController::class, 'tolak'])->name('persetujuan-diagnosis.tolak');
});

/*
|--------------------------------------------------------------------------
| TAHAP 4: GUDANG SPAREPART MULTICABANG
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\GudangSparepartController;
use App\Http\Controllers\PenggunaanSparepartController;

// Gudang — Admin Cabang (role:2) & Super Admin (role:1)
Route::middleware('role:1,2')->group(function () {
    Route::get('/gudang', [GudangSparepartController::class, 'index'])
        ->name('gudang.index');

    Route::get('/gudang/riwayat', [GudangSparepartController::class, 'riwayat'])
        ->name('gudang.riwayat');
});

// Stok masuk/keluar/penyesuaian — hanya Admin Cabang (role:2)
Route::middleware('role:2')->group(function () {
    Route::get('/gudang/stok-masuk', [GudangSparepartController::class, 'formStokMasuk'])
        ->name('gudang.stok-masuk');
    Route::post('/gudang/stok-masuk', [GudangSparepartController::class, 'storeStokMasuk'])
        ->name('gudang.stok-masuk.store');

    Route::get('/gudang/stok-keluar', [GudangSparepartController::class, 'formStokKeluar'])
        ->name('gudang.stok-keluar');
    Route::post('/gudang/stok-keluar', [GudangSparepartController::class, 'storeStokKeluar'])
        ->name('gudang.stok-keluar.store');

    Route::get('/gudang/penyesuaian', [GudangSparepartController::class, 'formPenyesuaian'])
        ->name('gudang.penyesuaian');
    Route::post('/gudang/penyesuaian', [GudangSparepartController::class, 'storePenyesuaian'])
        ->name('gudang.penyesuaian.store');

    Route::post('/gudang/set-stok-minimum', [GudangSparepartController::class, 'setStokMinimum'])
        ->name('gudang.set-stok-minimum');
});

// Penggunaan Sparepart — Teknisi (role:4)
Route::middleware('role:4')->group(function () {
    Route::get('/penggunaan-sparepart/{diagnosisId}', [PenggunaanSparepartController::class, 'create'])
        ->name('penggunaan-sparepart.create');
    Route::post('/penggunaan-sparepart', [PenggunaanSparepartController::class, 'store'])
        ->name('penggunaan-sparepart.store');
    Route::post('/penggunaan-sparepart/{id}/batalkan', [PenggunaanSparepartController::class, 'batalkan'])
        ->name('penggunaan-sparepart.batalkan');
});

/*
|--------------------------------------------------------------------------
| TAHAP 5: TAGIHAN DAN PEMBAYARAN SERVIS
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\TagihanServisController;
use App\Http\Controllers\PembayaranServisController;

// Tagihan Servis — role:1,2,3
Route::middleware('role:1,2,3')->group(function () {
    Route::get('/tagihan-servis', [TagihanServisController::class, 'index'])->name('tagihan-servis.index');
    Route::get('/tagihan-servis/hitung/{booking_id}', [TagihanServisController::class, 'hitung'])->name('tagihan-servis.hitung');
    Route::post('/tagihan-servis/finalisasi/{booking_id}', [TagihanServisController::class, 'finalisasi'])->name('tagihan-servis.finalisasi');
    Route::get('/tagihan-servis/{id}', [TagihanServisController::class, 'show'])->name('tagihan-servis.show');
});

// Pembayaran Servis form & store — role:2,3,6
Route::middleware('role:2,3,6')->group(function () {
    Route::get('/pembayaran-servis/{tagihan_id}', [PembayaranServisController::class, 'formBayar'])->name('pembayaran-servis.form');
    Route::post('/pembayaran-servis', [PembayaranServisController::class, 'store'])->name('pembayaran-servis.store');
});

// Kuitansi — role:1,2,3,6
Route::middleware('role:1,2,3,6')->group(function () {
    Route::get('/kuitansi/{id}', [PembayaranServisController::class, 'kuitansi'])->name('kuitansi.show');
    Route::get('/kuitansi/{id}/pdf', [PembayaranServisController::class, 'kuitansiPdf'])->name('kuitansi.pdf');
});

// Verifikasi & batalkan — role:2,3
Route::middleware('role:2,3')->group(function () {
    Route::put('/pembayaran-servis/{id}/verifikasi', [PembayaranServisController::class, 'verifikasi'])->name('pembayaran-servis.verifikasi');
    Route::put('/pembayaran-servis/{id}/batalkan', [PembayaranServisController::class, 'batalkan'])->name('pembayaran-servis.batalkan');
});

/*
|--------------------------------------------------------------------------
| TAHAP 6: LAPORAN SERVIS FORMAL
|--------------------------------------------------------------------------
*/

// Laporan formal pelanggan (role:6)
Route::middleware('role:6')->group(function () {
    Route::get('/laporan-servis-pelanggan/{id}/formal', [\App\Http\Controllers\LaporanServisPelangganController::class, 'showFormal'])->name('laporan-servis-pelanggan.formal');
    Route::get('/laporan-servis-pelanggan/{id}/pdf-formal', [\App\Http\Controllers\LaporanServisPelangganController::class, 'downloadPdfFormal'])->name('laporan-servis-pelanggan.pdf-formal');
});

// Laporan formal Admin Cabang (role:2)
Route::middleware('role:2')->group(function () {
    Route::get('/admin/laporan-servis/{id}/formal', [\App\Http\Controllers\LaporanServisPelangganController::class, 'showFormalAdmin'])->name('admin.laporan-servis.formal');
    Route::get('/admin/laporan-servis/{id}/pdf-formal', [\App\Http\Controllers\LaporanServisPelangganController::class, 'downloadPdfFormalAdmin'])->name('admin.laporan-servis.pdf-formal');
});

// Tagihan pelanggan — pelanggan berakun (role:6)
Route::middleware('role:6')->group(function () {
    Route::get('/tagihan-saya', [\App\Http\Controllers\TagihanServisController::class, 'indexPelanggan'])
        ->name('tagihan-servis.pelanggan');
});

/*
|--------------------------------------------------------------------------
| TAHAP 6: LAPORAN SERVIS FORMAL
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\LaporanServisFormalController;

Route::middleware('role:1,2,3,4,6')->group(function () {
    Route::get('/laporan-formal/{booking_id}', [LaporanServisFormalController::class, 'show'])
        ->name('laporan-formal.show');
    Route::get('/laporan-formal/{booking_id}/pdf', [LaporanServisFormalController::class, 'pdf'])
        ->name('laporan-formal.pdf');
});

/*
|--------------------------------------------------------------------------
| MASTER DATA SPAREPART — Super Admin & Admin Cabang (role:1,2)
|--------------------------------------------------------------------------
| Ini adalah manajemen master data sparepart (inventaris bengkel),
| BUKAN penjualan online. Penjualan online tetap dinonaktifkan.
*/

use App\Http\Controllers\SparePartController;
use App\Http\Controllers\KategoriSparePartController;

Route::middleware('role:1,2')->group(function () {
    // Master data sparepart
    Route::resource('/sparepart', SparePartController::class)->except(['show']);

    // Kategori sparepart
    Route::resource('/kategori-sparepart', KategoriSparePartController::class)->except(['show']);
});
