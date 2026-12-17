<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Penjualan;
use App\Models\Pembelian;
use App\Models\AjuanLimitKredit;
use App\Models\Barang;
use App\Models\BarangSatuan;
use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MobileOwnerController extends Controller
{
    /**
     * Dashboard Utama Owner
     */
    public function index(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();
        $kategoriSales = $request->input('kategori_sales', 'non_canvas');

        // 1. Penjualan
        $salesTodayQuery = Penjualan::where('batal', 0)->whereDate('tanggal', $today);
        $salesMonthQuery = Penjualan::where('batal', 0)->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);

        if ($kategoriSales === 'canvas') {
            $salesTodayQuery->whereHas('sales', function ($q) {
                $q->where('is_kanvas', 1);
            });
            $salesMonthQuery->whereHas('sales', function ($q) {
                $q->where('is_kanvas', 1);
            });
        } elseif ($kategoriSales === 'non_canvas') {
            $salesTodayQuery->where(function ($q) {
                $q->whereHas('sales', function ($sq) {
                    $sq->where(function ($k) {
                        $k->where('is_kanvas', 0)->orWhereNull('is_kanvas');
                    });
                })->orWhereNull('kode_sales');
            });
            $salesMonthQuery->where(function ($q) {
                $q->whereHas('sales', function ($sq) {
                    $sq->where(function ($k) {
                        $k->where('is_kanvas', 0)->orWhereNull('is_kanvas');
                    });
                })->orWhereNull('kode_sales');
            });
        }

        $salesToday = (float) $salesTodayQuery->sum('grand_total');
        $salesMonth = (float) $salesMonthQuery->sum('grand_total');

        // 2. Pembelian
        $purchaseToday = (float) Pembelian::whereDate('tanggal', $today)->sum('grand_total');
        $purchaseMonth = (float) Pembelian::whereBetween('tanggal', [$startOfMonth, $endOfMonth])->sum('grand_total');

        // 3. Setoran / Pembayaran Masuk (Cash + Transfer + Giro)
        // Today
        $payCashTodayQuery = DB::table('penjualan_pembayaran')->whereDate('tanggal', $today);
        $payTransferTodayQuery = DB::table('penjualan_pembayaran_transfer')->whereDate('tanggal', $today);
        $payGiroTodayQuery = DB::table('penjualan_pembayaran_giro')->whereDate('tanggal', $today);

        // Month
        $payCashMonthQuery = DB::table('penjualan_pembayaran')->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);
        $payTransferMonthQuery = DB::table('penjualan_pembayaran_transfer')->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);
        $payGiroMonthQuery = DB::table('penjualan_pembayaran_giro')->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);

        if ($kategoriSales === 'canvas') {
            $payCashTodayQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran.kode_sales')->where('users.is_kanvas', 1);
            });
            $payTransferTodayQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_transfer.kode_sales')->where('users.is_kanvas', 1);
            });
            $payGiroTodayQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_giro.kode_sales')->where('users.is_kanvas', 1);
            });

            $payCashMonthQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran.kode_sales')->where('users.is_kanvas', 1);
            });
            $payTransferMonthQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_transfer.kode_sales')->where('users.is_kanvas', 1);
            });
            $payGiroMonthQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_giro.kode_sales')->where('users.is_kanvas', 1);
            });
        } elseif ($kategoriSales === 'non_canvas') {
            $payCashTodayQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
            $payTransferTodayQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_transfer.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
            $payGiroTodayQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_giro.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });

            $payCashMonthQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
            $payTransferMonthQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_transfer.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
            $payGiroMonthQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan_pembayaran_giro.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
        }

        $payCashToday = (float) $payCashTodayQuery->sum('jumlah');
        $payTransferToday = (float) $payTransferTodayQuery->sum('jumlah');
        $payGiroToday = (float) $payGiroTodayQuery->sum('jumlah');
        $paymentsToday = $payCashToday + $payTransferToday + $payGiroToday;

        $payCashMonth = (float) $payCashMonthQuery->sum('jumlah');
        $payTransferMonth = (float) $payTransferMonthQuery->sum('jumlah');
        $payGiroMonth = (float) $payGiroMonthQuery->sum('jumlah');
        $paymentsMonth = $payCashMonth + $payTransferMonth + $payGiroMonth;

        // 4. Laba Kotor Bulan Ini
        $salesReturnMonthQuery = DB::table('retur_penjualan')
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);

        $hppGrossMonthQuery = DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.no_faktur', '=', 'penjualan.no_faktur')
            ->where('penjualan.batal', 0)
            ->whereBetween('penjualan.tanggal', [$startOfMonth, $endOfMonth])
            ->where('penjualan_detail.is_promo', 0);

        $hppReturnMonthQuery = DB::table('retur_penjualan_detail')
            ->join('retur_penjualan', 'retur_penjualan_detail.no_retur', '=', 'retur_penjualan.no_retur')
            ->join('barang_satuan', 'retur_penjualan_detail.id_satuan', '=', 'barang_satuan.id')
            ->whereBetween('retur_penjualan.tanggal', [$startOfMonth, $endOfMonth]);

        if ($kategoriSales === 'canvas') {
            $salesReturnMonthQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'retur_penjualan.kode_sales')->where('users.is_kanvas', 1);
            });
            $hppGrossMonthQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan.kode_sales')->where('users.is_kanvas', 1);
            });
            $hppReturnMonthQuery->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'retur_penjualan.kode_sales')->where('users.is_kanvas', 1);
            });
        } elseif ($kategoriSales === 'non_canvas') {
            $salesReturnMonthQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'retur_penjualan.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
            $hppGrossMonthQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'penjualan.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('penjualan.kode_sales');
            });
            $hppReturnMonthQuery->where(function ($q) {
                $q->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))->from('users')->whereColumn('users.nik', 'retur_penjualan.kode_sales')->where('users.is_kanvas', 0);
                })->orWhereNull('kode_sales');
            });
        }

        $salesReturnMonth = (float) $salesReturnMonthQuery->sum('total');
        $salesNetMonth = $salesMonth - $salesReturnMonth;

        $hppGrossMonth = (float) $hppGrossMonthQuery->select(DB::raw('SUM(penjualan_detail.qty * penjualan_detail.harga_pokok) as total_hpp'))->first()->total_hpp ?? 0;

        $hppReturnMonth = (float) $hppReturnMonthQuery->select(DB::raw('SUM(retur_penjualan_detail.qty * barang_satuan.harga_pokok) as total_hpp'))->first()->total_hpp ?? 0;

        if ($hppReturnMonth == 0 && $salesReturnMonth > 0 && $salesMonth > 0) {
            $hppReturnMonth = $salesReturnMonth * ($hppGrossMonth / $salesMonth);
        }
        $hppNetMonth = $hppGrossMonth - $hppReturnMonth;
        $profitMonth = $salesNetMonth - $hppNetMonth;

        // 5. Counts
        $lowStockCount = Barang::where('status', 1)->whereColumn('stok', '<=', 'stok_min')->count();
        $pendingApprovalsCount = AjuanLimitKredit::where('status', 'pending')->count();
        $pendingPelangganCount = Pelanggan::where(function($q) {
            $q->whereNull('approve')->orWhere('approve', 0);
        })->count();

        // 6. Top Pencapaian Sales Bulan Ini (Top 5)
        $salesListQuery = \App\Models\User::salesmen()
            ->where('status', '1');

        if ($kategoriSales === 'canvas') {
            $salesListQuery->where('is_kanvas', 1);
        } elseif ($kategoriSales === 'non_canvas') {
            $salesListQuery->where(function ($q) {
                $q->where('is_kanvas', 0)->orWhereNull('is_kanvas');
            });
        }

        $salesList = $salesListQuery->get();

        $topSales = [];
        foreach ($salesList as $sales) {
            $totalSales = (float) Penjualan::where('kode_sales', $sales->nik)
                ->where('batal', 0)
                ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
                ->sum('grand_total');

            $invoiceCount = Penjualan::where('kode_sales', $sales->nik)
                ->where('batal', 0)
                ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
                ->count();

            $visitCount = \App\Models\PenjualanCheckin::where('kode_sales', $sales->nik)
                ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
                ->count();

            $topSales[] = [
                'name' => $sales->name,
                'nik' => $sales->nik,
                'total_sales' => $totalSales,
                'invoice_count' => $invoiceCount,
                'visit_count' => $visitCount,
            ];
        }

        // Sort by total_sales descending
        usort($topSales, function ($a, $b) {
            return $b['total_sales'] <=> $a['total_sales'];
        });

        // Take top 5
        $topSales = array_slice($topSales, 0, 5);

        return view('mobile.owner.dashboard', compact(
            'salesToday', 'salesMonth', 'purchaseToday', 'purchaseMonth', 
            'paymentsToday', 'paymentsMonth', 'profitMonth', 
            'lowStockCount', 'pendingApprovalsCount', 'pendingPelangganCount',
            'topSales'
        ));
    }

    /**
     * Halaman Stok Menipis
     */
    public function lowStock()
    {
        $lowStockItems = Barang::with('satuans')
            ->where('status', 1)
            ->whereColumn('stok', '<=', 'stok_min')
            ->orderBy('stok', 'asc')
            ->get();

        return view('mobile.owner.low_stock', compact('lowStockItems'));
    }

    /**
     * Halaman Antrean Persetujuan Limit
     */
    public function pendingApproval()
    {
        $ajuans = AjuanLimitKredit::with(['pelanggan', 'requester'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('mobile.owner.pending_approval', compact('ajuans'));
    }

    /**
     * Approve Limit Kredit via Mobile
     */
    public function approveLimit(Request $request, $id)
    {
        $ajuan = AjuanLimitKredit::findOrFail($id);

        if (!$ajuan->isPending()) {
            return back()->with('error', 'Ajuan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($ajuan, $request) {
            $ajuan->pelanggan->update([
                'limit_pelanggan' => $ajuan->limit_baru,
            ]);

            $ajuan->update([
                'status'       => 'approved',
                'catatan_admin' => $request->catatan_admin,
                'approved_by'  => Auth::id(),
                'approved_at'  => now(),
            ]);
        });

        return redirect()->route('mobile.owner.pending-approval')
            ->with('success', 'Ajuan limit kredit pelanggan berhasil disetujui.');
    }

    /**
     * Reject Limit Kredit via Mobile
     */
    public function rejectLimit(Request $request, $id)
    {
        $request->validate([
            'catatan_admin' => 'required|string|max:500',
        ], [
            'catatan_admin.required' => 'Catatan penolakan wajib diisi.',
        ]);

        $ajuan = AjuanLimitKredit::findOrFail($id);

        if (!$ajuan->isPending()) {
            return back()->with('error', 'Ajuan ini sudah diproses sebelumnya.');
        }

        $ajuan->update([
            'status'        => 'rejected',
            'catatan_admin' => $request->catatan_admin,
            'approved_by'   => Auth::id(),
            'approved_at'   => now(),
        ]);

        return redirect()->route('mobile.owner.pending-approval')
            ->with('success', 'Ajuan limit kredit pelanggan telah ditolak.');
    }

    /**
     * Halaman Laba Rugi Mobile
     */
    public function labaRugi(Request $request)
    {
        // Explicitly block sales and spv sales roles from accessing laba rugi financial metrics
        $role = strtolower(Auth::user()->role ?? '');
        if (in_array($role, ['sales', 'spv sales'])) {
            abort(403, 'Akses ditolak. Anda tidak diizinkan melihat Laporan Laba Rugi.');
        }

        $tanggal_mulai = $request->input('tanggal_mulai', date('Y-m-01'));
        $tanggal_akhir = $request->input('tanggal_akhir', date('Y-m-t'));

        // 1. Penjualan Kotor
        $salesGross = (float) DB::table('penjualan_detail as d')
            ->join('penjualan as p', 'p.no_faktur', '=', 'd.no_faktur')
            ->where('p.batal', 0)
            ->where('d.is_promo', 0)
            ->whereBetween('p.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->sum(DB::raw('(d.qty * d.harga) - d.total_diskon'));

        // 2. Retur Penjualan (scoped to return date and joined to barang to match Format 2 & 3)
        $salesReturn = (float) DB::table('retur_penjualan_detail as rpd')
            ->join('retur_penjualan as rp', 'rp.no_retur', '=', 'rpd.no_retur')
            ->join('barang as b', 'b.kode_barang', '=', 'rpd.kode_barang')
            ->whereBetween('rp.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->sum(DB::raw('rpd.subtotal_retur - COALESCE(rpd.total_diskon_rupiah, 0)'));

        // 3. Penjualan Bersih
        $salesNet = $salesGross - $salesReturn;

        // 4. HPP Penjualan (qty * harga_pokok)
        $hppGross = (float) DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.no_faktur', '=', 'penjualan.no_faktur')
            ->where('penjualan.batal', 0)
            ->whereBetween('penjualan.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->where('penjualan_detail.is_promo', 0)
            ->select(DB::raw('SUM(penjualan_detail.qty * penjualan_detail.harga_pokok) as total_hpp'))
            ->first()->total_hpp ?? 0;

        // 5. HPP Retur Penjualan (scoped to return date, joined to barang to match Format 2 & 3)
        $hppReturn = (float) DB::table('retur_penjualan_detail as rpd')
            ->join('retur_penjualan as rp', 'rp.no_retur', '=', 'rpd.no_retur')
            ->join('barang as b', 'b.kode_barang', '=', 'rpd.kode_barang')
            ->leftJoin('barang_satuan as bs', 'bs.id', '=', 'rpd.id_satuan')
            ->whereBetween('rp.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->sum(DB::raw('rpd.qty * COALESCE(bs.harga_pokok, 0)'));

        // 6. HPP Bersih
        $hppNet = $hppGross - $hppReturn;

        // 7. Laba Kotor
        $profit = $salesNet - $hppNet;

        // 8. Margin Laba
        $marginPercent = $salesNet > 0 ? ($profit / $salesNet) * 100 : 0;

        // Breakdown Per Tanggal & Per Sales
        $dailyBreakdown = [];
        $salesBreakdown = [];

        $penjualanList = DB::table('penjualan_detail as d')
            ->join('penjualan as p', 'p.no_faktur', '=', 'd.no_faktur')
            ->where('p.batal', 0)
            ->where('d.is_promo', 0)
            ->whereBetween('p.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->select(
                'p.no_faktur',
                'p.tanggal',
                'p.kode_sales',
                DB::raw('SUM((d.qty * d.harga) - d.total_diskon) as total_invoice')
            )
            ->groupBy('p.no_faktur', 'p.tanggal', 'p.kode_sales')
            ->get();

        $penjualanHppList = DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.no_faktur', '=', 'penjualan.no_faktur')
            ->where('penjualan.batal', 0)
            ->whereBetween('penjualan.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->where('penjualan_detail.is_promo', 0)
            ->select('penjualan.no_faktur', DB::raw('SUM(penjualan_detail.qty * penjualan_detail.harga_pokok) as total_hpp'))
            ->groupBy('penjualan.no_faktur')
            ->get()->keyBy('no_faktur');

        $returList = DB::table('retur_penjualan_detail as rpd')
            ->join('retur_penjualan as rp', 'rp.no_retur', '=', 'rpd.no_retur')
            ->join('barang as b', 'b.kode_barang', '=', 'rpd.kode_barang')
            ->leftJoin('penjualan as p', 'p.no_faktur', '=', 'rp.no_faktur')
            ->whereBetween('rp.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->select(
                'rp.no_retur',
                'rp.tanggal as return_date',
                'p.kode_sales',
                DB::raw('SUM(rpd.subtotal_retur - COALESCE(rpd.total_diskon_rupiah, 0)) as total_return')
            )
            ->groupBy('rp.no_retur', 'rp.tanggal', 'p.kode_sales')
            ->get();

        $returHppList = DB::table('retur_penjualan_detail as rpd')
            ->join('retur_penjualan as rp', 'rp.no_retur', '=', 'rpd.no_retur')
            ->join('barang as b', 'b.kode_barang', '=', 'rpd.kode_barang')
            ->leftJoin('barang_satuan as bs', 'bs.id', '=', 'rpd.id_satuan')
            ->whereBetween('rp.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->select(
                'rp.no_retur',
                DB::raw('SUM(rpd.qty * COALESCE(bs.harga_pokok, 0)) as total_hpp_return')
            )
            ->groupBy('rp.no_retur')
            ->get()->keyBy('no_retur');

        $users = \App\Models\User::pluck('name', 'nik');

        foreach ($penjualanList as $p) {
            $date = $p->tanggal;
            $salesNik = $p->kode_sales ?: 'UMUM';
            $salesName = $users[$salesNik] ?? ($salesNik == 'UMUM' ? 'Tanpa Sales' : $salesNik);
            $hpp = $penjualanHppList[$p->no_faktur]->total_hpp ?? 0;
            
            if (!isset($dailyBreakdown[$date])) $dailyBreakdown[$date] = ['salesGross' => 0, 'salesReturn' => 0, 'hppGross' => 0, 'hppReturn' => 0];
            $dailyBreakdown[$date]['salesGross'] += $p->total_invoice;
            $dailyBreakdown[$date]['hppGross'] += $hpp;

            if (!isset($salesBreakdown[$salesName])) $salesBreakdown[$salesName] = ['salesGross' => 0, 'salesReturn' => 0, 'hppGross' => 0, 'hppReturn' => 0];
            $salesBreakdown[$salesName]['salesGross'] += $p->total_invoice;
            $salesBreakdown[$salesName]['hppGross'] += $hpp;
        }

        foreach ($returList as $r) {
            $date = $r->return_date;
            $salesNik = $r->kode_sales ?: 'UMUM';
            $salesName = $users[$salesNik] ?? ($salesNik == 'UMUM' ? 'Tanpa Sales' : $salesNik);
            $hpp = $returHppList[$r->no_retur]->total_hpp_return ?? 0;
            
            if (!isset($dailyBreakdown[$date])) $dailyBreakdown[$date] = ['salesGross' => 0, 'salesReturn' => 0, 'hppGross' => 0, 'hppReturn' => 0];
            $dailyBreakdown[$date]['salesReturn'] += $r->total_return;
            $dailyBreakdown[$date]['hppReturn'] += $hpp;

            if (!isset($salesBreakdown[$salesName])) $salesBreakdown[$salesName] = ['salesGross' => 0, 'salesReturn' => 0, 'hppGross' => 0, 'hppReturn' => 0];
            $salesBreakdown[$salesName]['salesReturn'] += $r->total_return;
            $salesBreakdown[$salesName]['hppReturn'] += $hpp;
        }

        $processBreakdown = function(&$array) {
            foreach ($array as $k => $v) {
                $netSales = $v['salesGross'] - $v['salesReturn'];
                $netHpp = $v['hppGross'] - $v['hppReturn'];
                $prof = $netSales - $netHpp;
                $array[$k]['netSales'] = $netSales;
                $array[$k]['netHpp'] = $netHpp;
                $array[$k]['profit'] = $prof;
                $array[$k]['margin'] = $netSales > 0 ? ($prof / $netSales) * 100 : 0;
            }
        };

        $processBreakdown($dailyBreakdown);
        $processBreakdown($salesBreakdown);

        krsort($dailyBreakdown);
        uasort($salesBreakdown, function($a, $b) { return $b['profit'] <=> $a['profit']; });

        // Supplier-wise query logic
        $supplierNames = \App\Models\Supplier::pluck('nama_supplier', 'kode_supplier')->toArray();
        
        $itemSalesQuery = DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.no_faktur', '=', 'penjualan.no_faktur')
            ->join('barang', 'penjualan_detail.kode_barang', '=', 'barang.kode_barang')
            ->leftJoin('barang_satuan', 'penjualan_detail.satuan_id', '=', 'barang_satuan.id')
            ->where('penjualan.batal', 0)
            ->whereBetween('penjualan.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->where('penjualan_detail.is_promo', 0)
            ->select(
                'barang.kode_supplier',
                'barang.kode_barang',
                'barang.nama_barang',
                'barang_satuan.satuan',
                DB::raw('SUM(penjualan_detail.qty) as total_qty'),
                DB::raw('SUM(penjualan_detail.total) as total_sales'),
                DB::raw('SUM(penjualan_detail.qty * penjualan_detail.harga_pokok) as total_hpp')
            )
            ->groupBy('barang.kode_supplier', 'barang.kode_barang', 'barang.nama_barang', 'barang_satuan.satuan')
            ->get();
        
        $itemReturnsQuery = DB::table('retur_penjualan_detail')
            ->join('retur_penjualan', 'retur_penjualan_detail.no_retur', '=', 'retur_penjualan.no_retur')
            ->join('barang', 'retur_penjualan_detail.kode_barang', '=', 'barang.kode_barang')
            ->leftJoin('barang_satuan', 'retur_penjualan_detail.id_satuan', '=', 'barang_satuan.id')
            ->whereBetween('retur_penjualan.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->select(
                'barang.kode_supplier',
                'barang.kode_barang',
                DB::raw('SUM(retur_penjualan_detail.qty) as total_qty'),
                DB::raw('SUM(retur_penjualan_detail.subtotal_retur - COALESCE(retur_penjualan_detail.total_diskon_rupiah, 0)) as total_return'),
                DB::raw('SUM(retur_penjualan_detail.qty * barang_satuan.harga_pokok) as total_hpp_return')
            )
            ->groupBy('barang.kode_supplier', 'barang.kode_barang')
            ->get()
            ->keyBy(function($item) {
                return $item->kode_supplier . '_' . $item->kode_barang;
            });

        $returnsBySupplier = DB::table('retur_penjualan_detail')
            ->join('retur_penjualan', 'retur_penjualan_detail.no_retur', '=', 'retur_penjualan.no_retur')
            ->join('barang', 'retur_penjualan_detail.kode_barang', '=', 'barang.kode_barang')
            ->leftJoin('barang_satuan', 'retur_penjualan_detail.id_satuan', '=', 'barang_satuan.id')
            ->whereBetween('retur_penjualan.tanggal', [$tanggal_mulai, $tanggal_akhir])
            ->select(
                'barang.kode_supplier',
                DB::raw('SUM(retur_penjualan_detail.subtotal_retur - COALESCE(retur_penjualan_detail.total_diskon_rupiah, 0)) as total_return'),
                DB::raw('SUM(retur_penjualan_detail.qty * barang_satuan.harga_pokok) as total_hpp_return')
            )
            ->groupBy('barang.kode_supplier')
            ->get()
            ->keyBy('kode_supplier');

        $supplierBreakdown = [];

        foreach ($itemSalesQuery as $sale) {
            $supCode = $sale->kode_supplier ?: 'TANPA_SUPPLIER';
            $supName = $supplierNames[$sale->kode_supplier] ?? ($sale->kode_supplier ? $sale->kode_supplier : 'Tanpa Supplier');
            
            if (!isset($supplierBreakdown[$supCode])) {
                $supplierBreakdown[$supCode] = [
                    'name' => $supName,
                    'salesGross' => 0,
                    'salesReturn' => 0,
                    'hppGross' => 0,
                    'hppReturn' => 0,
                    'items' => []
                ];
            }
            
            $supplierBreakdown[$supCode]['salesGross'] += $sale->total_sales;
            $supplierBreakdown[$supCode]['hppGross'] += $sale->total_hpp;
            
            $retKey = $sale->kode_supplier . '_' . $sale->kode_barang;
            $retQty = 0;
            $retVal = 0;
            $retHpp = 0;
            if (isset($itemReturnsQuery[$retKey])) {
                $retItem = $itemReturnsQuery[$retKey];
                $retQty = $retItem->total_qty;
                $retVal = $retItem->total_return;
                $retHpp = $retItem->total_hpp_return;
            }
            
            $itemNetSales = $sale->total_sales - $retVal;
            $itemNetHpp = $sale->total_hpp - $retHpp;
            $itemProfit = $itemNetSales - $itemNetHpp;
            $itemMargin = $itemNetSales > 0 ? ($itemProfit / $itemNetSales) * 100 : 0;
            
            $supplierBreakdown[$supCode]['items'][] = [
                'kode_barang' => $sale->kode_barang,
                'nama_barang' => $sale->nama_barang,
                'satuan' => $sale->satuan ?: 'PCS',
                'qty_sales' => $sale->total_qty,
                'qty_return' => $retQty,
                'netSales' => $itemNetSales,
                'netHpp' => $itemNetHpp,
                'profit' => $itemProfit,
                'margin' => $itemMargin
            ];
        }

        foreach ($returnsBySupplier as $code => $ret) {
            $supCode = $code ?: 'TANPA_SUPPLIER';
            $supName = $supplierNames[$code] ?? ($code ? $code : 'Tanpa Supplier');
            
            if (!isset($supplierBreakdown[$supCode])) {
                $supplierBreakdown[$supCode] = [
                    'name' => $supName,
                    'salesGross' => 0,
                    'salesReturn' => 0,
                    'hppGross' => 0,
                    'hppReturn' => 0,
                    'items' => []
                ];
            }
            
            $supplierBreakdown[$supCode]['salesReturn'] += $ret->total_return;
            $supplierBreakdown[$supCode]['hppReturn'] += $ret->total_hpp_return;
        }

        foreach ($supplierBreakdown as $code => &$data) {
            $supNetSales = $data['salesGross'] - $data['salesReturn'];
            $supNetHpp = $data['hppGross'] - $data['hppReturn'];
            $supProfit = $supNetSales - $supNetHpp;
            $supMargin = $supNetSales > 0 ? ($supProfit / $supNetSales) * 100 : 0;
            
            $data['netSales'] = $supNetSales;
            $data['netHpp'] = $supNetHpp;
            $data['profit'] = $supProfit;
            $data['margin'] = $supMargin;
            
            usort($data['items'], function($a, $b) {
                return $b['netSales'] <=> $a['netSales'];
            });
        }
        unset($data);

        uasort($supplierBreakdown, function($a, $b) {
            return $b['profit'] <=> $a['profit'];
        });

        return view('mobile.owner.laba_rugi', compact(
            'tanggal_mulai', 'tanggal_akhir',
            'salesGross', 'salesReturn', 'salesNet',
            'hppGross', 'hppReturn', 'hppNet',
            'profit', 'marginPercent',
            'dailyBreakdown', 'salesBreakdown', 'supplierBreakdown'
        ));
    }

    /**
     * Laporan Pencapaian Sales Mobile
     */
    public function salesAchievement(Request $request)
    {
        $tanggal_mulai = $request->input('tanggal_mulai', date('Y-m-01'));
        $tanggal_akhir = $request->input('tanggal_akhir', date('Y-m-d'));

        \Illuminate\Support\Facades\Log::info('salesAchievement request parameters', [
            'url' => $request->fullUrl(),
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_akhir' => $tanggal_akhir,
        ]);

        \Illuminate\Support\Facades\DB::enableQueryLog();

        // Query sales users
        $salesList = \App\Models\User::salesmen()
            ->where('status', '1')
            ->get();

        $achievements = [];
        foreach ($salesList as $sales) {
            $totalSales = (float) Penjualan::where('kode_sales', $sales->nik)
                ->where('batal', 0)
                ->whereBetween('tanggal', [$tanggal_mulai, $tanggal_akhir])
                ->sum('grand_total');

            $invoiceCount = Penjualan::where('kode_sales', $sales->nik)
                ->where('batal', 0)
                ->whereBetween('tanggal', [$tanggal_mulai, $tanggal_akhir])
                ->count();

            $visitCount = \App\Models\PenjualanCheckin::where('kode_sales', $sales->nik)
                ->whereBetween('tanggal', [$tanggal_mulai, $tanggal_akhir])
                ->count();

            $achievements[] = [
                'name' => $sales->name,
                'nik' => $sales->nik,
                'total_sales' => $totalSales,
                'invoice_count' => $invoiceCount,
                'visit_count' => $visitCount,
            ];
        }

        // Sort by total_sales descending
        usort($achievements, function ($a, $b) {
            return $b['total_sales'] <=> $a['total_sales'];
        });

        \Illuminate\Support\Facades\Log::info('salesAchievement query log', [
            'queries' => \Illuminate\Support\Facades\DB::getQueryLog(),
            'achievements' => $achievements,
        ]);

        return view('mobile.owner.sales_achievement', compact('achievements', 'tanggal_mulai', 'tanggal_akhir'));
    }

    /**
     * Laporan Kunjungan Sales Mobile
     */
    public function salesVisits(Request $request)
    {
        $tanggal_mulai = $request->input('tanggal_mulai', date('Y-m-d'));
        $tanggal_akhir = $request->input('tanggal_akhir', date('Y-m-d'));
        $selected_sales = $request->input('kode_sales', '');

        $query = \App\Models\PenjualanCheckin::with(['sales', 'pelanggan.wilayah'])
            ->whereBetween('tanggal', [$tanggal_mulai, $tanggal_akhir]);

        if ($selected_sales !== '') {
            $query->where('kode_sales', $selected_sales);
        }

        $visits = $query->orderBy('checkin', 'desc')->paginate(20)->appends($request->query());

        $salesmen = \App\Models\User::salesmen()
            ->where('status', '1')
            ->orderBy('name')
            ->get();

        return view('mobile.owner.sales_visits', compact('visits', 'salesmen', 'tanggal_mulai', 'tanggal_akhir', 'selected_sales'));
    }

    /**
     * Halaman Antrean Persetujuan Pelanggan Baru
     */
    public function pendingPelanggan()
    {
        $pendingCustomers = Pelanggan::with(['wilayah', 'subWilayah'])
            ->where(function($q) {
                $q->whereNull('approve')->orWhere('approve', 0);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return view('mobile.owner.pending_pelanggan', compact('pendingCustomers'));
    }

    /**
     * Setujui Pendaftaran Pelanggan Baru
     */
    public function approvePelanggan($kode_pelanggan)
    {
        $pelanggan = Pelanggan::findOrFail($kode_pelanggan);
        $pelanggan->update([
            'approve' => 1,
            'status' => 1,
        ]);

        return redirect()->route('mobile.owner.pending-pelanggan')
            ->with('success', "Pelanggan '{$pelanggan->nama_pelanggan}' berhasil disetujui!");
    }

    /**
     * Tolak Pendaftaran Pelanggan Baru
     */
    public function rejectPelanggan($kode_pelanggan)
    {
        $pelanggan = Pelanggan::findOrFail($kode_pelanggan);
        $pelanggan->update([
            'approve' => 2,
        ]);

        return redirect()->route('mobile.owner.pending-pelanggan')
            ->with('warning', "Pendaftaran pelanggan '{$pelanggan->nama_pelanggan}' ditolak.");
    }

    /**
     * Laporan Orderan / Penjualan Mobile untuk Owner
     */
    public function orders(Request $request)
    {
        $q = $request->input('q');
        $selected_sales = $request->input('kode_sales', '');
        $filter = $request->input('filter', 'all');
        $jenis_laporan = $request->input('jenis_laporan', 'detail'); // detail, rekap

        // Apply filters
        $todayStr = now()->toDateString();
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        // Calculate summary for context
        $todaySalesQuery = DB::table('penjualan_detail as d')
            ->join('penjualan as p', 'p.no_faktur', '=', 'd.no_faktur')
            ->where('p.batal', 0)
            ->where('d.is_promo', 0)
            ->whereDate('p.tanggal', $todayStr);
        if ($selected_sales !== '') $todaySalesQuery->where('p.kode_sales', $selected_sales);
        $todaySales = (float) $todaySalesQuery->sum(DB::raw('(d.qty * d.harga) - d.total_diskon'));

        $monthSalesQuery = DB::table('penjualan_detail as d')
            ->join('penjualan as p', 'p.no_faktur', '=', 'd.no_faktur')
            ->where('p.batal', 0)
            ->where('d.is_promo', 0)
            ->whereBetween('p.tanggal', [$startOfMonth, $endOfMonth]);
        if ($selected_sales !== '') $monthSalesQuery->where('p.kode_sales', $selected_sales);
        $monthSales = (float) $monthSalesQuery->sum(DB::raw('(d.qty * d.harga) - d.total_diskon'));

        // Fetch lists for filter dropdowns
        $salesmen = \App\Models\User::salesmen()
            ->where('status', '1')
            ->orderBy('name')
            ->get();

        $orders = collect();
        $rekapSales = collect();

        if ($jenis_laporan === 'rekap') {
            $rekapQuery = Penjualan::where('penjualan.batal', 0)
                ->leftJoin('users as sales', 'penjualan.kode_sales', '=', 'sales.nik')
                ->select([
                    'penjualan.kode_sales',
                    DB::raw('COALESCE(sales.name, penjualan.kode_sales) as sales_name'),
                    DB::raw('COUNT(penjualan.no_faktur) as order_count'),
                    DB::raw('SUM(penjualan.grand_total) as total_sales')
                ])
                ->groupBy('penjualan.kode_sales', 'sales.name');

            if ($filter === 'today') {
                $rekapQuery->whereDate('penjualan.tanggal', $todayStr);
            } elseif ($filter === 'month') {
                $rekapQuery->whereBetween('penjualan.tanggal', [$startOfMonth, $endOfMonth]);
            }

            if ($selected_sales !== '') {
                $rekapQuery->where('penjualan.kode_sales', $selected_sales);
            }

            if ($q) {
                $rekapQuery->where(function($sub) use ($q) {
                    $sub->where('sales.name', 'like', "%{$q}%")
                        ->orWhere('penjualan.kode_sales', 'like', "%{$q}%");
                });
            }

            $rekapSales = $rekapQuery->orderBy('total_sales', 'desc')->get();
        } else {
            // detail
            $query = Penjualan::with(['pelanggan.wilayah', 'sales', 'details.barang', 'details.barangSatuan', 'pembayarans']);

            if ($q) {
                $query->where(function($sub) use ($q) {
                    $sub->where('no_faktur', 'like', "%{$q}%")
                        ->orWhereHas('pelanggan', function($custQuery) use ($q) {
                            $custQuery->where('nama_pelanggan', 'like', "%{$q}%")
                                      ->orWhere('kode_pelanggan', 'like', "%{$q}%");
                        });
                });
            }

            if ($selected_sales !== '') {
                $query->where('kode_sales', $selected_sales);
            }

            if ($filter === 'today') {
                $query->whereDate('tanggal', $todayStr);
            } elseif ($filter === 'month') {
                $query->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);
            }

            $orders = $query->orderBy('tanggal', 'desc')
                ->orderBy('created_at', 'desc')
                ->paginate(10)
                ->withQueryString();
        }

        return view('mobile.owner.orders', compact('orders', 'rekapSales', 'salesmen', 'q', 'selected_sales', 'filter', 'jenis_laporan', 'todaySales', 'monthSales'));
    }
}
