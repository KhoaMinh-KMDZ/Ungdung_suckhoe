@props([
    'paginator' => null,
    'itemLabel' => 'kết quả',
])

@php
    if (!($paginator instanceof \Illuminate\Pagination\AbstractPaginator)) {
        return;
    }

    $p = $paginator->withQueryString();
    $isLengthAware = $p instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $currentPage = $p->currentPage();
    $prevUrl = $p->previousPageUrl();
    $nextUrl = $p->nextPageUrl();
    $itemCount = count($p->items());

    // Hiển thị thanh phân trang khi có nhiều trang HOẶC đang ở trang > 1 có đường dẫn về trang trước
    $shouldRender = $p->hasPages() || ($currentPage > 1 && $prevUrl !== null);

    // Tính dải số trang gọn cho LengthAwarePaginator
    $pageNumbers = [];
    if ($isLengthAware && $p->lastPage() > 1) {
        $last = $p->lastPage();
        $windowPage = min($currentPage, $last);
        $start = max(1, $windowPage - 1);
        $end = min($last, $windowPage + 1);
        if ($start > 1) {
            $pageNumbers[] = 1;
            if ($start > 2) $pageNumbers[] = '...';
        }
        for ($i = $start; $i <= $end; $i++) {
            $pageNumbers[] = $i;
        }
        if ($end < $last) {
            if ($end < $last - 1) $pageNumbers[] = '...';
            $pageNumbers[] = $last;
        }
    }
@endphp

@if ($shouldRender)
    <nav class="ft-pagination-wrap mt-3 pt-3 border-top" aria-label="Điều hướng phân trang">
        {{-- Dòng mô tả kết quả hoàn toàn tiếng Việt --}}
        <div class="ft-pagination-info small text-muted ft-num">
            @if ($isLengthAware)
                @if ($itemCount > 0)
                    Hiển thị <strong>{{ number_format((int) $p->firstItem(), 0, ',', '.') }}</strong>
                    – <strong>{{ number_format((int) $p->lastItem(), 0, ',', '.') }}</strong>
                    trên tổng <strong>{{ number_format((int) $p->total(), 0, ',', '.') }}</strong> {{ $itemLabel }}
                @else
                    Trang <strong>{{ $currentPage }}</strong> chưa có bản ghi
                    (tổng <strong>{{ number_format((int) $p->total(), 0, ',', '.') }}</strong> {{ $itemLabel }})
                @endif
            @else
                {{-- simplePaginate: chỉ hiện thông tin nguồn dữ liệu thực sự cung cấp --}}
                Trang <strong>{{ $currentPage }}</strong>
            @endif
        </div>

        {{-- Thanh điều hướng trang --}}
        <ul class="pagination ft-pagination mb-0">
            {{-- Trang trước --}}
            @if ($prevUrl)
                <li class="page-item">
                    <a class="page-link" href="{{ $prevUrl }}" rel="prev" aria-label="Về trang trước">
                        <i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Trang trước
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" aria-label="Trang trước (không khả dụng)">
                        <i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Trang trước
                    </span>
                </li>
            @endif

            {{-- Số trang (chỉ hiện với LengthAwarePaginator) --}}
            @foreach ($pageNumbers as $entry)
                @if ($entry === '...')
                    <li class="page-item disabled d-none d-sm-block" aria-hidden="true">
                        <span class="page-link">…</span>
                    </li>
                @elseif ((int) $entry === (int) $currentPage)
                    <li class="page-item active d-none d-sm-block" aria-current="page">
                        <span class="page-link ft-num" aria-label="Trang hiện tại, trang {{ $entry }}">{{ $entry }}</span>
                    </li>
                @else
                    <li class="page-item d-none d-sm-block">
                        <a class="page-link ft-num" href="{{ $p->url($entry) }}" aria-label="Đi tới trang {{ $entry }}">{{ $entry }}</a>
                    </li>
                @endif
            @endforeach

            {{-- Trang sau --}}
            @if ($nextUrl)
                <li class="page-item">
                    <a class="page-link" href="{{ $nextUrl }}" rel="next" aria-label="Sang trang sau">
                        Trang sau<i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" aria-label="Trang sau (không khả dụng)">
                        Trang sau<i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
