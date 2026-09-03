@extends('layouts.app_sneat')

@section('content')

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Edit Role User</h4>
            <p class="text-muted mb-0">
                Ubah role untuk user <strong>{{ $user->name }}</strong>
            </p>
        </div>

        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i>
            Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body">

            <form action="{{ route('users.update', $user->id) }}" method="POST">

                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Nama User</label>

                    <input
                        type="text"
                        class="form-control"
                        value="{{ $user->name }}"
                        disabled
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>

                    <input
                        type="text"
                        class="form-control"
                        value="{{ $user->email }}"
                        disabled
                    >
                </div>

                <div class="mb-3">
                    <label for="role" class="form-label">
                        Role
                    </label>

                    <select
                        name="role"
                        id="role"
                        class="form-select @error('role') is-invalid @enderror"
                        required
                    >
                        @foreach ($allowedRoleUser as $role)
                            <option
                                value="{{ $role }}"
                                {{ old('role', $user->role) === $role ? 'selected' : '' }}
                            >
                                {{ ucfirst($role) }}
                            </option>
                        @endforeach
                    </select>

                    @error('role')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">

                    <a
                        href="{{ route('users.index') }}"
                        class="btn btn-outline-secondary"
                    >
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-save me-1"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

@endsection