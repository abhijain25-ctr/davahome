@extends('layouts.app')

@section('title', 'Checkout — DavaHome Online Pharmacy')

@section('content')
<div class="container py-4">
    <h4 class="fw-bold text-dark mb-4"><i class="bi bi-credit-card-2-front text-emerald-600 me-2"></i>Checkout & Fulfillment Choice</h4>

    <form method="POST" action="{{ route('storefront.checkout.place-order') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <!-- Delivery / Recipient Info -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="bi bi-geo-alt text-danger me-2"></i>Delivery Address & Recipient</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="recipient_name" class="form-control" value="{{ $customer->name }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Mobile Number</label>
                                <input type="text" name="phone" class="form-control" value="{{ $customer->phone }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Address Line</label>
                                <textarea name="address_line" class="form-control" rows="2" required>{{ $customer->address ?: 'Flat / Street Address' }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">City</label>
                                <input type="text" name="city" class="form-control" value="{{ $customer->city ?: 'Udaipur' }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Pincode</label>
                                <input type="text" name="pincode" class="form-control" value="313001" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fulfillment Mode Choice -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="bi bi-truck text-emerald-600 me-2"></i>Choose Fulfillment Mode</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="form-check card p-3 h-100 border">
                                    <input class="form-check-input" type="radio" name="fulfillment_type" id="modeDelivery" value="HOME_DELIVERY" checked>
                                    <label class="form-check-label fw-bold d-block" for="modeDelivery">
                                        <i class="bi bi-house-door text-emerald-600 d-block display-6 my-1"></i>
                                        Home Delivery
                                        <span class="d-block extra-small text-muted fw-normal mt-1">Delivered by outlet rider</span>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check card p-3 h-100 border">
                                    <input class="form-check-input" type="radio" name="fulfillment_type" id="modePickup" value="PICKUP">
                                    <label class="form-check-label fw-bold d-block" for="modePickup">
                                        <i class="bi bi-shop text-primary d-block display-6 my-1"></i>
                                        Store Pickup
                                        <span class="d-block extra-small text-muted fw-normal mt-1">Collect from nearest counter</span>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check card p-3 h-100 border">
                                    <input class="form-check-input" type="radio" name="fulfillment_type" id="modeSchedule" value="SCHEDULED">
                                    <label class="form-check-label fw-bold d-block" for="modeSchedule">
                                        <i class="bi bi-calendar-event text-purple-600 d-block display-6 my-1"></i>
                                        Schedule Order
                                        <span class="d-block extra-small text-muted fw-normal mt-1">Select date & time slot</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Prescription Upload if required -->
                @if($cart['has_rx_item'])
                <div class="card border-0 shadow-sm mb-4 border-start border-4 border-warning">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0 text-warning-emphasis"><i class="bi bi-file-earmark-medical me-2"></i>Upload Doctor's Prescription</h6>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">One or more items in your cart require a valid prescription. Our pharmacist will review it before dispatch.</p>
                        <input type="file" name="prescription_file" class="form-control" accept="image/*,.pdf" required>
                    </div>
                </div>
                @endif
            </div>

            <!-- Payment & Order Summary -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">Payment Method</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_mode" id="payCod" value="COD" checked>
                            <label class="form-check-label fw-bold" for="payCod">
                                Cash / UPI on Delivery (COD)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_mode" id="payOnline" value="ONLINE">
                            <label class="form-check-label fw-bold" for="payOnline">
                                Online Payment / Prepaid
                            </label>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0">Total Payable Amount</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span>₹{{ number_format($cart['subtotal'], 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">GST Tax</span>
                            <span>₹{{ number_format($cart['tax_amount'], 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Delivery Charge</span>
                            <span>₹{{ number_format($cart['delivery_charge'], 2) }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fs-4 fw-bold text-emerald-700 mb-4">
                            <span>Total</span>
                            <span>₹{{ number_format($cart['total_amount'], 2) }}</span>
                        </div>

                        <button type="submit" class="btn btn-emerald w-100 text-white fw-bold py-2 shadow-sm" style="background-color: #059669;">
                            <i class="bi bi-check-circle me-1"></i>Confirm & Place Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
