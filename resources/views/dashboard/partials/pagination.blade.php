@if ($paginator->hasPages())
    <div class="row">
        <div class="col-xs-12 text-center">
            <nav class="custom-pagination-wrapper">
                <ul class="pagination pagination-sm justify-content-center" style="margin: 10px 0;">
                    {{-- زر السابق --}}
                    @if ($paginator->onFirstPage())
                        <li class="disabled">
                            <span class="page-link" style="border-radius:4px;">السابق</span>
                        </li>
                    @else
                        <li>
                            <a class="page-link"
                               href="{{ $paginator->previousPageUrl() }}"
                               rel="prev"
                               style="border-radius:4px;">
                                السابق
                            </a>
                        </li>
                    @endif

                    {{-- أرقام الصفحات --}}
                    @foreach ($elements as $element)
                        {{-- نقاط ... --}}
                        @if (is_string($element))
                            <li class="disabled"><span class="page-link">{{ $element }}</span></li>
                        @endif

                        {{-- روابط --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <li class="active">
                                        <span class="page-link" style="background:#007bff;color:#fff;border-color:#007bff;">
                                            {{ $page }}
                                        </span>
                                    </li>
                                @else
                                    <li>
                                        <a class="page-link"
                                           href="{{ $url }}"
                                           style="color:#007bff;">
                                            {{ $page }}
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- زر التالي --}}
                    @if ($paginator->hasMorePages())
                        <li>
                            <a class="page-link"
                               href="{{ $paginator->nextPageUrl() }}"
                               rel="next"
                               style="border-radius:4px;">
                                التالي
                            </a>
                        </li>
                    @else
                        <li class="disabled">
                            <span class="page-link" style="border-radius:4px;">التالي</span>
                        </li>
                    @endif
                </ul>

                {{-- نص تحت الأزرار (اختياري) --}}
                <p style="font-size:12px;color:#777;margin-top:5px;">
                    عرض {{ $paginator->firstItem() }} - {{ $paginator->lastItem() }}
                    من أصل {{ $paginator->total() }} سجل
                </p>
            </nav>
        </div>
    </div>
@endif
