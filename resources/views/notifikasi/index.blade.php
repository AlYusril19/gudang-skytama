@extends('layouts.app_sneat')

@section('content')
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bx bx-bell me-1"></i> Notifikasi</h5>
    @if (auth()->user()->unreadNotifications()->exists())
    <form method="POST" action="{{ route('notifikasi.bacaSemua') }}" class="m-0">
      @csrf
      <button type="submit" class="btn btn-sm btn-outline-primary">Tandai semua dibaca</button>
    </form>
    @endif
  </div>
  <div class="list-group list-group-flush">
    @forelse ($notifikasi as $n)
      <a href="{{ route('notifikasi.buka', $n->id) }}" class="list-group-item list-group-item-action d-flex gap-3 {{ $n->read_at ? '' : 'lonceng-baru' }}">
        <i class="bx {{ ($n->data['jenis'] ?? '') === 'mention' ? 'bx-at text-primary' : 'bx-message-rounded-dots text-info' }} fs-4 mt-1"></i>
        <span class="flex-grow-1">
          <span class="d-block fw-semibold">{{ $n->data['judul'] ?? 'Notifikasi' }}</span>
          <span class="d-block text-muted small">{{ $n->data['isi'] ?? '' }}</span>
          <span class="d-block text-muted small">{{ $n->created_at->format('d/m/Y H:i') }} · {{ $n->created_at->diffForHumans() }}</span>
        </span>
        @unless ($n->read_at)<span class="badge bg-primary align-self-start">Baru</span>@endunless
      </a>
    @empty
      <div class="p-4 text-center text-muted">Belum ada notifikasi. Anda akan diberi tahu saat ditandai (@) di diskusi atau ada komentar baru di diskusi yang Anda ikuti.</div>
    @endforelse
  </div>
  @if ($notifikasi->hasPages())
    <div class="card-footer">{{ $notifikasi->links() }}</div>
  @endif
</div>
@endsection
