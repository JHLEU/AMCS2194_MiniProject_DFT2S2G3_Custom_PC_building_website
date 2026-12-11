@extends('layouts.app')

@section('title', 'GOPC | Custom gaming PCs and workstations')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endsection

@section('content')
<div class="gopc-home">
    <section class="container home-hero" aria-labelledby="home-title">
        <div class="home-intro">
            <h1 id="home-title">Custom gaming PCs and workstations</h1>
            <p>Choose your components with socket compatibility checks. GOPC assembles your system and runs a 24-hour thermal stress test before delivery.</p>

            <div class="home-actions">
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">Browse hardware catalog</a>
                <a href="{{ route('builder.index') }}" class="btn btn-outline">Start a custom build</a>
            </div>

            <dl class="home-bench">
                <div><dt>Hardware catalog</dt><dd>Single parts &amp; rigs</dd></div>
                <div><dt>Prebuild tiers</dt><dd>4 workload presets</dd></div>
                <div><dt>Compatibility check</dt><dd>Socket &amp; PSU live</dd></div>
            </dl>
            <a class="home-track" href="{{ route('orders.track') }}">Track an existing order &rarr;</a>
        </div>

        <figure class="home-case">
            <img src="{{ asset('pc-case-hero.jpg') }}" alt="Liquid-cooled desktop PC with its internal components visible" fetchpriority="high">
            <figcaption>
                <span>Bench configuration</span>
                <span class="font-mono">RTX 4080 Super / Ryzen 7 7800X3D</span>
            </figcaption>
        </figure>
    </section>

    <div class="container home-sections">
        <section aria-labelledby="home-builds">
            <div class="home-section-head">
                <div>
                    <h2 id="home-builds">Don't know what to build? Look at our prebuilds for your needs</h2>
                    <p class="section-subcopy">Choose a workload-tuned rig ready to add to your cart or customize part by part.</p>
                </div>
                <a href="{{ route('builder.index') }}">Open configurator &rarr;</a>
            </div>

            <div class="prebuild-tabs" role="tablist" aria-label="Prebuild categories">
                <button type="button" class="btn btn-sm btn-primary prebuild-filter-btn active" data-prebuild-cat="all">All prebuilds</button>
                @foreach($prebuildCategories as $catName)
                    <button type="button" class="btn btn-sm btn-outline prebuild-filter-btn" data-prebuild-cat="{{ $catName }}">{{ $catName }}</button>
                @endforeach
            </div>

            <div class="home-build-grid">
                @foreach($featuredBuilds as $build)
                    <article class="home-build" data-prebuild-card="{{ $build['category'] }}">
                        <div>
                            <span class="badge badge-primary" style="margin-bottom: 8px;">{{ $build['category'] }}</span>
                            <h3>{{ $build['title'] }}</h3>
                        </div>
                        <p>{{ $build['specs_short'] }}</p>
                        <dl class="home-target">
                            <dt>Workload target</dt>
                            <dd>{{ $build['target_fps'] }}</dd>
                        </dl>
                        <div class="home-build-footer">
                            <div>
                                <span>Build price</span>
                                <strong class="font-mono">RM {{ number_format($build['price'], 2) }}</strong>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <a href="{{ route('builder.index', ['product_ids' => implode(',', $build['components'])]) }}" class="btn btn-outline btn-sm">Customize</a>
                                <form action="{{ route('cart.add') }}" method="POST" style="margin: 0;">
                                    @csrf
                                    <input type="hidden" name="is_pc_build" value="1">
                                    @foreach($build['components'] as $componentId)
                                        <input type="hidden" name="product_ids[]" value="{{ $componentId }}">
                                    @endforeach
                                    <button type="submit" class="btn btn-primary btn-sm">Add to cart</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="home-services">
            <div class="home-section-head">
                <div>
                    <h2 id="home-services">Services provided</h2>
                    <p class="section-subcopy">Included with every custom build and workshop assembly.</p>
                </div>
            </div>
            <div class="services-grid">
                @foreach($servicesProvided as $service)
                    <article class="home-build service-card">
                        <span class="badge badge-neutral" style="align-self: flex-start;">{{ $service['tag'] }}</span>
                        <h3>{{ $service['title'] }}</h3>
                        <p>{{ $service['desc'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="home-catalog">
            <div class="home-section-head">
                <h2 id="home-catalog">Hardware catalog</h2>
                <a href="{{ route('catalog.index') }}">Browse single components &rarr;</a>
            </div>
            <ul class="home-catalog">
                @foreach($categories as $cat)
                    <li>
                        <a href="{{ route('catalog.index', ['category' => $cat->name]) }}">
                            <span>{{ $cat->name }}</span>
                            <span class="font-mono">{{ $cat->products_count }} {{ Str::plural('part', $cat->products_count) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="home-consult" aria-labelledby="home-consult-title">
            <div>
                <h2 id="home-consult-title">Talk to the workshop</h2>
                <p>Planning a multi-GPU workstation or a custom liquid-cooling loop? Talk to our technicians at Plaza Low Yat.</p>
            </div>
            <div class="home-actions">
                <a href="{{ route('contact') }}" class="btn btn-outline">Contact a technician</a>
                <a href="{{ route('builder.index') }}">Open builder &rarr;</a>
            </div>
        </section>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const buttons = document.querySelectorAll('.prebuild-filter-btn');
        const cards = document.querySelectorAll('[data-prebuild-card]');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-prebuild-cat');

                buttons.forEach(function (b) {
                    const isActive = b === btn;
                    b.classList.toggle('btn-primary', isActive);
                    b.classList.toggle('btn-outline', !isActive);
                    b.classList.toggle('active', isActive);
                });

                cards.forEach(function (card) {
                    const match = target === 'all' || card.getAttribute('data-prebuild-card') === target;
                    card.style.display = match ? '' : 'none';
                });
            });
        });
    });
</script>
@endsection
