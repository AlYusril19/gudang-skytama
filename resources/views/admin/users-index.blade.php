@extends('layouts.app_sneat')

@section('content')
    
    @include('admin.users-navbar-index')
    {{-- <h5 class="pb-1 mb-6">Data Peserta</h5> --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Akun</h5>
            @if (auth()->user()->can('user.kelola'))
            <a href="{{ route('users.create') }}" class="btn btn-primary mb-0">Tambah Akun</a>
            @endif
        </div>
        <div class="text-nowrap table-responsive">
            <table class="table">
                <caption class="ms-4">
                    Data Akun Admin
                </caption>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @foreach($users as $user)
                        <tr>
                            <td><i class="fab fa-angular fa-lg text-danger me-3"></i> <strong>{{ $loop->iteration }}</strong></td>
                            @php($profil = ['name' => $user->name, 'initials' => collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?', 'photo' => $user->photo ? asset('storage/'.$user->photo) : null, 'role' => $user->role ? ucfirst($user->role) : null, 'status' => $user->status, 'email' => $user->email, 'nohp' => $user->nohp])
                            <td>
                                <button type="button" class="profil-rekan-btn d-flex align-items-center gap-2" data-profil-rekan="{{ json_encode($profil) }}" title="Lihat profil {{ $user->name }}" aria-label="Lihat profil {{ $user->name }}">
                                    <span class="avatar flex-shrink-0">
                                        @if ($profil['photo'])
                                            <img src="{{ $profil['photo'] }}" alt="" class="rounded-circle" loading="lazy">
                                        @else
                                            <span class="avatar-initial rounded-circle bg-label-primary">{{ $profil['initials'] }}</span>
                                        @endif
                                    </span>
                                    <span class="profil-rekan-nama">{{ $user->name }}</span>
                                </button>
                            </td>
                            <td>
                                {{ $user->email }}
                                @if (in_array($user->id, $sementara))
                                    <span class="badge bg-label-warning ms-1" title="Password direset superadmin dan belum diganti oleh pemilik akun">Password sementara</span>
                                @endif
                            </td>
                            <td>{{ $user->role }}</td>
                            <td>
                                <input type="checkbox" class="toggle-status" data-id="{{ $user->id }}" {{ $user->status == 'aktif' ? 'checked' : '' }} @disabled(! auth()->user()->can('user.kelola'))>
                                <span class="status-label">{{ $user->status == 'aktif' ? 'Aktif' : 'Arsip' }}</span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Aksi untuk {{ $user->name }}">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        {{-- <a class="dropdown-item" href="{{ route('users.show', $user->id) }}"><i class="bx bx-show-alt me-2"></i> Show</a> --}}
                                        @if (auth()->user()->can('user.kelola'))
                                        <a class="dropdown-item" href="{{ route('users.edit', $user->id) }}"><i class="bx bx-edit-alt me-2"></i> Edit</a>
                                        @endif
                                        @if (auth()->user()->role === 'superadmin' && $user->id !== auth()->id())
                                        <button type="button" class="dropdown-item" data-reset-url="{{ route('users.reset-password', $user->id) }}" data-nama="{{ $user->name }}" data-email="{{ $user->email }}"><i class="bx bx-key me-2"></i> Reset password</button>
                                        @endif
                                        @if (auth()->user()->can('user.kelola') && auth()->user()->can('user.hapus'))
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus permanen akun ini? Hanya bisa bila akun belum pernah dipakai di gudang maupun teknisi. Untuk akun yang sudah dipakai, ubah status menjadi Arsip.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item"><i class="bx bx-trash me-1"></i> Delete</button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{-- {{ $users->links() }} --}}
        </div>
    </div>
    {{-- <hr class="my-12"> --}}
    @include('admin.partials.profil_rekan')
    @includeWhen(auth()->user()->role === 'superadmin', 'admin.partials.reset_password')
@endsection

@section('js')
{{-- status aktif dan arsip user --}}
    <script>
        // Menu aksi tidak terpotong tepi tabel saat daftarnya pendek
        document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.table [data-bs-toggle="dropdown"]')
            .forEach((tombol) => new bootstrap.Dropdown(tombol, { popperConfig: { strategy: 'fixed' } })));

        $(document).on('change', '.toggle-status', function() {
            var id = $(this).data('id');
            var status = $(this).is(':checked') ? 'aktif' : 'arsip';

            $.ajax({
                url: '{{ route('user.toggleStatus') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    status: status
                },
                success: function(response) {
                    if (response.success) {
                        // Update status label text without refreshing
                        $('#user-' + id).find('.status-label').text(status == 'aktif' ? 'Aktif' : 'Arsip');
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Terjadi kesalahan saat mengubah status.');
                }
            });
        });
    </script>
@endsection