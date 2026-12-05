@if ($transactions->isEmpty())
    <div class="empty">لا توجد حركات بعد</div>
@else
    <ul class="list">
        @foreach ($transactions as $t)
            @php $in = $t->type === 'deposit' && $t->amount >= 0; @endphp
            <li class="item">
                <div class="avatar" style="{{ $in ? '' : 'background:var(--bad-soft);color:var(--bad)' }}">
                    @include('partials.icon', ['name' => $in ? 'down' : 'up'])
                </div>
                <div class="body">
                    <div class="title">{{ $t->reference_type === 'loan' ? 'سلفة · '.($t->user->name ?? '—') : ($t->type === 'withdraw' ? 'مصروف' : ($t->user->name ?? '—')) }}</div>
                    <div class="sub">{{ \Illuminate\Support\Str::limit($t->description, 90) }}</div>
                </div>
                <div class="end">
                    <div class="amount num {{ $in ? 'plus' : 'minus' }}">{{ $in ? '+' : '−' }}@money2(abs($t->amount))</div>
                    <div class="sub num" dir="ltr">{{ \App\Support\Format::local($t->created_at)->format('Y-m-d h:i A') }}</div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
