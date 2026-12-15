@extends('layouts.app_sneat')

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h5 class="mb-0"><i class="bx bx-message-rounded-dots me-1"></i> Diskusi</h5>
          <small class="text-muted">{{ $label }}</small>
        </div>
        <a href="{{ $urlData }}" class="btn btn-sm btn-outline-primary"><i class="bx bx-show-alt me-1"></i> Lihat data</a>
      </div>
      <div class="card-body">
        @include('komentar._utas', ['subjek' => $subjek, 'utas' => $utas, 'jenis' => $jenis])
      </div>
    </div>
  </div>
</div>
@endsection
