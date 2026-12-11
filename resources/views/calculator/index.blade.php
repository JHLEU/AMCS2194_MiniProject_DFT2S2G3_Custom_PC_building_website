@extends('layouts.app')

@section('title', 'PC Performance Calculator')

@section('content')
<div class="container storefront-page" style="max-width: 960px;">
    <!-- Title & Header -->
    <div class="storefront-page-header storefront-intro">
        <div class="page-kicker"><span class="page-kicker-dot"></span>Hardware Balance Benchmark</div>
        <h1 class="storefront-title">PC performance calculator</h1>
        <p class="page-lead">
            Evaluate your build across 4 core performance parameters: CPU Processing Power, GPU Performance, Memory, and Storage.
        </p>
    </div>

    <!-- Component Selection Card -->
    <div class="card" style="padding: 24px; margin-bottom: 28px;">
        <div class="calc-form-grid">
            <!-- 1. CPU Dropdown -->
            <div class="form-group">
                <label for="calc-cpu" class="form-label">
                    1. CPU Processing Power (Processor)
                </label>
                <select id="calc-cpu" class="form-control">
                    @foreach($cpus as $cpu)
                        <option value="{{ $cpu->id }}" data-score="{{ $cpu->performance_score }}" {{ $loop->first ? 'selected' : '' }}>
                            {{ $cpu->name }} (Rating: {{ $cpu->performance_score }}/100) — RM {{ number_format($cpu->selling_price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 2. GPU Dropdown -->
            <div class="form-group">
                <label for="calc-gpu" class="form-label">
                    2. GPU Performance (Graphics Card)
                </label>
                <select id="calc-gpu" class="form-control">
                    @foreach($gpus as $gpu)
                        <option value="{{ $gpu->id }}" data-score="{{ $gpu->performance_score }}" {{ $loop->first ? 'selected' : '' }}>
                            {{ $gpu->name }} (Rating: {{ $gpu->performance_score }}/100) — RM {{ number_format($gpu->selling_price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 3. Memory (RAM) Dropdown -->
            <div class="form-group">
                <label for="calc-ram" class="form-label">
                    3. Memory (RAM)
                </label>
                <select id="calc-ram" class="form-control">
                    @foreach($rams as $ram)
                        <option value="{{ $ram->id }}" data-score="{{ $ram->performance_score }}" {{ $loop->first ? 'selected' : '' }}>
                            {{ $ram->name }} (Rating: {{ $ram->performance_score }}/100) — RM {{ number_format($ram->selling_price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 4. Storage Dropdown -->
            <div class="form-group">
                <label for="calc-storage" class="form-label">
                    4. Storage (SSD)
                </label>
                <select id="calc-storage" class="form-control">
                    @foreach($storages as $storage)
                        <option value="{{ $storage->id }}" data-score="{{ $storage->performance_score }}" {{ $loop->first ? 'selected' : '' }}>
                            {{ $storage->name }} (Rating: {{ $storage->performance_score }}/100) — RM {{ number_format($storage->selling_price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 8px;">
            <button type="button" id="evaluate-calc-btn" class="btn btn-primary">
                Calculate Benchmark Scores &rarr;
            </button>
        </div>
    </div>

    <!-- Results Display: 4 Parameters -->
    <div id="calc-results-card" class="card" style="padding: 28px; display: none;">
        <!-- Overall Score Header -->
        <div class="calc-score-hero">
            <div class="font-mono" style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 6px;">
                Overall Performance Score
            </div>
            <div id="overall-score-display" class="font-mono calc-score-value">
                0 / 100
            </div>
            <div id="verdict-badge-container" style="margin-top: 10px;">
                <span id="verdict-badge" class="badge badge-success" style="font-size: 0.875rem; padding: 6px 14px;">High Performance Balance</span>
            </div>
            <p id="advice-text" class="section-subcopy" style="margin: 12px auto 0;"></p>
        </div>

        <!-- 4 Core Performance Parameters -->
        <div class="section-heading-row">
            <h3>4 Core Component Performance Parameters</h3>
            <div style="display: flex; gap: 12px; flex-wrap: wrap; font-size: 0.8125rem;">
                <span style="color: #ef4444; font-weight: 600;">● Poor</span>
                <span style="color: #f59e0b; font-weight: 600;">● Average</span>
                <span style="color: #10b981; font-weight: 600;">● Good</span>
                <span style="color: #06b6d4; font-weight: 600;">● Excellent</span>
            </div>
        </div>

        <div id="parameters-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 24px;">
            <!-- Parameter 1: CPU Processing Power -->
            <div class="calc-param-card">
                <div class="calc-param-head">
                    <span class="calc-param-title">CPU Processing Power</span>
                    <span>
                        <span id="param-cpu-score" class="font-mono" style="font-size: 1.125rem; font-weight: 700;">0 / 100</span>
                        <span id="param-cpu-tier" style="font-size: 0.75rem; font-weight: 600; margin-left: 6px; padding: 2px 8px; border-radius: 4px;"></span>
                    </span>
                </div>
                <div id="param-cpu-name" style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 12px;">—</div>
                <div class="calc-param-track">
                    <div id="param-cpu-bar" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s, background-color 0.3s;"></div>
                </div>
            </div>

            <!-- Parameter 2: GPU Performance -->
            <div class="calc-param-card">
                <div class="calc-param-head">
                    <span class="calc-param-title">GPU Performance</span>
                    <span>
                        <span id="param-gpu-score" class="font-mono" style="font-size: 1.125rem; font-weight: 700;">0 / 100</span>
                        <span id="param-gpu-tier" style="font-size: 0.75rem; font-weight: 600; margin-left: 6px; padding: 2px 8px; border-radius: 4px;"></span>
                    </span>
                </div>
                <div id="param-gpu-name" style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 12px;">—</div>
                <div class="calc-param-track">
                    <div id="param-gpu-bar" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s, background-color 0.3s;"></div>
                </div>
            </div>

            <!-- Parameter 3: Memory -->
            <div class="calc-param-card">
                <div class="calc-param-head">
                    <span class="calc-param-title">Memory</span>
                    <span>
                        <span id="param-ram-score" class="font-mono" style="font-size: 1.125rem; font-weight: 700;">0 / 100</span>
                        <span id="param-ram-tier" style="font-size: 0.75rem; font-weight: 600; margin-left: 6px; padding: 2px 8px; border-radius: 4px;"></span>
                    </span>
                </div>
                <div id="param-ram-name" style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 12px;">—</div>
                <div class="calc-param-track">
                    <div id="param-ram-bar" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s, background-color 0.3s;"></div>
                </div>
            </div>

            <!-- Parameter 4: Storage -->
            <div class="calc-param-card">
                <div class="calc-param-head">
                    <span class="calc-param-title">Storage</span>
                    <span>
                        <span id="param-storage-score" class="font-mono" style="font-size: 1.125rem; font-weight: 700;">0 / 100</span>
                        <span id="param-storage-tier" style="font-size: 0.75rem; font-weight: 600; margin-left: 6px; padding: 2px 8px; border-radius: 4px;"></span>
                    </span>
                </div>
                <div id="param-storage-name" style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 12px;">—</div>
                <div class="calc-param-track">
                    <div id="param-storage-bar" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s, background-color 0.3s;"></div>
                </div>
            </div>
        </div>

        <!-- Action: Open Builder with this combo -->
        <div style="border-top: 1px solid var(--border-color); padding-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <h4 style="color: var(--text-primary); font-size: 1rem; font-weight: 600; margin: 0 0 4px 0;">Build with these 4 components</h4>
                <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                    Carry your selected CPU, GPU, Memory, and Storage directly into the PC Builder.
                </p>
            </div>
            <a id="build-with-combo-btn" href="{{ route('builder.index') }}" class="btn btn-primary">
                Launch Builder with this Combo &rarr;
            </a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cpuSelect = document.getElementById('calc-cpu');
        const gpuSelect = document.getElementById('calc-gpu');
        const ramSelect = document.getElementById('calc-ram');
        const storageSelect = document.getElementById('calc-storage');

        document.getElementById('evaluate-calc-btn').addEventListener('click', performCalculation);
        cpuSelect.addEventListener('change', performCalculation);
        gpuSelect.addEventListener('change', performCalculation);
        ramSelect.addEventListener('change', performCalculation);
        storageSelect.addEventListener('change', performCalculation);

        function performCalculation() {
            const cpuId = cpuSelect.value;
            const gpuId = gpuSelect.value;
            const ramId = ramSelect.value;
            const storageId = storageSelect.value;

            if (!cpuId || !gpuId) return;

            fetch("{{ route('calculator.calculate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    cpu_id: cpuId,
                    gpu_id: gpuId,
                    ram_id: ramId,
                    storage_id: storageId
                })
            })
            .then(res => res.json())
            .then(data => {
                renderResults(data, cpuId, gpuId, ramId, storageId);
            })
            .catch(err => {
                console.error('Error calculating performance:', err);
            });
        }

        function getTierStyle(score) {
            const s = parseInt(score, 10) || 0;
            if (s <= 0) return { label: 'None', color: '#64748b', bg: 'rgba(255,255,255,0.06)' };
            if (s >= 85) return { label: 'Excellent', color: '#06b6d4', bg: 'rgba(6, 182, 212, 0.16)' }; // Cyan
            if (s >= 70) return { label: 'Good', color: '#10b981', bg: 'rgba(16, 185, 129, 0.16)' };      // Green
            if (s >= 50) return { label: 'Average', color: '#f59e0b', bg: 'rgba(245, 158, 11, 0.16)' };   // Yellow
            return { label: 'Poor', color: '#ef4444', bg: 'rgba(239, 68, 68, 0.16)' };                        // Red
        }

        function applyParam(prefix, score, name) {
            const tier = getTierStyle(score);
            const scoreEl = document.getElementById(`param-${prefix}-score`);
            const tierEl = document.getElementById(`param-${prefix}-tier`);
            const barEl = document.getElementById(`param-${prefix}-bar`);

            scoreEl.textContent = score + ' / 100';
            scoreEl.style.color = tier.color;
            tierEl.textContent = tier.label;
            tierEl.style.color = tier.color;
            tierEl.style.background = tier.bg;
            document.getElementById(`param-${prefix}-name`).textContent = name || '';
            barEl.style.width = Math.min(100, score) + '%';
            barEl.style.backgroundColor = tier.color;
        }

        function renderResults(data, cpuId, gpuId, ramId, storageId) {
            const resultsCard = document.getElementById('calc-results-card');
            resultsCard.style.display = 'block';

            const overallScore = data.overall_score ?? data.synergy_score ?? 0;
            const overallTier = getTierStyle(overallScore);
            const scoreDisplay = document.getElementById('overall-score-display');
            const verdictBadge = document.getElementById('verdict-badge');
            const adviceText = document.getElementById('advice-text');

            scoreDisplay.textContent = overallScore + ' / 100';
            scoreDisplay.style.color = overallTier.color;
            verdictBadge.textContent = data.verdict || overallTier.label;
            verdictBadge.style.color = overallTier.color;
            verdictBadge.style.background = overallTier.bg;
            adviceText.textContent = data.advice || '';

            // Update the 4 parameters with 4-tier colors
            applyParam('cpu', data.cpu_processing_power ?? data.cpu_score ?? 0, data.cpu_name);
            applyParam('gpu', data.gpu_performance ?? data.gpu_score ?? 0, data.gpu_name);
            applyParam('ram', data.memory ?? data.memory_score ?? 0, data.ram_name);
            applyParam('storage', data.storage ?? data.storage_score ?? 0, data.storage_name);

            // Update "Build with this Combo" link
            const params = new URLSearchParams();
            if (cpuId) params.set('cpu_id', cpuId);
            if (gpuId) params.set('gpu_id', gpuId);
            if (ramId) params.set('ram_id', ramId);
            if (storageId) params.set('storage_id', storageId);

            document.getElementById('build-with-combo-btn').href = "{{ route('builder.index') }}?" + params.toString();
        }

        // Run initial calculation on page load
        performCalculation();
    });
</script>
@endsection
