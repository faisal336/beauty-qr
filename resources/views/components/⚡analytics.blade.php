<?php

use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url(as: 'range')]
    public int $days = 14;

    #[Computed]
    public function restaurant()
    {
        return auth()->user()->restaurant;
    }

    #[Computed]
    public function totalScans(): int
    {
        return $this->restaurant->scans()->count();
    }

    #[Computed]
    public function scansInRange(): int
    {
        return $this->restaurant->scans()
            ->where('scanned_at', '>=', now()->subDays($this->days))
            ->count();
    }

    #[Computed]
    public function scansPreviousRange(): int
    {
        return $this->restaurant->scans()
            ->whereBetween('scanned_at', [
                now()->subDays($this->days * 2),
                now()->subDays($this->days),
            ])
            ->count();
    }

    #[Computed]
    public function trend(): array
    {
        $current = $this->scansInRange;
        $previous = $this->scansPreviousRange;

        if ($previous === 0) {
            return ['pct' => null, 'positive' => true];
        }

        $pct = (int) round((($current - $previous) / $previous) * 100);
        return ['pct' => $pct, 'positive' => $pct >= 0];
    }

    #[Computed]
    public function dailyBuckets(): array
    {
        $start = now()->subDays($this->days - 1)->startOfDay();
        $raw = $this->restaurant->scans()
            ->where('scanned_at', '>=', $start)
            ->selectRaw('DATE(scanned_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd')
            ->toArray();

        $buckets = [];
        for ($i = 0; $i < $this->days; $i++) {
            $date = $start->copy()->addDays($i)->format('Y-m-d');
            $buckets[] = [
                'date'  => $date,
                'label' => $start->copy()->addDays($i)->format($this->days <= 7 ? 'D' : 'j M'),
                'count' => (int) ($raw[$date] ?? 0),
            ];
        }
        return $buckets;
    }

    #[Computed]
    public function topQrs()
    {
        return $this->restaurant->qrCodes()
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function recentScans()
    {
        return $this->restaurant->scans()
            ->with('qrCode')
            ->latest('scanned_at')
            ->limit(10)
            ->get();
    }

    public function setRange(int $days): void
    {
        $this->days = max(1, min(90, $days));
        unset($this->scansInRange, $this->scansPreviousRange, $this->trend, $this->dailyBuckets);
    }
};
?>

@php
    $buckets = $this->dailyBuckets;
    $max = max(1, collect($buckets)->max('count'));
    $trend = $this->trend;
@endphp

<div class="max-w-6xl mx-auto p-8">

    <div class="flex items-end justify-between mb-8 flex-wrap gap-4">
        <div>
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Dashboard</div>
            <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">Analytics</h1>
            <p class="text-stone-600 mt-1">How customers are discovering your menu.</p>
        </div>

        <div class="flex items-center gap-1 bg-stone-100 rounded-lg p-1 text-sm font-medium">
            @foreach ([7 => '7d', 14 => '14d', 30 => '30d', 90 => '90d'] as $key => $label)
                <button type="button" wire:click="setRange({{ $key }})"
                        @class([
                            'px-3 py-1.5 rounded transition',
                            'bg-white shadow-sm text-stone-900' => $days === $key,
                            'text-stone-500 hover:text-stone-900' => $days !== $key,
                        ])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Scans · last {{ $days }} days</div>
            <div class="mt-3 flex items-baseline gap-2">
                <div class="font-display text-3xl font-bold">{{ number_format($this->scansInRange) }}</div>
                @if ($trend['pct'] !== null)
                    <div class="text-xs font-medium {{ $trend['positive'] ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $trend['positive'] ? '+' : '' }}{{ $trend['pct'] }}%
                    </div>
                @endif
            </div>
            <div class="mt-1 text-xs text-stone-500">
                @if ($trend['pct'] !== null)
                    vs. previous {{ $days }} days
                @else
                    not enough data yet
                @endif
            </div>
        </div>
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Total scans · all time</div>
            <div class="mt-3 font-display text-3xl font-bold">{{ number_format($this->totalScans) }}</div>
            <div class="mt-1 text-xs text-stone-500">since the first QR went live</div>
        </div>
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Active QR codes</div>
            <div class="mt-3 font-display text-3xl font-bold">{{ $this->restaurant->qrCodes()->where('is_active', true)->count() }}</div>
            <div class="mt-1 text-xs text-stone-500">of {{ $this->restaurant->qrCodes()->count() }} total</div>
        </div>
    </div>

    {{-- Chart --}}
    <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6 mb-8">
        <div class="mb-4">
            <h3 class="font-display font-semibold">Scans over time</h3>
            <p class="text-sm text-stone-500">Daily totals · {{ $days }} days</p>
        </div>

        @if ($this->totalScans === 0)
            <div class="py-14 text-center text-stone-500 text-sm">
                No scans yet. Print a QR code and put it on a table — data will start flowing here.
            </div>
        @else
            @php $w = 980; $h = 180; $n = count($buckets); $gap = 6; $barW = max(1, ($w - $gap * ($n - 1)) / $n); @endphp
            <div class="w-full overflow-x-auto">
                <svg viewBox="0 0 {{ $w }} {{ $h + 24 }}" class="w-full min-w-[520px]" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="bar-g" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%"   stop-color="#d97706" stop-opacity="1"/>
                            <stop offset="100%" stop-color="#fbbf24" stop-opacity=".7"/>
                        </linearGradient>
                    </defs>
                    @foreach ($buckets as $i => $b)
                        @php
                            $barH = ($b['count'] / $max) * $h;
                            $x = $i * ($barW + $gap);
                            $y = $h - $barH;
                        @endphp
                        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $barW }}" height="{{ $barH }}" rx="2" fill="url(#bar-g)">
                            <title>{{ $b['date'] }}: {{ $b['count'] }} scans</title>
                        </rect>
                        @if ($n <= 30 || $i % max(1, (int) round($n / 15)) === 0)
                            <text x="{{ $x + $barW / 2 }}" y="{{ $h + 16 }}" font-size="10" fill="#78716c" text-anchor="middle" font-family="Inter, sans-serif">{{ $b['label'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>
        @endif
    </div>

    {{-- Top QRs + recent scans --}}
    <div class="grid md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6">
            <div class="mb-5">
                <h3 class="font-display font-semibold">Top QR codes</h3>
                <p class="text-sm text-stone-500">By lifetime scans</p>
            </div>
            @if ($this->topQrs->isEmpty() || $this->topQrs->sum('scan_count') === 0)
                <div class="text-sm text-stone-500 py-4 text-center">No scan data yet.</div>
            @else
                @php $maxQr = max(1, $this->topQrs->max('scan_count')); @endphp
                <div class="space-y-4">
                    @foreach ($this->topQrs as $qr)
                        <div wire:key="qr-{{ $qr->id }}">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium">{{ $qr->label }}</span>
                                <span class="text-stone-500">{{ number_format($qr->scan_count) }}</span>
                            </div>
                            <div class="h-1.5 bg-stone-100 rounded-full mt-1.5 overflow-hidden">
                                <div class="h-full bg-brand-500" style="width:{{ round(($qr->scan_count / $maxQr) * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card overflow-hidden">
            <div class="p-6 border-b border-stone-200">
                <h3 class="font-display font-semibold">Recent scans</h3>
                <p class="text-sm text-stone-500">Live feed of the latest 10</p>
            </div>
            @if ($this->recentScans->isEmpty())
                <div class="text-sm text-stone-500 py-8 text-center">No scans yet.</div>
            @else
                <ul class="divide-y divide-stone-100 text-sm">
                    @foreach ($this->recentScans as $scan)
                        <li class="flex items-center gap-3 px-6 py-3" wire:key="scan-{{ $scan->id }}">
                            <div class="h-8 w-8 rounded-full bg-emerald-50 text-emerald-600 grid place-items-center shrink-0">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="truncate">Scan from <span class="font-semibold">{{ $scan->qrCode?->label ?? 'Deleted QR' }}</span></div>
                                <div class="text-xs text-stone-500 truncate">{{ $scan->ip }} · {{ \Illuminate\Support\Str::limit($scan->user_agent, 40) }}</div>
                            </div>
                            <div class="text-xs text-stone-500 shrink-0">{{ $scan->scanned_at->diffForHumans(short: true) }}</div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
