{{--
    Pagination ARENASPORTS
    - Teks jumlah data dalam Bahasa Indonesia.
    - Prev/next memakai ikon chevron (bukan translation key mentah).
    - Aman untuk desktop, tablet, dan mobile (maksimal 5 nomor halaman + wrap).
--}}
@if ($paginator->total() > 0)
    @once
        <style>
            .arena-pagination{display:flex;flex-direction:column;align-items:center;gap:12px;width:100%;max-width:100%}
            .arena-pagination__info{margin:0;color:#64756b;font-size:12.5px;font-weight:600;text-align:center;line-height:1.5}
            .arena-pagination__info strong{color:#14532d;font-weight:800}
            .arena-pagination .pagination{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:6px;list-style:none;padding:0;margin:0;max-width:100%}
            .arena-pagination .page-item{margin:0}
            .arena-pagination .page-item .page-link,
            .arena-pagination .page-item span.page-link,
            .arena-pagination .page-item .page-link span{display:inline-flex;align-items:center;justify-content:center;min-width:38px;height:38px;padding:0 11px;border-radius:11px;border:1px solid #dbe7df;background:#fff;color:#14532d;font-size:13px;font-weight:750;line-height:1;text-decoration:none;transition:background .18s ease,border-color .18s ease,color .18s ease,box-shadow .18s ease,transform .18s ease}
            .arena-pagination .page-item .page-link:hover{background:#eef8f1;border-color:#b9dcc6;color:#0f7a45;box-shadow:0 4px 12px rgba(20,83,45,.08);transform:translateY(-1px)}
            .arena-pagination .page-item.active .page-link,
            .arena-pagination .page-item.active span.page-link{background:#168653;border-color:#168653;color:#fff;box-shadow:0 6px 16px rgba(22,134,83,.22)}
            .arena-pagination .page-item.disabled .page-link,
            .arena-pagination .page-item.disabled span.page-link{background:#f7faf8;border-color:#e7eeea;color:#b3bfb8;cursor:not-allowed;box-shadow:none;transform:none}
            .arena-pagination .page-item.disabled .page-link:hover{background:#f7faf8;border-color:#e7eeea;color:#b3bfb8;box-shadow:none;transform:none}
            .arena-pagination .page-item .page-link i{font-size:12px;pointer-events:none}
            @media(max-width:480px){
                .arena-pagination__info{font-size:11.5px}
                .arena-pagination .pagination{gap:5px}
                .arena-pagination .page-item .page-link,
                .arena-pagination .page-item span.page-link{min-width:34px;height:34px;padding:0 9px;border-radius:10px;font-size:12px}
            }
        </style>
    @endonce

    <nav class="arena-pagination" role="navigation" aria-label="Navigasi halaman">
        <p class="arena-pagination__info">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
            dari <strong>{{ $paginator->total() }}</strong> {{ $itemLabel ?? 'notifikasi' }}
        </p>

        @if ($paginator->hasPages())
            <ul class="pagination">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                        <span class="page-link" role="link" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    </li>
                @endif

                {{-- Nomor halaman (maksimal 5 di sekitar halaman aktif) --}}
                @php
                    $start = max(1, $paginator->currentPage() - 2);
                    $end = min($paginator->lastPage(), $start + 4);
                    $start = max(1, $end - 4);
                @endphp

                @if ($start > 1)
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->url(1) }}" aria-label="Halaman 1">1</a>
                    </li>
                    @if ($start > 2)
                        <li class="page-item disabled" aria-disabled="true">
                            <span class="page-link" aria-hidden="true">&hellip;</span>
                        </li>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $paginator->currentPage())
                        <li class="page-item active" aria-current="page">
                            <span class="page-link">{{ $page }}</span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $paginator->url($page) }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        </li>
                    @endif
                @endfor

                @if ($end < $paginator->lastPage())
                    @if ($end < $paginator->lastPage() - 1)
                        <li class="page-item disabled" aria-disabled="true">
                            <span class="page-link" aria-hidden="true">&hellip;</span>
                        </li>
                    @endif
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->url($paginator->lastPage()) }}" aria-label="Halaman {{ $paginator->lastPage() }}">{{ $paginator->lastPage() }}</a>
                    </li>
                @endif

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                        <span class="page-link" role="link" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                    </li>
                @endif
            </ul>
        @endif
    </nav>
@endif
