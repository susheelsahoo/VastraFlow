<header class="pos-header">
    <div class="container-fluid px-3 px-lg-4">
        <div class="d-flex align-items-center justify-content-between gap-3 py-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('pos.preview') }}" class="pos-brand text-decoration-none">
                    <span class="pos-brand-mark" aria-hidden="true">GB</span>
                    <span>
                        <strong class="d-block lh-sm">Gurniwaz Boutique POS</strong>
                        <small class="d-none d-sm-block">Fast counter checkout</small>
                    </span>
                </a>

                <span class="pos-divider d-none d-lg-block" aria-hidden="true"></span>

                <div class="d-none d-lg-flex align-items-center gap-2">
                    <span class="pos-status-dot" aria-hidden="true"></span>
                    <span class="small fw-semibold">{{ $storeLabel }}</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <div class="pos-clock d-none d-md-block text-end">
                    <strong class="d-block" data-pos-clock>--:--</strong>
                    <small>Thursday, 10 December</small>
                </div>
                <button type="button" class="btn pos-header-action" data-preview-action="Recent sales are not connected in preview mode.">
                    <span aria-hidden="true">↺</span>
                    <span class="d-none d-sm-inline">Recent sales</span>
                </button>
                <div class="pos-cashier">
                    <span class="pos-cashier-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($staffUser->name, 0, 1)) }}</span>
                    <span class="d-none d-sm-block">
                        <strong class="d-block lh-sm">{{ $staffUser->name }}</strong>
                        <small>{{ $staffUser->role->label() }}</small>
                    </span>
                </div>
                <form method="POST" action="{{ route('pos.logout') }}">
                    @csrf
                    <button type="submit" class="btn pos-header-action" aria-label="Sign out of POS">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</header>
