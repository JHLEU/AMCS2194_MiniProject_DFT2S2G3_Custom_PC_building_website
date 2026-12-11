@extends('layouts.app')

@section('title', 'Contact Us & Technical Workshop — GOPC')

@section('content')
<div class="container storefront-page" style="max-width: 1080px;">
    <!-- Title & Subtitle -->
    <div class="storefront-page-header storefront-intro">
        <div class="page-kicker"><span class="page-kicker-dot"></span>Service Desk &amp; Support Channels</div>
        <h1 class="storefront-title">Contact the workshop</h1>
        <p class="page-lead">
            Need help configuring components, inspecting build compatibility, or scheduling a walk-in workbench diagnostic? We are at your service.
        </p>
    </div>

    <!-- Quick Action Channels Grid -->
    <div class="contact-channel-grid">
        <!-- WhatsApp Direct -->
        <div class="card contact-channel-card" style="border-top: 2px solid #25D366;">
            <div>
                <h3 style="color: var(--text-primary); font-size: var(--type-card-title); font-weight: 600; margin-bottom: 8px;">WhatsApp Direct</h3>
                <p class="section-subcopy" style="margin: 0 auto;">
                    Live consultation with our certified PC building technicians for instant component quotes and advice.
                </p>
            </div>
            <a href="{{ $contactInfo['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="width: 100%;">
                Chat on WhatsApp ({{ $contactInfo['whatsapp_phone'] }})
            </a>
        </div>

        <!-- Phone Hotline -->
        <div class="card contact-channel-card" style="border-top: 2px solid var(--info);">
            <div>
                <h3 style="color: var(--text-primary); font-size: var(--type-card-title); font-weight: 600; margin-bottom: 8px;">Hotline Desk</h3>
                <p class="section-subcopy" style="margin: 0 auto;">
                    Direct hotline to our workshop technicians for active build queries, order questions, and urgent issues.
                </p>
            </div>
            <a href="tel:{{ str_replace(' ', '', $contactInfo['hotline']) }}" class="btn btn-outline" style="width: 100%;">
                Call: {{ $contactInfo['hotline'] }}
            </a>
        </div>

        <!-- Support Ticket -->
        <div class="card contact-channel-card" style="border-top: 2px solid var(--primary);">
            <div>
                <h3 style="color: var(--text-primary); font-size: var(--type-card-title); font-weight: 600; margin-bottom: 8px;">RMA &amp; Warranty Claim</h3>
                <p class="section-subcopy" style="margin: 0 auto;">
                    Need hardware replacement or workbench repairs? File an official RMA claim ticket online with rapid turnaround.
                </p>
            </div>
            <a href="{{ route('customer.support.create') }}" class="btn btn-primary" style="width: 100%;">
                Open RMA Ticket &rarr;
            </a>
        </div>
    </div>

    <!-- Store & Workshop Details Grid -->
    <div class="contact-details-grid">
        <!-- Location & Hours -->
        <div class="card" style="padding: 24px; margin-bottom: 0;">
            <div class="section-heading-row">
                <h3>Workshop Location &amp; Operating Hours</h3>
            </div>

            <div style="margin-bottom: 16px;">
                <span class="font-mono" style="color: var(--text-muted); font-size: 0.8125rem;">Storefront Address</span>
                <strong style="color: var(--text-primary); font-size: var(--type-body); line-height: 1.6; display: block; margin-top: 4px;">
                    {{ $contactInfo['address'] }}
                </strong>
            </div>

            <div style="margin-bottom: 16px;">
                <span class="font-mono" style="color: var(--text-muted); font-size: 0.8125rem;">Operating Hours</span>
                <span class="font-mono" style="color: var(--primary); font-weight: 600; font-size: var(--type-body); display: block; margin-top: 4px;">
                    {{ $contactInfo['operating_hours'] }}
                </span>
            </div>

            <div style="border-top: 1px solid var(--border-color); padding-top: 14px;">
                <span class="font-mono" style="color: var(--text-muted); font-size: 0.8125rem;">On-Site Workbench Services</span>
                <p class="section-subcopy" style="margin-top: 6px;">
                    {{ $contactInfo['workshop_service'] }}
                </p>
            </div>
        </div>

        <!-- Electronic Inquiries & Tracking -->
        <div class="card" style="padding: 24px; margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div class="section-heading-row">
                    <h3>Department Correspondence</h3>
                </div>

                <div style="margin-bottom: 16px;">
                    <span class="font-mono" style="color: var(--text-muted); font-size: 0.8125rem;">Sales &amp; Custom PC Build Inquiries</span>
                    <div style="margin-top: 4px;">
                        <a href="mailto:{{ $contactInfo['sales_email'] }}" class="font-mono" style="color: var(--primary); font-weight: 600;">
                            {{ $contactInfo['sales_email'] }}
                        </a>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <span class="font-mono" style="color: var(--text-muted); font-size: 0.8125rem;">Technical Diagnostics &amp; Warranty RMA</span>
                    <div style="margin-top: 4px;">
                        <a href="mailto:{{ $contactInfo['support_email'] }}" class="font-mono" style="color: var(--primary); font-weight: 600;">
                            {{ $contactInfo['support_email'] }}
                        </a>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <span class="font-mono" style="color: var(--text-muted); font-size: 0.8125rem;">Real-time Assembly &amp; Dispatch Tracking</span>
                    <div style="margin-top: 4px;">
                        <a href="{{ route('orders.track') }}" style="color: var(--primary); font-weight: 600;">
                            Live Order Tracking Portal &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div style="background: var(--bg-deep); border: 1px dashed var(--border-color); border-radius: var(--radius-sm); padding: 14px; font-size: 0.8125rem; color: var(--text-secondary); margin-top: 12px; line-height: 1.5;">
                <strong style="color: var(--text-primary);">Walk-in Notice:</strong> For direct hardware drops or diagnosis, please bring your order number or product serial barcode for priority servicing.
            </div>
        </div>
    </div>
</div>
@endsection
