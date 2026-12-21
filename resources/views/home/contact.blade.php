{{--
  "Contact us": contact details and the existing contact form (POST /api/v1/contact, validation in
  StoreContactUsRequest, Turnstile when enabled). Field ids, .form-control, the #{field}-error spans
  and #submitBtn / #btnText / #btnSpinner are what the script in index.blade.php uses.
  Email and phone stay left-to-right on /ar.
--}}
@php
  $phone = (string) config('app.gymivida_phone');
  $phoneHref = preg_replace('/[^\d+]/', '', $phone);
  // +201027885933 → +20 102 788 5933 (Egyptian mobile); anything else is shown as configured.
  $phoneShown = preg_match('/^\+20(\d{3})(\d{3})(\d{4})$/', $phoneHref, $m) ? "+20 {$m[1]} {$m[2]} {$m[3]}" : $phone;
  $email = (string) config('app.gymivida_email');
  $address = __('common.footer_address_line1').($currentLocale === 'ar' ? '، ' : ', ').__('common.footer_address_line2');
@endphp
<section id="contact" class="hp-section hp-section--dark" aria-labelledby="hp-contact-title">
  <div class="hp-wrap hp-split hp-split--top hp-split--between">
    <div class="hp-contact__info">
      <h2 id="hp-contact-title" class="hp-h2 hp-h2--large">{{ __('homepage.contact.title') }}</h2>
      <p class="hp-lead">{{ __('homepage.contact.text') }}</p>
      <dl class="hp-contact__list">
        @if($email !== '')
          <div><dt>{{ __('homepage.contact.email') }}</dt><dd><a href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a></dd></div>
        @endif
        @if($phone !== '')
          <div><dt>{{ __('homepage.contact.phone') }}</dt><dd><a href="tel:{{ $phoneHref }}" dir="ltr">{{ $phoneShown }}</a></dd></div>
        @endif
        <div><dt>{{ __('homepage.contact.office') }}</dt><dd>{{ $address }}</dd></div>
      </dl>
    </div>

    <form id="contactForm" class="hp-form" aria-labelledby="hp-form-title">
      @csrf
      <h3 id="hp-form-title" class="hp-form__title">{{ __('homepage.contact.form_title') }}</h3>

      <div class="hp-form__field">
        <label for="name">{{ __('homepage.contact.full_name') }} <span aria-hidden="true">*</span></label>
        <input type="text" name="name" id="name" class="form-control" required autocomplete="name" aria-describedby="name-error">
        <span class="error-text" id="name-error"></span>
      </div>
      <div class="hp-form__field">
        <label for="email">{{ __('homepage.contact.email_address') }} <span aria-hidden="true">*</span></label>
        <input type="email" name="email" id="email" class="form-control" required autocomplete="email" dir="ltr" aria-describedby="email-error">
        <span class="error-text" id="email-error"></span>
      </div>
      <div class="hp-form__field">
        <label for="phone">{{ __('homepage.contact.phone_number') }}</label>
        <input type="tel" name="phone" id="phone" class="form-control" autocomplete="tel" inputmode="tel" dir="ltr" maxlength="20" aria-describedby="phone-error">
        <span class="error-text" id="phone-error"></span>
      </div>
      <div class="hp-form__field">
        <label for="subject">{{ __('homepage.contact.subject') }}</label>
        <input type="text" name="subject" id="subject" class="form-control" aria-describedby="subject-error">
        <span class="error-text" id="subject-error"></span>
      </div>
      <div class="hp-form__field hp-form__field--wide">
        <label for="message">{{ __('homepage.contact.message') }} <span aria-hidden="true">*</span></label>
        <textarea name="message" id="message" class="form-control" rows="5" required aria-describedby="message-error"></textarea>
        <span class="error-text" id="message-error"></span>
      </div>

      @if(\App\Rules\Turnstile::enabled())
        <div class="hp-form__field hp-form__field--wide contact-turnstile">
          <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-language="{{ $currentLocale }}" data-theme="light" data-size="flexible" data-action="contact"></div>
          <span class="error-text" id="cf-turnstile-response-error"></span>
        </div>
        @push('scripts')
          <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
      @endif

      <div class="hp-form__footer">
        <p class="hp-form__privacy form-privacy-notice">{!! __('homepage.contact.privacy', ['privacy' => '<a href="'.e(route('privacy', ['locale' => $currentLocale])).'">'.e(__('legal.privacy_link')).'</a>']) !!}</p>
        <button type="submit" class="hp-btn hp-btn--primary" id="submitBtn">
          <span id="btnText">{{ __('homepage.contact.send') }}</span>
          <span class="spinner-border spinner-border-sm d-none" id="btnSpinner" aria-hidden="true"></span>
        </button>
      </div>
    </form>
  </div>
</section>
