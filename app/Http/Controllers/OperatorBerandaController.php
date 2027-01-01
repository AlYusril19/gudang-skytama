<?php

namespace App\Http\Controllers;

use App\Support\Beranda;
use App\Support\PesanPribadi;
use Illuminate\Http\Request;

class OperatorBerandaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();

        // v1.16.1: isi mengikuti izin yang dicentang untuk role ini; staff bawaan hanya melihat pesan, notifikasi, dan panduan.
        return view('operator.beranda', [
            'aksiCepat' => Beranda::aksiCepat($user),
            'perluTindakan' => Beranda::perluTindakan($user),
            'belumPesan' => PesanPribadi::badge($user->id),
            'belumNotif' => $user->unreadNotifications()->count(),
            'notifikasi' => $user->notifications()->limit(5)->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
