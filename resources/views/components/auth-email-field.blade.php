<div data-email-domain="@gmail.com">
    <x-form-field
        name="email"
        label="Email"
        type="email"
        placeholder="ban@gmail.com"
        autocomplete="email"
        hint="Dùng địa chỉ kết thúc bằng @gmail.com."
        :required="true"
    />

    <p id="email_domain_error" class="text-danger small mb-3" role="alert" data-email-domain-error hidden>
        {{ __('khoa_auth.email.gmail_required', [], 'vi') }}
    </p>
</div>
