@extends('layouts.admin')

@section('title', 'Booking ' . $booking->booking_id . ' - Vaishnavi Tours')
@section('page_title', 'Booking Details')

@section('content')
<!-- Header: Booking VT-XXXX -->
<div class="d-flex justify-between align-center flex-wrap gap-2 mb-4">
    <div>
        <a href="{{ route('admin.bookings.index') }}" style="font-size: 0.875rem; color: var(--slate-600); font-weight: 600; text-decoration: none;">
            ← Back to Bookings List
        </a>
        <div class="d-flex align-center gap-2 mt-1">
            <h1 style="font-size: 1.85rem; font-weight: 900; margin: 0; color: var(--dark-950);">
                Booking {{ $booking->booking_id }}
            </h1>
            <span class="badge badge-lg
                {{ $booking->isCompleted() ? 'badge-success' : '' }}
                {{ $booking->isUpcoming() ? 'badge-primary' : '' }}
                {{ $booking->isRunning() ? 'badge-warning' : '' }}
                {{ $booking->isCancelled() ? 'badge-danger' : '' }}
            ">
                {{ $booking->booking_status }}
            </span>
        </div>
    </div>

    <div class="d-flex align-center gap-2 flex-wrap">
        <!-- Mark as Dropped Button (Confirmation Dialog) -->
        @if(! $booking->isCompleted() && ! $booking->isCancelled())
            <button type="button" class="btn btn-sm" onclick="document.getElementById('mark-dropped-modal').style.display='flex'" style="background: #059669; border: 1px solid #059669; color: #fff; font-weight: 700;">
                <x-icon name="circle-check" size="16" style="margin-right: 4px;" /> Mark as Dropped
            </button>
        @endif

        <!-- Invoice -->
        <a href="{{ route('invoice.show', $booking->id) }}" class="btn btn-outline btn-sm" target="_blank">
            <x-icon name="printer" size="16" style="margin-right: 6px;" /> Print / View Tax Invoice
        </a>

        <!-- Edit -->
        <a href="{{ route('admin.bookings.edit', $booking->id) }}" class="btn btn-outline btn-sm">
            <x-icon name="edit" size="16" style="margin-right: 6px;" /> Edit Booking
        </a>

        <!-- Delete -->
        <form action="{{ route('admin.bookings.destroy', $booking->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this booking?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm"><x-icon name="trash-2" size="14" style="margin-right: 4px;" /> Delete</button>
        </form>

        <!-- WhatsApp Direct Message -->
        <button type="button" class="btn btn-sm d-inline-flex align-center"
            style="background:#25D366;color:#fff;border:none;"
            onclick="document.getElementById('wa-direct-modal').style.display='flex'">
            <x-icon name="message-circle" :size="14" style="margin-right: 5px;" /> WhatsApp
        </button>
    </div>
</div>

{{-- WhatsApp Direct Message Modal --}}
<div id="wa-direct-modal"
    style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:24px;width:100%;max-width:480px;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 style="font-weight:800;margin:0;display:flex;align-items:center;gap:6px;">
                <x-icon name="message-circle" :size="16" style="color:#25D366;" /> Send WhatsApp to Customer
            </h5>
            <button onclick="document.getElementById('wa-direct-modal').style.display='none'"
                style="background:none;border:none;font-size:1.2rem;cursor:pointer;">&times;</button>
        </div>
        <p style="font-size:0.83rem;color:var(--slate-500);margin-bottom:12px;">
            Booking: <strong>{{ $booking->booking_id }}</strong> |
            Customer: <strong>{{ $booking->customer?->name }}</strong>
        </p>
        <form method="POST" action="{{ route('admin.whatsapp.send-to-booking', $booking->id) }}">
            @csrf
            <div class="form-group mb-3">
                <label class="form-label fw-semibold">Message</label>
                <textarea name="message" class="form-control" rows="6" required
                    placeholder="Type your WhatsApp message to the customer...">Hello *{{ $booking->customer?->name }}*,

Regarding your booking *{{ $booking->booking_id }}* from {{ $booking->pickup_location }} to {{ $booking->destination }} on {{ \Carbon\Carbon::parse($booking->travel_date)->format('d M Y') }}.

</textarea>
            </div>
            <div class="d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-secondary btn-sm"
                    onclick="document.getElementById('wa-direct-modal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-sm" style="background:#25D366;color:#fff;border:none;">
                    <x-icon name="send" :size="13" class="me-1 inline" /> Send WhatsApp
                </button>
            </div>
        </form>
    </div>
</div>


@if(session('success'))
    <div class="alert alert-success mb-3">
        <x-icon name="circle-check" size="18" style="vertical-align: middle; margin-right: 4px;" /> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger mb-3">
        <x-icon name="alert-circle" size="18" style="vertical-align: middle; margin-right: 4px;" /> {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger mb-3">
        <strong style="display: flex; align-items: center; gap: 6px;"><x-icon name="alert-circle" size="18" /><span>Please address the following issues:</span></strong>
        <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Pending Cancellation Request Banner if Customer Requested -->
@if($booking->cancellation_status === 'Requested' && $booking->booking_status !== 'Cancelled')
    <div class="alert alert-danger mb-4" style="border-left: 5px solid #dc2626; background: #FFF5F5;">
        <div class="d-flex justify-between align-center flex-wrap gap-2">
            <div>
                <strong style="font-size: 1.05rem; color: #991B1B;">Customer Cancellation Request Pending Approval</strong>
                <p style="margin: 0.25rem 0 0 0; color: #7F1D1D; font-size: 0.9rem;">
                    Reason: <strong>{{ $booking->cancellation_reason ?: 'No specific reason provided' }}</strong>
                </p>
            </div>
            <div class="d-flex gap-2">
                <form action="{{ route('admin.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Approve customer cancellation request?');">
                    @csrf
                    <input type="hidden" name="cancellation_reason" value="{{ $booking->cancellation_reason ?: 'Customer requested cancellation approved by admin.' }}">
                    <button type="submit" class="btn btn-danger btn-sm">Approve Cancellation</button>
                </form>
            </div>
        </div>
    </div>
@endif

<!-- Main Grid -->
<div class="grid grid-3 gap-4">
    <!-- Left 2 Columns -->
    <div style="grid-column: span 2;">
        <!-- 1. Customer Information & Trip Information -->
        <div class="grid grid-2 gap-3 mb-4">
            <!-- Customer Information Card -->
            <div class="card">
                <div class="d-flex justify-between align-center mb-3">
                    <h3 style="font-size: 1rem; font-weight: 800; color: var(--dark-950); margin: 0;">
                        <x-icon name="user" size="20" class="text-primary" style="margin-right: 6px;" /> Customer Information
                    </h3>
                    <div class="d-flex align-center gap-1">
                        @if($booking->customer)
                            <a href="{{ route('admin.customers.edit', $booking->customer->id) }}" class="btn btn-outline btn-sm" style="font-size: 0.725rem; padding: 2px 7px; font-weight: 700;" title="Edit customer mobile, name, corporate GST or partner details">
                                <x-icon name="edit" :size="12" class="me-1 inline" /> Edit Customer
                            </a>
                        @endif
                    </div>
                </div>
                <div style="font-size: 0.925rem; line-height: 1.6;">
                    <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Name:</span></div>
                    <div style="font-weight: 800; font-size: 1.05rem; color: var(--dark-950); margin-bottom: 0.5rem;">
                        {{ $booking->customer->name ?? 'Guest User' }}
                    </div>

                    <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Mobile:</span></div>
                    <div style="font-weight: 700; color: var(--dark-900); margin-bottom: 0.5rem;">
                        <x-icon name="phone" size="14" style="margin-right: 4px;" /> {{ $booking->customer->phone ?? 'N/A' }}
                    </div>

                    <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Email:</span></div>
                    <div style="font-weight: 600; color: var(--slate-600);">
                        <x-icon name="mail" size="14" style="margin-right: 4px;" /> {{ $booking->customer->email ?? 'N/A' }}
                    </div>

                    <!-- Read-Only Legal Acceptance Record -->
                    <div style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px dashed var(--slate-200); font-size: 0.825rem;">
                        <div class="d-flex justify-between align-center mb-1">
                            <span style="color: var(--slate-500); font-weight: 700; text-transform: uppercase; font-size: 0.75rem;">Terms Accepted:</span>
                            @if($booking->terms_accepted)
                                <span class="badge badge-sm badge-success"><x-icon name="circle-check" size="14" style="margin-right: 4px;" /> Yes (v{{ $booking->terms_version ?? '1.0' }})</span>
                            @else
                                <span class="badge badge-sm" style="background: var(--slate-200); color: var(--slate-600);">Recorded with Booking</span>
                            @endif
                        </div>
                        <div class="d-flex justify-between align-center mb-1">
                            <span style="color: var(--slate-500); font-size: 0.75rem;">Agreed At:</span>
                            <span style="font-weight: 600; color: var(--dark-900);">
                                {{ $booking->terms_accepted_at ? $booking->terms_accepted_at->format('d M Y, h:i A') : ($booking->created_at ? $booking->created_at->format('d M Y, h:i A') : 'N/A') }}
                            </span>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--slate-400); margin-top: 0.25rem;">
                            <x-icon name="lock" size="14" style="margin-right: 4px;" /> Read-only legal record agreed at booking creation.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trip Information Card -->
            <div class="card">
                <div class="d-flex justify-between align-center mb-3">
                    <h3 style="font-size: 1rem; font-weight: 800; color: var(--dark-950); margin: 0;">
                        <x-icon name="route" size="20" class="text-primary" style="margin-right: 6px;" /> Trip Information
                    </h3>
                    <span class="badge" style="background: var(--slate-200); color: var(--dark-800); font-size: 0.75rem;">
                        {{ $booking->trip_type }}
                    </span>
                </div>
                <div style="font-size: 0.925rem; line-height: 1.6;">
                    <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Pickup Location:</span></div>
                    <div style="font-weight: 800; color: var(--dark-950); margin-bottom: 0.5rem;">
                        <x-icon name="map-pin" size="16" class="text-primary" style="margin-right: 4px;" /> {{ $booking->pickup_location }}
                    </div>

                    <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Destination:</span></div>
                    <div style="font-weight: 800; color: var(--dark-950); margin-bottom: 0.5rem;">
                        <x-icon name="map-pinned" size="16" class="text-primary" style="margin-right: 4px;" /> {{ $booking->destination }}
                    </div>

                    <div class="grid grid-2 gap-2 mt-2 pt-2" style="border-top: 1px dashed var(--slate-200);">
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700;">Date:</span>
                            <div style="font-weight: 700;">{{ $booking->travel_date->format('d M, Y') }}</div>
                        </div>
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700;">Time:</span>
                            <div style="font-weight: 700;">{{ date('h:i A', strtotime($booking->travel_time)) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calculated Road Route & Distance Map Card -->
        <x-route-map-card :booking="$booking" :editable="true" />

        @if($booking->booking_category === 'TP' || $booking->travel_partner_name)
            <!-- Travel Partner / Agent Details Card -->
            <div class="card mb-4" style="border-left: 4px solid #D97706; background: #FFFDF5;">
                <div class="d-flex justify-between align-center mb-2">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #92400E; margin: 0; display: flex; align-items: center; gap: 6px;">
                        <x-icon name="handshake" :size="16" style="margin-right:4px;" /> Travel Partner / Agent Details
                    </h3>
                    <span class="badge" style="background: #FEF3C7; color: #92400E; font-weight: 700;">
                        TP Category [{{ $booking->booking_id }}]
                    </span>
                </div>
                <div class="grid grid-3 gap-3" style="font-size: 0.9rem;">
                    <div>
                        <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Partner Name:</span>
                        <strong style="color: var(--dark-900);">{{ $booking->travel_partner_name ?: 'N/A' }}</strong>
                    </div>
                    <div>
                        <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Phone / Mobile:</span>
                        @if($booking->travel_partner_phone)
                            <a href="tel:{{ $booking->travel_partner_phone }}" style="color: #D97706; font-weight: 700; text-decoration: none;">
                                {{ $booking->travel_partner_phone }}
                            </a>
                        @else
                            <span style="color: var(--slate-400);">N/A</span>
                        @endif
                    </div>
                    <div>
                        <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Email:</span>
                        <span style="color: var(--slate-700);">{{ $booking->travel_partner_email ?: 'N/A' }}</span>
                    </div>
                </div>
                @if($booking->travel_partner_address || $booking->travel_partner_commission || $booking->travel_partner_notes)
                    <div class="grid grid-3 gap-3 mt-2 pt-2" style="border-top: 1px dashed #FDE68A; font-size: 0.85rem;">
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Partner Office Address:</span>
                            <span style="color: var(--slate-700);">{{ $booking->travel_partner_address ?: 'N/A' }}</span>
                        </div>
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Commission / Payout:</span>
                            <strong style="color: #059669;">{{ $booking->travel_partner_commission ? '₹' . number_format($booking->travel_partner_commission, 2) : 'Not specified' }}</strong>
                        </div>
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Partner Notes:</span>
                            <span style="color: var(--slate-600);">{{ $booking->travel_partner_notes ?: 'None' }}</span>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        @if($booking->booking_category === 'CORP' || $booking->corporate_company_name)
            <!-- Corporate Account Card -->
            <div class="card mb-4" style="border-left: 4px solid #7C3AED; background: #FDFCFF;">
                <div class="d-flex justify-between align-center mb-2">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #5B21B6; margin: 0; display: flex; align-items: center; gap: 6px;">
                        <x-icon name="building-2" :size="15" /> Corporate Client Account
                    </h3>
                    <span class="badge" style="background: #EDE9FE; color: #5B21B6; font-weight: 700;">
                        CORP Category
                    </span>
                </div>
                <div class="grid grid-3 gap-3" style="font-size: 0.9rem;">
                    <div>
                        <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Company Name:</span>
                        <strong style="color: var(--dark-900);">{{ $booking->corporate_company_name ?: 'N/A' }}</strong>
                    </div>
                    <div>
                        <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">GSTIN:</span>
                        <span style="font-family: monospace; font-weight: 700; color: #6D28D9;">{{ $booking->corporate_gstin ?: 'N/A' }}</span>
                    </div>
                    <div>
                        <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Contact Person:</span>
                        <span style="color: var(--slate-700);">{{ $booking->corporate_contact_person ?: 'N/A' }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- 2. Vehicle Information & Driver Information -->
        <div class="grid grid-2 gap-3 mb-4">
            <!-- Vehicle Information Card -->
            <div class="card" style="border-top: 3px solid var(--primary);">
                <div class="d-flex justify-between align-center mb-3">
                    <h3 style="font-size: 1rem; font-weight: 800; color: var(--dark-950); margin: 0;">
                        <x-icon name="car-front" size="20" class="text-primary" style="margin-right: 6px;" /> Vehicle Information
                    </h3>
                    @if($booking->vehicle)
                        <span class="badge badge-success">{{ $booking->vehicle->status }}</span>
                    @else
                        <span class="badge badge-danger">Not Assigned</span>
                    @endif
                </div>

                <div style="background: var(--slate-50); border-radius: 6px; padding: 0.75rem; margin-bottom: 0.75rem; border: 1px solid var(--slate-200);">
                    <div class="grid grid-2 gap-2">
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Booked Category</span>
                            <strong style="color: var(--dark-950); font-size: 0.95rem;">
                                {{ $booking->effective_vehicle_category ?: 'Standard' }}
                            </strong>
                        </div>
                        <div>
                            <span style="color: var(--slate-500); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block;">Model Preference</span>
                            <span style="color: {{ $booking->effective_vehicle_model ? '#4F46E5' : 'var(--slate-600)' }}; font-weight: 600; font-size: 0.9rem;">
                                {{ $booking->effective_vehicle_model ?: 'Any in category' }}
                            </span>
                        </div>
                    </div>
                </div>

                @if($booking->vehicle)
                    <div style="font-size: 0.925rem; line-height: 1.6;">
                        <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Allocated Fleet Vehicle:</span></div>
                        <div style="font-weight: 800; font-size: 1.05rem; color: var(--dark-950); margin-bottom: 0.5rem;">
                            {{ $booking->vehicle->name }} ({{ $booking->vehicle->vehicle_type }})
                        </div>

                        <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Registration:</span></div>
                        <div style="font-weight: 800; font-family: monospace; color: var(--dark-900); margin-bottom: 0.5rem;">
                            {{ $booking->vehicle->registration_number }}
                        </div>

                        <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Seats:</span></div>
                        <div style="font-weight: 700; color: var(--slate-700);">
                            {{ $booking->vehicle->seating_capacity }} Seater ({{ $booking->vehicle->ac_non_ac }})
                        </div>
                    </div>
                @else
                    <p style="color: #dc2626; font-size: 0.875rem; font-weight: 600; margin-bottom: 1rem;">
                        No vehicle allocated yet. Select an available fleet car below.
                    </p>
                @endif

                <!-- Assign Vehicle Form (Available only, overlap checked) -->
                @if(!in_array($booking->booking_status, ['Trip Started', 'On The Way', 'Completed', 'Cancelled']))
                    <div class="mt-3 pt-3" style="border-top: 1px solid var(--slate-200);">
                        <form action="{{ route('admin.bookings.assign-vehicle', $booking->id) }}" method="POST">
                            @csrf
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 700; margin-bottom: 0.35rem;">Allocate Vehicle</label>
                            
                            <div class="d-flex gap-3 mb-2" style="font-size: 12px; font-weight: 600;">
                                <label style="cursor: pointer; display: flex; align-items: center; gap: 4px;">
                                    <input type="radio" name="vehicle_source" value="own" checked onchange="document.getElementById('showAssignOwnBox').style.display='flex'; document.getElementById('showAssignTpBox').style.display='none';"> 🏢 Own Fleet
                                </label>
                                <label style="cursor: pointer; display: flex; align-items: center; gap: 4px; color: #B45309;">
                                    <input type="radio" name="vehicle_source" value="third_party" onchange="document.getElementById('showAssignOwnBox').style.display='none'; document.getElementById('showAssignTpBox').style.display='block';"> Third Party Vehicle (Travel Partner)
                                </label>
                            </div>

                            <div id="showAssignOwnBox" class="d-flex gap-2">
                                <select name="vehicle_id" class="searchable-select form-select form-select-sm" style="font-size: 0.85rem;">
                                    <option value="">-- Select Fleet Vehicle (Multi-Trip Allowed) --</option>
                                    @foreach($availableVehicles as $v)
                                        <option value="{{ $v->id }}" {{ $booking->vehicle_id == $v->id ? 'selected' : '' }}>
                                            {{ $v->name }} ({{ $v->registration_number }}) - {{ $v->is_third_party ? 'Third-Party' : 'Own Fleet' }} [{{ $v->status }}]
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm" style="white-space: nowrap;">
                                    Assign Vehicle
                                </button>
                            </div>

                            <div id="showAssignTpBox" style="display: none; background: #FFFBEB; border: 1.5px solid #FCD34D; padding: 0.85rem; border-radius: 8px;">
                                <div style="font-size: 11px; font-weight: 800; color: #92400E; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <x-icon name="handshake" :size="16" style="margin-right:4px;" /> Travel Partner / Outsourced Vehicle Allocation
                                </div>

                                @if(!empty($existingTpVehicles) && $existingTpVehicles->count() > 0)
                                    <div class="mb-2">
                                        <label style="font-size: 11px; font-weight: 700; color: #78350F; display: block; margin-bottom: 2px;">
                                            Select Previously Saved Partner Vehicle:
                                        </label>
                                        <select name="existing_tp_vehicle_id" id="show_existing_tp_vehicle_id" class="searchable-select form-select form-select-sm" style="font-size: 12px; font-weight: 600; background: #fff;" onchange="if(this.value){ document.getElementById('show_tp_manual_inputs').style.display='none'; }else{ document.getElementById('show_tp_manual_inputs').style.display='block'; }">
                                            <option value="">-- Or Choose Existing Saved Partner Cab --</option>
                                            @foreach($existingTpVehicles as $tpV)
                                                <option value="{{ $tpV->id }}">
                                                    {{ $tpV->registration_number }} — {{ $tpV->name }} ({{ $tpV->vendor_name ?: 'Partner' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div style="font-size: 11px; color: #B45309; text-align: center; margin: 4px 0 6px 0; font-weight: 600;">— OR ENTER NEW PARTNER CAB BELOW —</div>
                                @endif

                                <div id="show_tp_manual_inputs">
                                    <div class="mb-2">
                                        <label style="font-size: 11px; font-weight: 700; color: #78350F; display: block; margin-bottom: 2px;">
                                            Vehicle Number *
                                        </label>
                                        <input type="text" name="third_party_vehicle_number" class="form-control form-control-sm" placeholder="e.g. CG 04 HA 4521" style="text-transform: uppercase; font-weight: 700; background: #fff;">
                                    </div>
                                    <div class="grid grid-2 gap-2 mb-2">
                                        <div>
                                            <label style="font-size: 11px; font-weight: 700; color: #78350F; display: block; margin-bottom: 2px;">Vehicle Model</label>
                                            <input type="text" name="third_party_vehicle_name" class="form-control form-control-sm" placeholder="e.g. Maruti Dzire White / Ertiga" style="background: #fff;">
                                        </div>
                                        <div>
                                            <label style="font-size: 11px; font-weight: 700; color: #78350F; display: block; margin-bottom: 2px;">Partner / Agency Name</label>
                                            <input type="text" name="third_party_vendor_name" list="savedPartnersListShow" class="form-control form-control-sm" placeholder="Agency or Vendor Name" value="{{ $booking->travel_partner_name }}" style="background: #fff;">
                                            <datalist id="savedPartnersListShow">
                                                @foreach($travelPartners ?? [] as $tp)
                                                    <option value="{{ $tp['name'] }}">{{ $tp['phone'] ? ' - ' . $tp['phone'] : '' }}</option>
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label style="font-size: 11px; font-weight: 700; color: #78350F; display: block; margin-bottom: 2px;">Partner / Vendor Phone (Optional)</label>
                                        <input type="tel" name="third_party_vendor_phone" class="form-control form-control-sm" placeholder="e.g. 9876543210" value="{{ $booking->travel_partner_phone }}" style="background: #fff;">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-warning btn-sm w-100" style="font-weight: 800; color: #78350F; margin-top: 4px;">
                                    Allocate Partner Vehicle
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            <!-- Driver Information Card -->
            <div class="card" style="border-top: 3px solid var(--dark-900);">
                <div class="d-flex justify-between align-center mb-3">
                    <h3 style="font-size: 1rem; font-weight: 800; color: var(--dark-950); margin: 0;">
                        <x-icon name="award" size="20" class="text-primary" style="margin-right: 6px;" /> Driver Information
                    </h3>
                    @if($booking->driver)
                        <span class="badge badge-success">{{ $booking->driver->status }}</span>
                    @else
                        <span class="badge badge-danger">Not Assigned</span>
                    @endif
                </div>

                @if($booking->driver)
                    <div style="font-size: 0.925rem; line-height: 1.6;">
                        <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Driver:</span></div>
                        <div style="font-weight: 800; font-size: 1.05rem; color: var(--dark-950); margin-bottom: 0.5rem;">
                            {{ $booking->driver->name }}
                        </div>

                        <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Mobile:</span></div>
                        <div style="font-weight: 700; color: var(--dark-900); margin-bottom: 0.5rem;">
                            {{ $booking->driver->mobile }}
                        </div>

                        <div><span style="color: var(--slate-500); font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">License / Rating:</span></div>
                        <div style="font-weight: 600; color: var(--slate-700);">
                            Lic: {{ $booking->driver->license_number }} (<x-icon name="star" :size="11" class="text-amber-500 fill-amber-500" /> {{ $booking->driver->rating }})
                        </div>

                        @php
                            $cleanDriverPhone = preg_replace('/[^0-9]/', '', $booking->driver->mobile ?? '');
                            if (strlen($cleanDriverPhone) === 10) {
                                $cleanDriverPhone = '91' . $cleanDriverPhone;
                            }
                            $passengerName = $booking->customer->name ?? 'Guest Passenger';
                            $passengerPhone = $booking->customer->phone ?? 'N/A';
                            $vehInfo = $booking->vehicle ? ($booking->vehicle->name . ' [' . $booking->vehicle->registration_number . ']') : 'Vehicle Allocated';
                            $tripDateStr = $booking->travel_date ? $booking->travel_date->format('d M Y') : 'Today';

                            $dutySlipText = "🚖 *VAISHNAVI TOURS - DUTY ALLOCATION* 🚖\n"
                                . "Namaste *{$booking->driver->name}* ji,\n"
                                . "Aapko nayi duty assign hui hai:\n\n"
                                . "📋 *Booking ID:* #{$booking->booking_id}\n"
                                . "👤 *Passenger:* {$passengerName}\n"
                                . "📞 *Passenger Mobile:* {$passengerPhone}\n"
                                . "📍 *Pickup:* {$booking->pickup_location}\n"
                                . "🏁 *Drop:* {$booking->destination}\n"
                                . "📅 *Date:* {$tripDateStr}\n"
                                . "⏰ *Reporting Time:* {$booking->travel_time}\n"
                                . "🚗 *Vehicle:* {$vehInfo}\n"
                                . "💰 *Collect from Customer:* ₹" . number_format($booking->balance_amount, 2) . "\n"
                                . ($booking->notes ? ("📝 *Notes:* " . $booking->notes . "\n") : "")
                                . "\nKripya pickup time se 15 minute pehle pahuchein.\n"
                                . "Dispatch Helpline: +91 92447 84443 / +91 91794 84443\n"
                                . "*Vaishnavi Tours & Travels Bilaspur*";
                        @endphp

                        <div class="mt-3 pt-3" style="border-top: 1px dashed var(--slate-200); display: flex; flex-direction: column; gap: 8px;">
                            <a href="https://wa.me/{{ $cleanDriverPhone }}?text={{ urlencode($dutySlipText) }}" target="_blank" class="btn btn-sm" style="background: #25D366; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 6px; text-decoration: none; border-radius: 6px; padding: 0.5rem 0.75rem;">
                                <x-icon name="message-circle" :size="15" /> Send Booking Details to Driver via WhatsApp
                            </a>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline btn-sm" onclick="copyDriverDutySlip()" style="flex: 1; font-weight: 700; font-size: 0.775rem; display: flex; align-items: center; justify-content: center; gap: 4px;">
                                    <x-icon name="copy" :size="13" /> Copy Duty Slip
                                </button>
                                <a href="tel:{{ $booking->driver->mobile }}" class="btn btn-outline btn-sm" style="font-weight: 700; font-size: 0.775rem; display: flex; align-items: center; justify-content: center; gap: 4px;">
                                    <x-icon name="phone" :size="13" /> Call Driver
                                </a>
                            </div>
                            <div id="duty_copy_toast" style="display: none; font-size: 0.75rem; color: #166534; background: #DCFCE7; padding: 4px 8px; border-radius: 4px; text-align: center; font-weight: 600;">
                                Driver duty slip copied to clipboard!
                            </div>
                            <textarea id="rawDriverDutySlip" style="display: none;">{{ $dutySlipText }}</textarea>
                        </div>
                    </div>
                @else
                    <p style="color: #dc2626; font-size: 0.875rem; font-weight: 600; margin-bottom: 1rem;">
                        No chauffeur assigned yet. Select an available chauffeur below.
                    </p>
                @endif

                <!-- Assign Driver Form (Available only, activates Trip) -->
                @if(!in_array($booking->booking_status, ['Trip Started', 'On The Way', 'Completed', 'Cancelled']))
                    <div class="mt-3 pt-3" style="border-top: 1px solid var(--slate-200);">
                        <form action="{{ route('admin.bookings.assign-driver', $booking->id) }}" method="POST">
                            @csrf
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Assign Chauffeur / Driver (Multi-Trip Allowed)</label>
                            <div class="d-flex gap-2">
                                <select name="driver_id" class="searchable-select form-select form-select-sm" required style="font-size: 0.85rem;">
                                    <option value="">-- Select Chauffeur / Driver --</option>
                                    @foreach($availableDrivers as $d)
                                        <option value="{{ $d->id }}" {{ $booking->driver_id == $d->id ? 'selected' : '' }}>
                                            {{ $d->name }} ({{ $d->mobile }}) - {{ $d->status }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-dark btn-sm" style="white-space: nowrap;">
                                    Assign Driver
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <!-- 3. Controlled Status Workflow & Lifecycle Timestamps -->
        <div class="card mb-4" style="border-top: 4px solid var(--primary);">
            <div class="d-flex justify-between align-center mb-3">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--dark-950); margin: 0;">
                    <x-icon name="zap" size="20" class="text-primary" style="margin-right: 6px;" /> Automated Lifecycle &amp; Status Workflow
                </h3>
                <span class="badge badge-lg {{ $booking->isCompleted() ? 'badge-success' : ($booking->isRunning() ? 'badge-warning' : ($booking->isCancelled() ? 'badge-danger' : 'badge-primary')) }}">
                    Current: {{ $booking->booking_status }}
                </span>
            </div>

            <div class="grid grid-4 gap-2 mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 0.75rem; font-size: 0.78rem;">
                <div>
                    <span style="color: #64748B; display: block; font-weight: 700; text-transform: uppercase; font-size: 0.68rem;">Confirmed At (IST)</span>
                    <strong>{{ $booking->confirmed_at ? $booking->confirmed_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') : $booking->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</strong>
                </div>
                <div>
                    <span style="color: #64748B; display: block; font-weight: 700; text-transform: uppercase; font-size: 0.68rem;">Moved to Running</span>
                    <strong>{{ $booking->running_at ? $booking->running_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') : '—' }}</strong>
                </div>
                <div>
                    <span style="color: #64748B; display: block; font-weight: 700; text-transform: uppercase; font-size: 0.68rem;">Customer Dropped At</span>
                    <strong>{{ $booking->dropped_at ? $booking->dropped_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') : '—' }}</strong>
                </div>
                <div>
                    <span style="color: #64748B; display: block; font-weight: 700; text-transform: uppercase; font-size: 0.68rem;">Completed By</span>
                    <strong>{{ $booking->completedBy?->name ?? ($booking->completed_at ? 'Administrator' : '—') }}</strong>
                </div>
            </div>

            @if($booking->isCompleted() || $booking->isCancelled())
                <div class="alert alert-info" style="margin: 0;">
                    This booking has reached its final state: <strong>{{ $booking->booking_status }}</strong>. No further lifecycle transitions are permitted.
                    @if($booking->isCancelled() && $booking->cancelled_at)
                        <div style="font-size: 0.85rem; margin-top: 0.35rem;">
                            Cancelled on {{ $booking->cancelled_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST by {{ $booking->cancelledBy->name ?? 'Administrator' }}. Reason: {{ $booking->cancellation_reason }}
                        </div>
                    @endif
                </div>
            @else
                <form action="{{ route('admin.bookings.status', $booking->id) }}" method="POST" class="grid grid-3 gap-2 align-end">
                    @csrf
                    <div>
                        <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Allowed Next Workflow Status</label>
                        <select name="booking_status" class="form-select" required>
                            @foreach(\App\Models\Booking::WORKFLOW_TRANSITIONS[$booking->booking_status] ?? [\App\Models\Booking::STATUS_RUNNING, \App\Models\Booking::STATUS_COMPLETED, \App\Models\Booking::STATUS_CANCELLED] as $st)
                                <option value="{{ $st }}">Advance to: {{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Remarks / Operational Notes</label>
                        <input type="text" name="remarks" class="form-control" placeholder="Audit remarks...">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-dark w-100" style="height: 42px;">
                            Apply Controlled Transition
                        </button>
                    </div>
                </form>

                <div class="mt-3 pt-3" style="border-top: 1px dashed var(--slate-200); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                    <div style="font-size: 0.85rem; color: #065F46;">
                        <strong>Drop Confirmation:</strong> Confirm customer drop-off to mark booking Completed and release vehicle &amp; chauffeur.
                    </div>
                    <button type="button" class="btn btn-sm" onclick="document.getElementById('mark-dropped-modal').style.display='flex'" style="background: #059669; border: 1px solid #059669; color: #fff; font-weight: 700;">
                        <x-icon name="check" :size="14" style="margin-right:4px;" /> Mark as Dropped
                    </button>
                </div>
            @endif
        </div>

        <!-- 4. Activity History & Notifications Audit Log -->
        <div class="card mb-4">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--dark-950); margin-bottom: 1rem;">
                <x-icon name="clipboard-list" size="20" class="text-primary" style="margin-right: 6px;" /> Booking Activity History (IST Audit Trail)
            </h3>

            <div class="table-responsive">
                <table class="table" style="font-size: 0.84rem;">
                    <thead>
                        <tr>
                            <th>Timestamp (IST)</th>
                            <th>Event</th>
                            <th>Transition</th>
                            <th>Source / Actor</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($booking->statusHistories as $history)
                            <tr>
                                <td style="white-space: nowrap; color: var(--slate-600); font-weight: 600;">
                                    {{ $history->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="badge" style="background: #EFF6FF; color: #1D4ED8; font-weight: 700;">
                                        {{ $history->event_label }}
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    @if($history->old_status && $history->old_status !== $history->new_status)
                                        <span class="badge" style="background: var(--slate-200); color: var(--slate-700);">{{ $history->old_status }}</span>
                                        &rarr;
                                    @endif
                                    <span class="badge badge-primary">{{ $history->new_status }}</span>
                                </td>
                                <td style="white-space: nowrap; font-weight: 700;">
                                    @if(($history->source ?? 'admin') === 'system')
                                        <span style="color: #7C3AED;">System (Auto)</span>
                                    @else
                                        {{ $history->changer->name ?? ucfirst($history->source ?? 'Admin') }}
                                    @endif
                                </td>
                                <td>
                                    {{ $history->remarks ?: $history->comment }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--slate-500); padding: 1.5rem;">
                                    No activity history recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Special Notes if any -->
        @if($booking->notes)
            <div class="card mb-4" style="background: #FFFDF5; border-left: 4px solid var(--primary);">
                <div style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--primary-dark); margin-bottom: 0.25rem;">
                    Special Notes from Customer
                </div>
                <div style="color: var(--dark-900); font-size: 0.95rem;">
                    {{ $booking->notes }}
                </div>
            </div>
        @endif
    </div>

    <!-- Right Column: Financial Information & Quick Actions -->
    <div>
        <!-- Financial Information Card -->
        <div class="card mb-4" style="border-top: 4px solid #10B981;">
            <div class="d-flex justify-between align-center mb-3">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--dark-950); margin: 0;">
                    <x-icon name="credit-card" size="20" class="text-primary" style="margin-right: 6px;" /> Financial Information
                </h3>
                <span class="badge badge-lg {{ in_array($booking->payment_status, ['Fully Paid', 'Paid'], true) ? 'badge-paid' : (in_array($booking->payment_status, ['Advance Paid', 'Partially Paid', 'Partial'], true) ? 'badge-warning' : 'badge-pending') }}">
                    {{ $booking->payment_status }}
                </span>
            </div>

            <div style="background: var(--slate-50); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem;">
                <div class="d-flex justify-between align-center mb-2" style="font-size: 0.92rem;">
                    <span style="color: var(--slate-600);">Total Booking Amount:</span>
                    <strong style="font-size: 1.15rem; color: var(--dark-950);">₹{{ number_format($booking->total_amount, 2) }}</strong>
                </div>
                <div class="d-flex justify-between align-center mb-2" style="font-size: 0.9rem;">
                    <span style="color: var(--slate-600);">Advance Payment:</span>
                    <strong style="color: #2563EB;">₹{{ number_format($booking->advance_amount ?? 0, 2) }}</strong>
                </div>
                <div class="d-flex justify-between align-center mb-2" style="font-size: 0.9rem;">
                    <span style="color: var(--slate-600);">Additional Payments:</span>
                    <strong style="color: #0284C7;">₹{{ number_format($booking->additional_payments_amount, 2) }}</strong>
                </div>
                <div class="d-flex justify-between align-center mb-2" style="font-size: 0.92rem;">
                    <span style="color: var(--slate-600);">Total Amount Received:</span>
                    <strong style="font-size: 1.15rem; color: #059669;">₹{{ number_format($booking->paid_amount, 2) }}</strong>
                </div>
                <div class="d-flex justify-between align-center pt-2" style="border-top: 1.5px solid var(--slate-200); font-size: 1rem;">
                    <span style="font-weight: 800; color: var(--dark-950);">Outstanding Balance:</span>
                    <strong style="font-size: 1.3rem; color: {{ $booking->balance_amount > 0 ? '#DC2626' : '#16A34A' }};">
                        ₹{{ number_format($booking->balance_amount, 2) }}
                    </strong>
                </div>
            </div>

            @if($booking->pricing_details)
                <div style="border: 1px solid var(--slate-200); padding: 0.85rem; margin-bottom: 1.25rem; font-size: 0.825rem; border-radius: 6px; background: #F8FAFC;">
                    <strong>Configured fare details</strong>
                    <div style="color: var(--slate-600); margin-top: 0.35rem; line-height: 1.6;">
                        @if(isset($booking->pricing_details['vehicle_rent']) && $booking->pricing_details['vehicle_rent'] !== null)Vehicle Rent: <strong>₹{{ number_format($booking->pricing_details['vehicle_rent'], 2) }}</strong> · @endif
                        @if(isset($booking->pricing_details['per_km_rate']) && $booking->pricing_details['per_km_rate'] !== null)Per KM: <strong>₹{{ number_format($booking->pricing_details['per_km_rate'], 2) }}</strong> · @endif
                        @if(isset($booking->pricing_details['distance_km']) && $booking->pricing_details['distance_km'] !== null)Distance: <strong>{{ $booking->pricing_details['distance_km'] }} KM</strong> · @endif
                        @if(isset($booking->pricing_details['toll_charge']) && $booking->pricing_details['toll_charge'] !== null)Toll: <strong>₹{{ number_format($booking->pricing_details['toll_charge'], 2) }}</strong> · @endif
                        @if(isset($booking->pricing_details['parking_charge']) && $booking->pricing_details['parking_charge'] !== null)Parking: <strong>₹{{ number_format($booking->pricing_details['parking_charge'], 2) }}</strong> · @endif
                        @if(isset($booking->pricing_details['other_charge']) && $booking->pricing_details['other_charge'] !== null)Other: <strong>₹{{ number_format($booking->pricing_details['other_charge'], 2) }}</strong> · @endif
                        @if($booking->pricing_details['included_km'] ?? null){{ $booking->pricing_details['included_km'] }} KM included · @endif
                        @if($booking->pricing_details['included_hours'] ?? null){{ $booking->pricing_details['included_hours'] }} hours included · @endif
                        @if($booking->pricing_details['extra_km_rate'] ?? null)Extra KM ₹{{ number_format($booking->pricing_details['extra_km_rate'], 2) }} · @endif
                        @if($booking->pricing_details['extra_hour_rate'] ?? null)Extra hour ₹{{ number_format($booking->pricing_details['extra_hour_rate'], 2) }} · @endif
                        @if($booking->pricing_details['toll_type'] ?? null)Toll {{ $booking->pricing_details['toll_type'] }} · @endif
                        @if($booking->pricing_details['parking_type'] ?? null)Parking {{ $booking->pricing_details['parking_type'] }} · @endif
                        @if($booking->pricing_details['border_tax_type'] ?? null)Border tax {{ $booking->pricing_details['border_tax_type'] }} · @endif
                        @if($booking->pricing_details['night_charge'] ?? null)Night charge ₹{{ number_format($booking->pricing_details['night_charge'], 2) }} · @endif
                        @if($booking->pricing_details['driver_food_type'] ?? null)Driver food {{ $booking->pricing_details['driver_food_type'] }} · @endif
                        @if($booking->pricing_details['gst_applicable'] ?? false)GST applicable @endif
                    </div>
                </div>
            @endif

            <!-- Update Amount Form (Section 16) -->
            <div style="margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 1px dashed var(--slate-200);">
                <h4 style="font-size: 0.9rem; font-weight: 800; color: var(--dark-900); margin-bottom: 0.75rem;">
                    <x-icon name="edit" size="16" style="margin-right: 6px;" /> Update Total / Paid Amount
                </h4>
                <form action="{{ route('admin.bookings.amount', $booking->id) }}" method="POST">
                    @csrf
                    <div class="form-group mb-2">
                        <label class="form-label" style="font-size: 0.775rem;">Total Amount (₹)</label>
                        <input type="number" step="0.01" min="0" name="total_amount" class="form-control form-control-sm" value="{{ $booking->total_amount }}" required>
                    </div>
                    <div class="form-group mb-2">
                        <label class="form-label" style="font-size: 0.775rem;">Paid Amount (₹)</label>
                        <input type="number" step="0.01" min="0" name="paid_amount" class="form-control form-control-sm" value="{{ $booking->paid_amount }}" required>
                        <small style="color: var(--slate-500); font-size: 0.725rem;">Balance auto-calculated.</small>
                    </div>
                    <button type="submit" class="btn btn-dark btn-sm w-100">
                        Update Amount
                    </button>
                </form>
            </div>

            <!-- Customer Online Payment Links & Official UPI QR -->
            @if($booking->total_amount > 0 && $booking->balance_amount > 0)
                @php
                    $fullPayUrl = route('payment.pay', ['booking' => $booking->id, 'mode' => 'full']);
                    $advanceAmount = min((float) $booking->balance_amount, max(500, round((float) $booking->total_amount * 0.25)));
                    $advancePayUrl = route('payment.pay', ['booking' => $booking->id, 'mode' => 'advance']);
                    $upiId = \App\Models\Setting::get('upi_id', config('vaishnavi.upi_id', '9179484443m@pnb'));
                    $upiMerchant = \App\Models\Setting::get('upi_merchant_name', config('vaishnavi.upi_merchant_name', 'VAISHNAVI TOURS'));
                    $qrImageUrl = asset('assets/images/upi_qr.jpg');
                    $custPhone = preg_replace('/[^0-9]/', '', $booking->customer->phone ?? '');
                    if (strlen($custPhone) === 10) { $custPhone = '91' . $custPhone; }

                    $paymentShareMsg = "Namaste " . ($booking->customer->name ?? 'Customer') . ",\n"
                        . "Your booking #" . $booking->booking_id . " with *Vaishnavi Tours* is ready! 🚖\n\n"
                        . "📍 *Route:* " . $booking->pickup_location . " to " . $booking->destination . "\n"
                        . "📅 *Date:* " . ($booking->travel_date ? (is_string($booking->travel_date) ? date('d M Y', strtotime($booking->travel_date)) : $booking->travel_date->format('d M Y')) : '') . "\n"
                        . "💰 *Total Fare:* ₹" . number_format($booking->total_amount, 2) . "\n"
                        . "⏳ *Payable Amount:* ₹" . number_format($booking->balance_amount, 2) . "\n\n"
                        . "📱 *DIRECT UPI PAYMENT DETAILS:*\n"
                        . "• *Merchant:* " . $upiMerchant . "\n"
                        . "• *UPI ID:* " . $upiId . "\n"
                        . "• *Bank:* Punjab National Bank (PNB)\n"
                        . "• *Pay using any UPI App:* Google Pay, PhonePe, Paytm, BHIM, Amazon Pay\n\n"
                        . "🖼️ *Scan & Pay QR Code:*\n" . $qrImageUrl . "\n\n"
                        . "🔗 *Payment Portal Link:*\n"
                        . "1. 💳 Full Payment (₹" . number_format($booking->balance_amount, 2) . "): " . $fullPayUrl . "\n"
                        . "2. ⚡ 25% Advance (₹" . number_format($advanceAmount, 0) . "): " . $advancePayUrl . "\n"
                        . "3. 💵 Pay Later (Cash / UPI to driver during journey)\n\n"
                        . "After paying via UPI, please share the 12-digit UTR/Ref or screenshot.\n"
                        . "Thank you, Vaishnavi Tours Bilaspur!";
                @endphp
                <div style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #f8fafc; border: 1px solid var(--slate-200);">
                    <h4 style="font-size: 0.9rem; font-weight: 800; color: var(--dark-900); margin-bottom: 0.6rem; display: flex; align-items: center; justify-content: space-between;">
                        <span><x-icon name="credit-card" size="16" style="margin-right: 6px;" /> Customer Payment & UPI QR</span>
                        <span class="badge badge-sm badge-success" style="background: #10B981; color: #fff;">PNB UPI Active</span>
                    </h4>

                    <!-- PNB UPI Summary Box -->
                    <div style="background: #FFFDF5; border: 1.5px solid #FCD34D; border-radius: 6px; padding: 0.75rem; margin-bottom: 0.75rem; font-size: 11.5px;">
                        <div class="d-flex justify-between align-center mb-1">
                            <strong style="color: #92400E;">Official PNB Merchant UPI:</strong>
                            <span class="badge badge-warning" style="font-size: 10px;">{{ $upiMerchant }}</span>
                        </div>
                        <div class="d-flex justify-between align-center gap-2 mb-2">
                            <span style="font-family: monospace; font-weight: 700; color: #1E293B; font-size: 12.5px;">{{ $upiId }}</span>
                            <button type="button" class="btn btn-outline btn-sm" style="padding: 1px 6px; font-size: 10.5px;" onclick="navigator.clipboard.writeText('{{ $upiId }}'); alert('UPI ID copied to clipboard: {{ $upiId }}');">
                                <x-icon name="clipboard" :size="13" style="margin-right:3px;" /> Copy UPI ID
                            </button>
                        </div>
                        <div class="d-flex align-center gap-2">
                            <a href="{{ $qrImageUrl }}" target="_blank" class="btn btn-outline btn-sm" style="padding: 2px 8px; font-size: 11px;">
                                <x-icon name="eye" :size="13" class="me-1 inline" /> View / Download QR Code
                            </a>
                            <button type="button" class="btn btn-outline btn-sm" style="padding: 2px 8px; font-size: 11px;" onclick="navigator.clipboard.writeText('{{ $qrImageUrl }}'); alert('QR Code link copied!');">
                                <x-icon name="link" :size="13" class="me-1 inline" /> Copy QR Link
                            </button>
                        </div>
                    </div>

                    <p style="font-size: 0.775rem; color: var(--slate-600); margin-bottom: 0.75rem;">
                        Share online payment link with customer for Full (₹{{ number_format($booking->balance_amount, 2) }}) or 25% Advance (₹{{ number_format($advanceAmount, 0) }}):
                    </p>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div>
                            <label style="font-size: 0.725rem; font-weight: 700; color: var(--slate-600); display: block; margin-bottom: 2px;">💳 Full Payment Link (₹{{ number_format($booking->balance_amount, 2) }})</label>
                            <div style="display: flex; gap: 6px;">
                                <input type="text" class="form-control form-control-sm" value="{{ $fullPayUrl }}" id="adminFullPayUrl" readonly style="font-size: 0.75rem; background: #fff;">
                                <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText('{{ $fullPayUrl }}'); alert('Full Payment link copied to clipboard!');" title="Copy Full Link">
                                    📋
                                </button>
                            </div>
                        </div>
                        <div>
                            <label style="font-size: 0.725rem; font-weight: 700; color: var(--slate-600); display: block; margin-bottom: 2px;">25% Advance Link (₹{{ number_format($advanceAmount, 0) }})</label>
                            <div style="display: flex; gap: 6px;">
                                <input type="text" class="form-control form-control-sm" value="{{ $advancePayUrl }}" id="adminAdvancePayUrl" readonly style="font-size: 0.75rem; background: #fff;">
                                <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText('{{ $advancePayUrl }}'); alert('Advance Payment link copied to clipboard!');" title="Copy Advance Link">
                                    📋
                                </button>
                            </div>
                        </div>
                    </div>
                    @if($custPhone)
                        <a href="https://wa.me/{{ $custPhone }}?text={{ urlencode($paymentShareMsg) }}" target="_blank" class="btn btn-sm w-100" style="background: #25D366; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 6px; text-decoration: none;">
                            <x-icon name="send" size="14" /> Send Payment & UPI QR via WhatsApp
                        </a>
                    @endif
                </div>
            @endif

            <!-- Record Direct Payment Form -->
            @if($booking->balance_amount > 0)
                <div>
                    <h4 style="font-size: 0.9rem; font-weight: 800; color: var(--dark-900); margin-bottom: 0.75rem;">
                        <x-icon name="credit-card" size="16" style="margin-right: 6px;" /> Record Payment
                    </h4>
                    <form action="{{ route('admin.bookings.payment', $booking->id) }}" method="POST">
                        @csrf
                        <div class="form-group mb-2">
                            <label class="form-label" style="font-size: 0.775rem;">Amount to Receive (₹)</label>
                            <input type="number" step="0.01" min="1" max="{{ $booking->balance_amount }}" name="amount" class="form-control form-control-sm" value="{{ $booking->balance_amount }}" required>
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label" style="font-size: 0.775rem;">Payment Mode</label>
                            <select name="payment_method" class="form-select form-select-sm" required>
                                <option value="Cash">Cash to Driver</option>
                                <option value="UPI / QR">UPI (PhonePe / GPay / Paytm)</option>
                                <option value="Card">Card</option>
                                <option value="Net Banking">Net Banking</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="form-label" style="font-size: 0.775rem;">Reference / UTR #</label>
                            <input type="text" name="transaction_id" class="form-control form-control-sm" placeholder="Optional txn ID">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100" style="background: #059669; color: #fff;">
                            Record Payment
                        </button>
                    </form>
                </div>
            @endif

            <!-- Process Refund Form (if paid > 0) -->
            @if($booking->paid_amount > 0)
                <div class="mt-3 pt-3" style="border-top: 1px dashed var(--slate-200);">
                    <h4 style="font-size: 0.9rem; font-weight: 800; color: #DC2626; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 6px;">
                        <x-icon name="rotate-ccw" :size="14" /> Process Refund
                    </h4>
                    <form action="{{ route('admin.payments.refund', $booking->id) }}" method="POST" onsubmit="return confirm('Process refund of this amount to customer?');">
                        @csrf
                        <div class="form-group mb-2">
                            <label class="form-label" style="font-size: 0.775rem;">Refund Amount (Max ₹{{ number_format($booking->paid_amount, 2) }})</label>
                            <input type="number" step="0.01" min="1" max="{{ $booking->paid_amount }}" name="amount" class="form-control form-control-sm" placeholder="Amount to refund" required>
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label" style="font-size: 0.775rem;">Reason for Refund</label>
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Trip cancelled, excess paid" required>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm w-100" style="color: #DC2626; border-color: #F87171;">
                            Confirm Refund
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- WhatsApp Messaging Center (Section 12 & 14) -->
        @php
            $cleanPhone = preg_replace('/[^0-9]/', '', $booking->customer->phone ?? '');
            if (strlen($cleanPhone) === 10) {
                $cleanPhone = '91' . $cleanPhone;
            }

            $confirmMsg = "Namaste " . ($booking->customer->name ?? 'Customer') . ", your taxi booking with Vaishnavi Tours is CONFIRMED!\n\nBooking ID: #" . $booking->booking_id . "\nRoute: " . $booking->pickup_location . " to " . $booking->destination . "\nDate: " . ($booking->travel_date ? $booking->travel_date->format('d M Y') : '') . " at " . $booking->travel_time . "\nTotal Fare: ₹" . number_format($booking->total_amount, 2) . "\nAdvance Paid: ₹" . number_format($booking->paid_amount, 2) . "\nBalance: ₹" . number_format($booking->balance_amount, 2) . "\n\nHelpline: +91 92447 84443";

            $driverMsg = "Namaste " . ($booking->customer->name ?? 'Customer') . ", your chauffeur & vehicle details for booking #" . $booking->booking_id . ":\n\nVehicle: " . ($booking->vehicle ? $booking->vehicle->name . ' (' . $booking->vehicle->registration_number . ')' : 'Assigned') . "\nDriver: " . ($booking->driver->name ?? 'Assigned') . "\nDriver Mobile: " . ($booking->driver->mobile ?? 'Contact Dispatch') . "\n\nHave a safe journey!";

            $remindMsg = "Namaste " . ($booking->customer->name ?? 'Customer') . ", friendly reminder regarding your booking #" . $booking->booking_id . ".\n\nPending balance amount: ₹" . number_format($booking->balance_amount, 2) . ".\nKindly keep the payment ready. Thank you, Vaishnavi Tours!";

            $reviewMsg = "Namaste " . ($booking->customer->name ?? 'Customer') . ", thank you for traveling with Vaishnavi Tours!\n\nWe hope you had a pleasant trip. Please share your valuable experience with a 5-star Google Review:\nhttps://maps.google.com/?q=Vaishnavi+Tours+Bilaspur\n\nThank you!";
        @endphp
        <div class="card mb-4" style="border-top: 4px solid #25D366;">
            <div class="d-flex justify-between align-center mb-2">
                <h3 style="font-size: 1rem; font-weight: 800; color: #15803D; margin: 0; display: flex; align-items: center; gap: 6px;">
                    <x-icon name="message-square" :size="16" /> WhatsApp Dispatch Actions
                </h3>
                <span class="badge" style="background: #DCFCE7; color: #166534; font-size: 0.7rem;">Quick Send</span>
            </div>
            <p style="font-size: 0.78rem; color: var(--slate-500); margin-bottom: 0.75rem;">
                Send automated pre-filled WhatsApp notifications directly to <strong>{{ $cleanPhone ? '+' . $cleanPhone : 'Customer' }}</strong>.
            </p>

            <div class="d-flex flex-column gap-2">
                <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($confirmMsg) }}" target="_blank" class="btn btn-outline btn-sm d-flex align-center justify-between" style="border-color: #25D366; color: #166534; font-weight: 700; font-size: 0.8rem;">
                    <span style="display: flex; align-items: center; gap: 6px;"><x-icon name="send" :size="13" /> Send Booking Confirmation</span>
                    <span>&rarr;</span>
                </a>

                @if($booking->driver)
                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($driverMsg) }}" target="_blank" class="btn btn-outline btn-sm d-flex align-center justify-between" style="border-color: #3B82F6; color: #1D4ED8; font-weight: 700; font-size: 0.8rem;">
                        <span style="display: flex; align-items: center; gap: 6px;"><x-icon name="car" :size="13" /> Send Driver Details to Passenger</span>
                        <span>&rarr;</span>
                    </a>
                @endif

                @if($booking->driver && !empty($cleanDriverPhone))
                    <a href="https://wa.me/{{ $cleanDriverPhone }}?text={{ urlencode($dutySlipText) }}" target="_blank" class="btn btn-outline btn-sm d-flex align-center justify-between" style="border-color: #059669; color: #065F46; font-weight: 700; font-size: 0.8rem; background: #ECFDF5;">
                        <span style="display: flex; align-items: center; gap: 6px;"><x-icon name="message-circle" :size="13" /> 📲 Send Duty Slip to Driver ({{ $booking->driver->name }})</span>
                        <span>&rarr;</span>
                    </a>
                @endif

                @if($booking->balance_amount > 0)
                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($remindMsg) }}" target="_blank" class="btn btn-outline btn-sm d-flex align-center justify-between" style="border-color: #F59E0B; color: #B45309; font-weight: 700; font-size: 0.8rem;">
                        <span style="display: flex; align-items: center; gap: 6px;"><x-icon name="bell" :size="13" /> Send Payment Reminder (₹{{ number_format($booking->balance_amount) }})</span>
                        <span>&rarr;</span>
                    </a>
                @endif

                @if($booking->booking_status === 'Completed')
                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($reviewMsg) }}" target="_blank" class="btn btn-outline btn-sm d-flex align-center justify-between" style="border-color: #8B5CF6; color: #6D28D9; font-weight: 700; font-size: 0.8rem;">
                        <span style="display: flex; align-items: center; gap: 6px;"><x-icon name="star" :size="13" /> Request Google Review</span>
                        <span>&rarr;</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- Cancel Booking Action Card -->
        @if(!in_array($booking->booking_status, ['Completed', 'Cancelled']))
            <div class="card" style="border-top: 3px solid #dc2626;">
                <h4 style="font-size: 0.95rem; font-weight: 800; color: #dc2626; margin-bottom: 0.5rem;">
                    <x-icon name="circle-x" size="16" style="margin-right: 6px;" /> Cancel Booking
                </h4>
                <p style="font-size: 0.8rem; color: var(--slate-500); margin-bottom: 1rem;">
                    Cancelling releases any assigned vehicle & driver back to Available.
                </p>
                <form action="{{ route('admin.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                    @csrf
                    <div class="form-group mb-2">
                        <textarea name="cancellation_reason" class="form-control form-control-sm" rows="2" placeholder="Cancellation reason..." required>{{ $booking->cancellation_reason }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-danger btn-sm w-100">
                        Confirm Cancellation
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>

{{-- Mark as Dropped Confirmation Modal --}}
@if(! $booking->isCompleted() && ! $booking->isCancelled())
<div id="mark-dropped-modal"
    style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:1rem;">
    <div style="background:#fff;border-radius:12px;padding:24px;width:100%;max-width:480px;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2" style="border-bottom: 1px solid #E2E8F0;">
            <h5 style="font-weight:800;margin:0;color:#065F46;">Mark Customer Dropped - {{ $booking->booking_id }}</h5>
            <button type="button" onclick="document.getElementById('mark-dropped-modal').style.display='none'"
                style="background:none;border:none;font-size:1.2rem;cursor:pointer;">&times;</button>
        </div>
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;border-radius:8px;padding:0.85rem 1rem;margin-bottom:1rem;font-weight:700;">
            Has the customer been successfully dropped?
        </div>
        <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:0.75rem 1rem;margin-bottom:1rem;font-size:0.84rem;">
            <div>Total Booking Amount: <strong>₹{{ number_format($booking->total_amount, 2) }}</strong></div>
            <div>Amount Received: <strong style="color:#059669;">₹{{ number_format($booking->paid_amount, 2) }}</strong></div>
            <div>Outstanding Balance: <strong style="color:{{ $booking->balance_amount > 0 ? '#DC2626' : '#059669' }};">₹{{ number_format($booking->balance_amount, 2) }}</strong> ({{ $booking->payment_status }})</div>
        </div>
        <form method="POST" action="{{ route('admin.bookings.mark-dropped', $booking->id) }}">
            @csrf
            <div class="form-group mb-3">
                <label class="form-label fw-semibold">Actual Drop Date &amp; Time (IST)</label>
                <input type="datetime-local" name="dropped_at" class="form-control" value="{{ now('Asia/Kolkata')->format('Y-m-d\TH:i') }}">
            </div>
            <div class="form-group mb-3">
                <label class="form-label fw-semibold">Drop Remarks (Optional)</label>
                <input type="text" name="remarks" class="form-control" placeholder="e.g. Customer safely dropped at destination.">
            </div>
            <div class="d-flex justify-end gap-2">
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('mark-dropped-modal').style.display='none'">No, Cancel</button>
                <button type="submit" class="btn btn-success btn-sm">Yes, Confirm Drop &amp; Complete</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
function copyDriverDutySlip() {
    const el = document.getElementById('rawDriverDutySlip');
    if (!el) return;
    const text = el.value;
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(showToast).catch(() => fallbackCopy(text));
    } else {
        fallbackCopy(text);
    }
}
function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    try {
        document.execCommand('copy');
        showToast();
    } catch (e) {
        alert('Duty slip text:\n\n' + text);
    }
    document.body.removeChild(ta);
}
function showToast() {
    const toast = document.getElementById('duty_copy_toast');
    if (toast) {
        toast.style.display = 'block';
        setTimeout(() => { toast.style.display = 'none'; }, 3500);
    }
}
</script>
@endpush
@endsection
