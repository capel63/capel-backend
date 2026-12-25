<footer class="footer mt-auto" style="position:static">
    <div class="app-footer-card d-flex align-items-center justify-content-center text-center flex-wrap" style="background-color:#ffffff;border:1px solid #e7e7e8;box-shadow:0 2px 6px 0 rgba(67, 89, 102, 0.06);border-radius:8px;color:#64748b">
        <span>© {{ now('Asia/Kolkata')->year }} <strong class="fw-semibold text-heading" style="color:#1e293b">Capel</strong>{{ __('. All Rights Reserved') }}</span>
        <span class="mx-3 d-none d-sm-inline" style="color:#cbd5e1;font-weight:300">|</span>
        <span class="d-block d-sm-inline mt-1 mt-sm-0">{{ __('Developed by') }} <strong class="fw-semibold" style="color:#2563EB;letter-spacing:0.2px">Capel Infosys</strong></span>
        <span class="mx-3 d-none d-sm-inline" style="color:#cbd5e1;font-weight:300">|</span>
        <div class="d-inline-flex align-items-center gap-2 mt-1 mt-sm-0" style="font-size:13px">
            <a href="/privacy-policy" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none hover-primary">{{ __('Privacy Policy') }}</a>
            <span style="color:#cbd5e1">•</span>
            <a href="/terms-and-conditions" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none hover-primary">{{ __('Terms & Conditions') }}</a>
        </div>
    </div>
</footer>
