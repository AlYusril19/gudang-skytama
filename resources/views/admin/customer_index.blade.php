@extends('layouts.app_sneat')

@section('content')
    {{-- <h5 class="pb-1 mb-6">Data Peserta</h5> --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Customer</h5>
            @if (auth()->user()->can('customer.kelola'))
            <a href="{{ route('customer.create') }}" class="btn btn-primary mb-0">Tambah Customer</a>
            @endif
        </div>
        <div class="text-nowrap table-responsive">
            <table class="table">
                <caption class="ms-4">
                    Data Customer
                </caption>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>HP</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @foreach($customers as $customer)
                        <tr @class(['text-muted' => $customer->diarsipkan()])>
                            <td><i class="fab fa-angular fa-lg text-danger me-3"></i> <strong>{{ $loop->iteration }}</strong></td>
                            <td>{{ $customer->nama }}</td>
                            <td>{{ $customer->hp }}</td>
                            <td>
                                @if ($customer->diarsipkan())
                                    <span class="badge bg-label-secondary">Arsip</span>
                                @else
                                    <span class="badge bg-label-success">Aktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        {{-- <a class="dropdown-item" href="{{ route('users.show', $user->id) }}"><i class="bx bx-show-alt me-2"></i> Show</a> --}}
                                        @if (auth()->user()->can('customer.kelola'))
                                        <a class="dropdown-item" href="{{ route('customer.edit', $customer->id) }}"><i class="bx bx-edit-alt me-2"></i> Edit</a>
                                        {{-- Arsip: tidak muncul lagi di pilihan customer (gudang & teknisi), riwayat tetap. --}}
                                        <form action="{{ route('customer.arsip', $customer->id) }}" method="POST"
                                            onsubmit="return confirm('{{ $customer->diarsipkan() ? 'Aktifkan kembali customer ini?' : 'Arsipkan customer ini? Customer tidak akan muncul lagi di pilihan customer, tetapi riwayatnya tetap ada.' }}');">
                                            @csrf
                                            @method('PATCH')
                                            @if ($customer->diarsipkan())
                                                <button type="submit" class="dropdown-item"><i class="bx bx-undo me-1"></i> Aktifkan</button>
                                            @else
                                                <button type="submit" class="dropdown-item"><i class="bx bx-archive-in me-1"></i> Arsipkan</button>
                                            @endif
                                        </form>
                                        @endif
                                        @if (auth()->user()->can('customer.kelola') && auth()->user()->can('customer.hapus'))
                                        <form action="{{ route('customer.destroy', $customer->id) }}" method="POST" onsubmit="return confirm('Hapus permanen customer ini? Hanya bisa bila customer belum pernah dipakai di gudang maupun teknisi.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item"><i class="bx bx-trash me-1"></i> Hapus permanen</button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <hr class="my-12">
@endsection
