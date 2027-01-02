@extends('layouts.admin')

@section('title', 'Website Settings')
@section('page-title', 'Website Settings')
@section('page-subtitle', 'Manage business details, store contacts, storefront defaults, orders, payments, and WhatsApp.')

@section('page-actions')
    <button type="submit" form="website-settings-form" class="btn btn-admin-primary">Save settings</button>
@endsection

@section('content')
    <div class="admin-settings-shell">
        <ul class="nav nav-tabs admin-settings-tabs" id="adminSettingsTabs" role="tablist" aria-label="Settings sections">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="business-tab" data-bs-toggle="tab" data-bs-target="#business-panel" type="button" role="tab" aria-controls="business-panel" aria-selected="true">Business</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="stores-tab" data-bs-toggle="tab" data-bs-target="#stores-panel" type="button" role="tab" aria-controls="stores-panel" aria-selected="false">Stores</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="storefront-tab" data-bs-toggle="tab" data-bs-target="#storefront-panel" type="button" role="tab" aria-controls="storefront-panel" aria-selected="false">Storefront</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="operations-tab" data-bs-toggle="tab" data-bs-target="#operations-panel" type="button" role="tab" aria-controls="operations-panel" aria-selected="false">Orders &amp; stock</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments-panel" type="button" role="tab" aria-controls="payments-panel" aria-selected="false">Payments</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="whatsapp-tab" data-bs-toggle="tab" data-bs-target="#whatsapp-panel" type="button" role="tab" aria-controls="whatsapp-panel" aria-selected="false">WhatsApp</button>
            </li>
        </ul>

        <div class="tab-content admin-settings-tab-content" id="adminSettingsTabContent">
            <form id="website-settings-form" method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
            <div class="tab-pane fade show active" id="business-panel" role="tabpanel" aria-labelledby="business-tab" tabindex="0">
                <div class="row g-4">
                    <div class="col-12 col-xl-10 col-xxl-9">
                        <section class="admin-card card mb-4">
                                            <div class="card-body p-4">
                                                <h2 class="h5 fw-bold mb-1">Business and storefront identity</h2>
                                                <p class="small text-admin-muted mb-4">Public-facing business details. Secrets and provider credentials are never stored here.</p>

                                                <div class="row g-3">
                                                    <div class="col-12">
                                                        <label for="logo" class="form-label fw-semibold">Website logo</label>
                                                        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                                                            @if ($websiteSetting->logo_path)
                                                                <img src="{{ Storage::disk('public')->url($websiteSetting->logo_path) }}" alt="Current website logo" class="border rounded bg-white p-2" style="width: 7rem; height: 5rem; object-fit: contain;">
                                                            @endif
                                                            <div class="flex-grow-1">
                                                                <input type="file" id="logo" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                                                                @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                <div class="form-text">JPG, PNG, or WebP up to 2 MB. Used in the Admin header, storefront header, and website metadata.</div>
                                                                @if ($websiteSetting->logo_path)
                                                                    <div class="form-check mt-2">
                                                                        <input type="hidden" name="remove_logo" value="0">
                                                                        <input type="checkbox" id="remove_logo" name="remove_logo" value="1" class="form-check-input" @checked(old('remove_logo'))>
                                                                        <label for="remove_logo" class="form-check-label">Remove the current logo</label>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <label for="business_name" class="form-label fw-semibold">Business name</label>
                                                        <input type="text" id="business_name" name="business_name" value="{{ old('business_name', $websiteSetting->business_name) }}" class="form-control @error('business_name') is-invalid @enderror" maxlength="255" required>
                                                        @error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <label for="legal_name" class="form-label fw-semibold">Legal name</label>
                                                        <input type="text" id="legal_name" name="legal_name" value="{{ old('legal_name', $websiteSetting->legal_name) }}" class="form-control @error('legal_name') is-invalid @enderror" maxlength="255">
                                                        @error('legal_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <label for="contact_email" class="form-label fw-semibold">Public contact email</label>
                                                        <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $websiteSetting->contact_email) }}" class="form-control @error('contact_email') is-invalid @enderror" maxlength="255">
                                                        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <label for="contact_phone" class="form-label fw-semibold">Public contact phone</label>
                                                        <input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $websiteSetting->contact_phone) }}" class="form-control @error('contact_phone') is-invalid @enderror" maxlength="30">
                                                        @error('contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12">
                                                        <label for="website_url" class="form-label fw-semibold">Canonical website URL</label>
                                                        <input type="url" id="website_url" name="website_url" value="{{ old('website_url', $websiteSetting->website_url) }}" class="form-control @error('website_url') is-invalid @enderror" maxlength="255" placeholder="https://example.com">
                                                        @error('website_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12">
                                                        <label for="address_line_1" class="form-label fw-semibold">Business address</label>
                                                        <input type="text" id="address_line_1" name="address_line_1" value="{{ old('address_line_1', $websiteSetting->address_line_1) }}" class="form-control @error('address_line_1') is-invalid @enderror" maxlength="255">
                                                        @error('address_line_1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12">
                                                        <label for="address_line_2" class="form-label fw-semibold">Address line 2</label>
                                                        <input type="text" id="address_line_2" name="address_line_2" value="{{ old('address_line_2', $websiteSetting->address_line_2) }}" class="form-control @error('address_line_2') is-invalid @enderror" maxlength="255">
                                                        @error('address_line_2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-3">
                                                        <label for="city" class="form-label fw-semibold">City</label>
                                                        <input type="text" id="city" name="city" value="{{ old('city', $websiteSetting->city) }}" class="form-control @error('city') is-invalid @enderror" maxlength="120">
                                                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-3">
                                                        <label for="state" class="form-label fw-semibold">State</label>
                                                        <input type="text" id="state" name="state" value="{{ old('state', $websiteSetting->state) }}" class="form-control @error('state') is-invalid @enderror" maxlength="120">
                                                        @error('state')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-3">
                                                        <label for="postal_code" class="form-label fw-semibold">Postal code</label>
                                                        <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code', $websiteSetting->postal_code) }}" class="form-control @error('postal_code') is-invalid @enderror" maxlength="20">
                                                        @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-3">
                                                        <label for="country" class="form-label fw-semibold">Country</label>
                                                        <input type="text" id="country" name="country" value="India" class="form-control @error('country') is-invalid @enderror" readonly required>
                                                        @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </section>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="stores-panel" role="tabpanel" aria-labelledby="stores-tab" tabindex="0">
                <div class="row g-4">
                    <div class="col-12 col-xl-10 col-xxl-9">
                        <section class="admin-card card mb-4">
                                            <div class="card-body p-4">
                                                <h2 class="h5 fw-bold mb-1">Store contacts and receipts</h2>
                                                <p class="small text-admin-muted mb-4">Store codes and the two-store structure remain protected.</p>

                                                <div class="d-grid gap-4">
                                                    @foreach ($stores as $index => $store)
                                                        <fieldset class="border rounded p-3 p-md-4">
                                                            <legend class="float-none w-auto px-2 h6 fw-bold">{{ $store->code === App\Models\Store::STORE_ONE_CODE ? 'Store 1' : 'Store 2' }}</legend>
                                                            <input type="hidden" name="stores[{{ $index }}][id]" value="{{ $store->id }}">

                                                            <div class="row g-3">
                                                                <div class="col-12 col-md-4">
                                                                    <label for="store_{{ $index }}_name" class="form-label fw-semibold">Display name</label>
                                                                    <input type="text" id="store_{{ $index }}_name" name="stores[{{ $index }}][name]" value="{{ old('stores.'.$index.'.name', $store->name) }}" class="form-control @error('stores.'.$index.'.name') is-invalid @enderror" maxlength="255" required>
                                                                    @error('stores.'.$index.'.name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-4">
                                                                    <label for="store_{{ $index }}_email" class="form-label fw-semibold">Email</label>
                                                                    <input type="email" id="store_{{ $index }}_email" name="stores[{{ $index }}][email]" value="{{ old('stores.'.$index.'.email', $store->email) }}" class="form-control @error('stores.'.$index.'.email') is-invalid @enderror" maxlength="255">
                                                                    @error('stores.'.$index.'.email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-4">
                                                                    <label for="store_{{ $index }}_phone" class="form-label fw-semibold">Phone</label>
                                                                    <input type="text" id="store_{{ $index }}_phone" name="stores[{{ $index }}][phone]" value="{{ old('stores.'.$index.'.phone', $store->phone) }}" class="form-control @error('stores.'.$index.'.phone') is-invalid @enderror" maxlength="30">
                                                                    @error('stores.'.$index.'.phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-6">
                                                                    <label for="store_{{ $index }}_address_1" class="form-label fw-semibold">Address</label>
                                                                    <input type="text" id="store_{{ $index }}_address_1" name="stores[{{ $index }}][address_line_1]" value="{{ old('stores.'.$index.'.address_line_1', $store->address_line_1) }}" class="form-control @error('stores.'.$index.'.address_line_1') is-invalid @enderror" maxlength="255">
                                                                    @error('stores.'.$index.'.address_line_1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-6">
                                                                    <label for="store_{{ $index }}_address_2" class="form-label fw-semibold">Address line 2</label>
                                                                    <input type="text" id="store_{{ $index }}_address_2" name="stores[{{ $index }}][address_line_2]" value="{{ old('stores.'.$index.'.address_line_2', $store->address_line_2) }}" class="form-control @error('stores.'.$index.'.address_line_2') is-invalid @enderror" maxlength="255">
                                                                    @error('stores.'.$index.'.address_line_2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-4">
                                                                    <label for="store_{{ $index }}_city" class="form-label fw-semibold">City</label>
                                                                    <input type="text" id="store_{{ $index }}_city" name="stores[{{ $index }}][city]" value="{{ old('stores.'.$index.'.city', $store->city) }}" class="form-control @error('stores.'.$index.'.city') is-invalid @enderror" maxlength="120">
                                                                    @error('stores.'.$index.'.city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-4">
                                                                    <label for="store_{{ $index }}_state" class="form-label fw-semibold">State</label>
                                                                    <input type="text" id="store_{{ $index }}_state" name="stores[{{ $index }}][state]" value="{{ old('stores.'.$index.'.state', $store->state) }}" class="form-control @error('stores.'.$index.'.state') is-invalid @enderror" maxlength="120">
                                                                    @error('stores.'.$index.'.state')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-4">
                                                                    <label for="store_{{ $index }}_postal" class="form-label fw-semibold">Postal code</label>
                                                                    <input type="text" id="store_{{ $index }}_postal" name="stores[{{ $index }}][postal_code]" value="{{ old('stores.'.$index.'.postal_code', $store->postal_code) }}" class="form-control @error('stores.'.$index.'.postal_code') is-invalid @enderror" maxlength="20">
                                                                    @error('stores.'.$index.'.postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-6">
                                                                    <label for="store_{{ $index }}_receipt_header" class="form-label fw-semibold">Receipt header</label>
                                                                    <textarea id="store_{{ $index }}_receipt_header" name="stores[{{ $index }}][receipt_header]" rows="3" class="form-control @error('stores.'.$index.'.receipt_header') is-invalid @enderror" maxlength="500">{{ old('stores.'.$index.'.receipt_header', $store->receipt_header) }}</textarea>
                                                                    @error('stores.'.$index.'.receipt_header')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                                <div class="col-12 col-md-6">
                                                                    <label for="store_{{ $index }}_receipt_footer" class="form-label fw-semibold">Receipt footer</label>
                                                                    <textarea id="store_{{ $index }}_receipt_footer" name="stores[{{ $index }}][receipt_footer]" rows="3" class="form-control @error('stores.'.$index.'.receipt_footer') is-invalid @enderror" maxlength="500">{{ old('stores.'.$index.'.receipt_footer', $store->receipt_footer) }}</textarea>
                                                                    @error('stores.'.$index.'.receipt_footer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                </div>
                                                            </div>
                                                        </fieldset>
                                                    @endforeach
                                                </div>
                                                @error('stores')<div class="text-danger small mt-3">{{ $message }}</div>@enderror
                                            </div>
                                        </section>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="storefront-panel" role="tabpanel" aria-labelledby="storefront-tab" tabindex="0">
                <div class="row g-4">
                    <div class="col-12 col-xl-10 col-xxl-9">
                        <section class="admin-card card">
                                            <div class="card-body p-4">
                                                <h2 class="h5 fw-bold mb-1">Storefront metadata</h2>
                                                <p class="small text-admin-muted mb-4">Safe defaults for the future public storefront.</p>
                                                <div class="mb-3">
                                                    <label for="meta_title" class="form-label fw-semibold">Default page title</label>
                                                    <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $websiteSetting->meta_title) }}" class="form-control @error('meta_title') is-invalid @enderror" maxlength="255">
                                                    @error('meta_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div>
                                                    <label for="meta_description" class="form-label fw-semibold">Default meta description</label>
                                                    <textarea id="meta_description" name="meta_description" rows="3" class="form-control @error('meta_description') is-invalid @enderror" maxlength="320">{{ old('meta_description', $websiteSetting->meta_description) }}</textarea>
                                                    @error('meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                        </section>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="operations-panel" role="tabpanel" aria-labelledby="operations-tab" tabindex="0">
                <div class="row g-4">
                    <div class="col-12 col-xl-10 col-xxl-9">
                        <section class="admin-card card mb-4">
                                            <div class="card-body p-4">
                                                <h2 class="h5 fw-bold mb-3">Display and stock defaults</h2>
                                                <div class="mb-3">
                                                    <label for="currency" class="form-label fw-semibold">Currency</label>
                                                    <select id="currency" name="currency" class="form-select @error('currency') is-invalid @enderror" required>
                                                        <option value="INR" @selected(old('currency', $websiteSetting->currency) === 'INR')>INR — Indian Rupee</option>
                                                    </select>
                                                    @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label for="timezone" class="form-label fw-semibold">Display timezone</label>
                                                    <select id="timezone" name="timezone" class="form-select @error('timezone') is-invalid @enderror" required>
                                                        <option value="Asia/Kolkata">India — Asia/Kolkata</option>
                                                    </select>
                                                    @error('timezone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label for="date_format" class="form-label fw-semibold">Date format</label>
                                                    <select id="date_format" name="date_format" class="form-select @error('date_format') is-invalid @enderror" required>
                                                        <option value="d M Y" @selected(old('date_format', $websiteSetting->date_format) === 'd M Y')>07 Dec 2026</option>
                                                        <option value="d/m/Y" @selected(old('date_format', $websiteSetting->date_format) === 'd/m/Y')>07/12/2026</option>
                                                    </select>
                                                    @error('date_format')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div>
                                                    <label for="default_low_stock_threshold" class="form-label fw-semibold">Default low-stock threshold</label>
                                                    <input type="number" id="default_low_stock_threshold" name="default_low_stock_threshold" value="{{ old('default_low_stock_threshold', $websiteSetting->default_low_stock_threshold) }}" class="form-control @error('default_low_stock_threshold') is-invalid @enderror" min="0" max="1000000" required>
                                                    @error('default_low_stock_threshold')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    <div class="form-text">Used as the default for future variant/store inventory records.</div>
                                                </div>
                                            </div>
                                        </section>

                        <section class="admin-card card mb-4">
                                            <div class="card-body p-4">
                                                <h2 class="h5 fw-bold mb-1">Tax and order behavior</h2>
                                                <p class="small text-admin-muted mb-4">Approved first-release behavior. GST rates and invoice breakup remain pending tax-rule approval.</p>

                                                <input type="hidden" name="prices_include_gst" value="1">
                                                <input type="hidden" name="default_order_status" value="pending">
                                                <input type="hidden" name="reserve_stock_on_order" value="1">
                                                <input type="hidden" name="deduct_stock_on_fulfilment" value="1">
                                                <input type="hidden" name="release_stock_on_cancellation" value="1">

                                                <div class="d-grid gap-3">
                                                    <div class="border rounded p-3">
                                                        <div class="d-flex align-items-center justify-content-between gap-3">
                                                            <strong>Product prices include GST</strong>
                                                            <span class="badge text-bg-success">Approved</span>
                                                        </div>
                                                        <p class="small text-admin-muted mb-0 mt-2">The displayed product price is the customer total before shipping or discounts. GST is not added again at checkout.</p>
                                                    </div>
                                                    <div class="border rounded p-3">
                                                        <div class="d-flex align-items-center justify-content-between gap-3">
                                                            <strong>Pending order with stock reservation</strong>
                                                            <span class="badge text-bg-success">Approved</span>
                                                        </div>
                                                        <ol class="small text-admin-muted mb-0 mt-2 ps-3">
                                                            <li>New orders start as Pending and reserve stock.</li>
                                                            <li>Reserved stock is deducted from on-hand quantity on fulfilment.</li>
                                                            <li>Cancelling the order releases its reservation.</li>
                                                        </ol>
                                                    </div>
                                                </div>
                                            </div>
                                        </section>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="payments-panel" role="tabpanel" aria-labelledby="payments-tab" tabindex="0">
                <div class="row g-4">
                    <div class="col-12 col-xl-10 col-xxl-9">
                        <section class="admin-card card mb-4">
                                            <div class="card-body p-4">
                                                <h2 class="h5 fw-bold mb-3">Payment gateway</h2>
                                                <div class="border rounded p-3 mb-4">
                                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                                        <strong>{{ $paymentGateway['provider'] }} checkout</strong>
                                                        <span class="badge {{ $paymentGateway['credentialsConfigured'] ? 'text-bg-success' : 'text-bg-warning' }}">
                                                            {{ $paymentGateway['credentialsConfigured'] ? 'Configured' : 'Needs API keys' }}
                                                        </span>
                                                    </div>
                                                    <dl class="row small mb-0 mt-3">
                                                        <dt class="col-sm-5">Account mode</dt>
                                                        <dd class="col-sm-7">{{ $paymentGateway['mode'] }}</dd>
                                                        <dt class="col-sm-5">Webhook signing secret</dt>
                                                        <dd class="col-sm-7">{{ $paymentGateway['webhookConfigured'] ? 'Configured' : 'Not configured' }}</dd>
                                                    </dl>
                                                    <p class="small text-admin-muted mb-0 mt-2">Razorpay keys are read from environment configuration. Secret values are not shown or stored in website settings.</p>
                                                </div>

                                                <h2 class="h5 fw-bold mb-3">Pending configuration decisions</h2>
                                                @foreach (['Shipping provider', 'GST rate, breakup, and rounding rules', 'Order fulfilment-store allocation', 'Transactional email provider', 'Label and receipt hardware'] as $pendingSetting)
                                                    <div class="d-flex align-items-center justify-content-between gap-3 py-2 border-bottom">
                                                        <span class="small">{{ $pendingSetting }}</span>
                                                        <span class="badge text-bg-warning">Pending approval</span>
                                                    </div>
                                                @endforeach
                                                <p class="small text-admin-muted mt-3 mb-0">Provider secrets belong in environment configuration or an approved secret manager after selection.</p>
                                            </div>
                                        </section>

                        <div class="alert alert-info" role="note">
                                            Every settings update is recorded in the protected audit log with safe before/after values.
                                        </div>
                    </div>
                </div>
            </div>
            </form>

            <div class="tab-pane fade" id="whatsapp-panel" role="tabpanel" aria-labelledby="whatsapp-tab" tabindex="0">
                <div class="row g-4">
                    <div class="col-12 col-xl-10 col-xxl-9">
                        <section class="admin-card card" aria-labelledby="whatsapp-settings-heading">
                                                                <div class="card-body p-4">
                                                                    <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3 mb-3">
                                                                        <div>
                                                                            <h2 id="whatsapp-settings-heading" class="h5 fw-bold mb-1">WhatsApp notifications</h2>
                                                                            <p class="small text-admin-muted mb-0">Connect the WhatsApp session used for order status updates.</p>
                                                                        </div>
                                                                        <span class="badge {{ $whatsApp['connected'] ? 'text-bg-success' : ($whatsApp['available'] ? 'text-bg-warning' : 'text-bg-secondary') }}">
                                                                            {{ $whatsApp['status_label'] }}
                                                                        </span>
                                                                    </div>

                                                                    @if ($whatsApp['message'])
                                                                        <div class="alert {{ $whatsApp['configured'] ? 'alert-warning' : 'alert-info' }}" role="status">
                                                                            {{ $whatsApp['message'] }}
                                                                        </div>
                                                                    @endif

                                                                    @if ($whatsApp['connected'])
                                                                        <dl class="row small mb-3">
                                                                            @if ($whatsApp['push_name'])
                                                                                <dt class="col-sm-4">WhatsApp name</dt>
                                                                                <dd class="col-sm-8">{{ $whatsApp['push_name'] }}</dd>
                                                                            @endif
                                                                            @if ($whatsApp['phone'])
                                                                                <dt class="col-sm-4">Connected number</dt>
                                                                                <dd class="col-sm-8">{{ $whatsApp['phone'] }}</dd>
                                                                            @endif
                                                                            <dt class="col-sm-4">Connection engine</dt>
                                                                            <dd class="col-sm-8">{{ $whatsApp['engine_loaded'] ? 'Ready' : 'Starting' }}</dd>
                                                                        </dl>
                                                                    @elseif ($whatsApp['qr_code'])
                                                                        <div class="border rounded p-3 mb-3 text-center">
                                                                            <p class="fw-semibold mb-2">Scan this QR code in WhatsApp → Linked devices</p>
                                                                            <img src="{{ $whatsApp['qr_code'] }}" alt="WhatsApp session pairing QR code" width="260" height="260" style="max-width: 100%; height: auto;">
                                                                            <p class="small text-admin-muted mb-0 mt-2">The QR code expires. Refresh the status if it stops working.</p>
                                                                        </div>
                                                                    @elseif ($whatsApp['available'] && $whatsApp['status'] !== 'ready')
                                                                        <p class="small text-admin-muted">If the session is waiting for pairing, refresh this page in a few seconds to load its QR code.</p>
                                                                    @endif

                                                                    @if ($whatsApp['last_error'])
                                                                        <div class="alert alert-warning small" role="status">{{ $whatsApp['last_error'] }}</div>
                                                                    @endif

                                                                    <div class="d-flex flex-wrap gap-2">
                                                                        @if (! $whatsApp['connected'])
                                                                            <form method="POST" action="{{ route('admin.settings.whatsapp.connect') }}">
                                                                                @csrf
                                                                                <button type="submit" class="btn btn-admin-primary">Connect WhatsApp</button>
                                                                                <div class="form-check mt-2">
                                                                                    <input type="checkbox" class="form-check-input" id="whatsapp_relink" name="relink" value="1">
                                                                                    <label class="form-check-label small" for="whatsapp_relink">Start fresh QR pairing if credentials are unavailable on this node</label>
                                                                                </div>
                                                                            </form>
                                                                        @endif
                                                                        <a href="{{ route('admin.settings.edit') }}" class="btn btn-outline-secondary align-self-start">Refresh status</a>
                                                                    </div>
                                                                </div>
                                                            </section>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
