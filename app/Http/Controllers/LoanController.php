<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // Menampilkan peminjaman milik pengguna yang sedang login.
    public function index(Request $request)
    {
        $loans = Loan::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($loans);
    }

    // Membuat peminjaman atas nama pengguna yang sedang login.
    public function store(StoreLoanRequest $request)
    {
        $loan = $request->user()
            ->loans()
            ->create($request->validated());

        return response()->json($loan->refresh(), 201);
    }

    // Menampilkan detail peminjaman milik pengguna yang sedang login.
    public function show(Request $request, string $id)
    {
        $loan = $this->findLoanForUser($request, $id);

        return response()->json($loan);
    }

    // Mengubah peminjaman milik pengguna yang sedang login.
    public function update(UpdateLoanRequest $request, string $id)
    {
        $loan = $this->findLoanForUser($request, $id);
        $loan->update($request->validated());

        return response()->json($loan->refresh());
    }

    // Menghapus peminjaman milik pengguna yang sedang login.
    public function destroy(Request $request, string $id)
    {
        $loan = $this->findLoanForUser($request, $id);
        $loan->delete();

        return response()->json([
            'message' => 'Peminjaman berhasil dihapus',
        ]);
    }

    // Mencari peminjaman dan memeriksa kepemilikannya.
    private function findLoanForUser(Request $request, string $id): Loan
    {
        $loan = Loan::find($id);

        if (! $loan) {
            abort(404, 'Peminjaman tidak ditemukan');
        }

        if ($loan->user_id != $request->user()->id) {
            abort(403, 'Kamu tidak memiliki akses ke peminjaman ini');
        }

        return $loan;
    }
}