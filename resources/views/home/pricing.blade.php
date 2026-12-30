{{--
  Home page pricing: billing switch + one comparison table (price, billing, every feature, sign-up buttons).
  Same data as /pricing (resources/views/partials/pricing.blade.php): $products, $comparisonFeatures
  (ProductService::getComparisonFeatures, same rows and order), $averageDiscount. Same behaviour hooks,
  so partials/pricing-scripts.blade.php drives it unchanged:
    #billingToggle [data-billing] buttons with aria-pressed, .js-price-amount / .js-billing-line with
    data-monthly / data-yearly, .js-get-started[data-plan-slug] sign-up links (billing= swapped),
    and in upgrade mode (?upgrade_token=) .upgrade-mode-bar, .js-upgrade-expired, .js-upgrade-plan-btn.
  Yearly is the default: the server renders yearly values. Feature tooltips: public/assets/js/home.js.
--}}
@php
  $upgradeMode = $upgradeMode ?? false;
  $locale = app()->getLocale();
  $savePercent = (int) ($averageDiscount ?? 0);
  $labelAfter = \App\Support\Money::labelAfter();
  $plans = $products->values()->map(function ($product) use ($locale) {
      $enName = $product->getTranslation('name', 'en');
      $hasYearly = (float) $product->yearly_price > 0;
      $monthlyAmount = number_format((float) $product->monthly_price, 0);
      $whoKey = 'homepage.pricing.who.'.str($enName)->lower()->replace(' ', '_');
      $plansKey = 'pricing_plans.'.str($enName)->lower()->replace(' ', '_').'.who';

      return [
          'product' => $product,
          'id' => $product->id,
          'en_name' => $enName,
          'name' => $product->getTranslation('name', $locale),
          'slug' => str($enName)->lower()->replace(' ', '-')->toString(),
          'featured' => $enName === 'Professional',
          'who' => trans()->has($whoKey) ? __($whoKey) : (trans()->has($plansKey) ? __($plansKey) : $product->getTranslation('description', $locale)),
          'currency' => \App\Support\Money::label($product->currency),
          'monthly' => $monthlyAmount,
          'yearly' => $hasYearly ? number_format((float) $product->yearly_price / 12, 0) : $monthlyAmount,
          'billed_monthly' => __('homepage.pricing.billed_monthly'),
          'billed_yearly' => $hasYearly
              ? __('homepage.pricing.billed_yearly', ['amount' => \App\Support\Money::format($product->yearly_price, $product->currency)])
              : __('homepage.pricing.billed_monthly'),
      ];
  });
  $cellClass = fn (array $plan) => $plan['featured'] ? 'is-featured' : '';
@endphp
<section id="pricing" class="hp-section hp-pricing" aria-labelledby="hp-pricing-title">
  <div class="hp-wrap">
    <div class="hp-pricing__head">
      <h2 id="hp-pricing-title" class="hp-h2">{{ __('homepage.pricing.title') }}</h2>
      @if($trialDays > 0)
        <p class="hp-pricing__intro">{{ __('homepage.pricing.text', ['days' => $trialDays]) }}</p>
      @endif
    </div>

    @if($upgradeMode)
    <!-- Upgrade mode: rendered only for requests with ?upgrade_token= -->
    <div class="upgrade-mode-bar js-upgrade-mode-bar hp-upgrade-bar">
      <a href="{{ \App\Support\Marketing\OutboundLink::url('/admin/site-settings?step=4') }}" data-gv-out class="upgrade-back-link">
        <i class="bi {{ $direction === 'rtl' ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i>
        {{ __('pricing.back_to_dashboard') }}
      </a>
    </div>
    <div class="upgrade-expired-alert d-none js-upgrade-expired hp-upgrade-alert" role="alert">
      <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
      <span>{{ __('pricing.upgrade_link_expired') }}</span>
    </div>
    @endif

    <div class="hp-billing">
      <div class="hp-billing__switch" role="group" aria-label="{{ __('homepage.pricing.billing_period') }}" id="billingToggle" data-billing="yearly">
        <button type="button" class="hp-billing__option" data-billing="monthly" aria-pressed="false">{{ __('homepage.pricing.monthly') }}</button>
        <button type="button" class="hp-billing__option" data-billing="yearly" aria-pressed="true">{{ __('homepage.pricing.yearly') }}@if($savePercent > 0) <span class="hp-billing__save">{{ __('homepage.pricing.save', ['percent' => $savePercent]) }}</span>@endif</button>
      </div>
      @if($savePercent > 0)
        {{-- Announced when the period changes (pricing-scripts swaps every .js-billing-line) --}}
        <p class="hp-billing__note js-billing-line" aria-live="polite"
           data-monthly="{{ __('homepage.pricing.note_monthly', ['percent' => $savePercent]) }}"
           data-yearly="{{ __('homepage.pricing.note_yearly', ['percent' => $savePercent]) }}">{{ __('homepage.pricing.note_yearly', ['percent' => $savePercent]) }}</p>
      @endif
    </div>

    <span id="pricing-compare" class="hp-anchor"></span>
    {{-- Wide table: scrolls sideways inside this box on small screens (focusable so keyboards can scroll it) --}}
    <div class="hp-table-scroll" role="region" aria-labelledby="hp-plans-caption" tabindex="0">
      <table class="hp-table hp-plans">
        <caption id="hp-plans-caption" class="visually-hidden">{{ __('homepage.pricing.table_caption') }}</caption>
        <thead>
          <tr>
            <th scope="col" class="hp-plans__corner">{{ __('homepage.pricing.compare_plans') }}</th>
            @foreach($plans as $plan)
              <th scope="col" class="hp-plans__plan {{ $cellClass($plan) }}" data-plan-id="{{ $plan['id'] }}">
                @if($plan['featured'])
                  <span class="hp-plans__badge">{{ __('homepage.pricing.most_popular') }}</span>
                @endif
                <span class="hp-plans__name">{{ $plan['name'] }}</span>
                @if($plan['who'])
                  <span class="hp-plans__who">{{ $plan['who'] }}</span>
                @endif
              </th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          <tr class="hp-plans__price-row">
            <th scope="row">{{ __('homepage.pricing.price_row') }}</th>
            @foreach($plans as $plan)
              <td class="{{ $cellClass($plan) }}">
                <span class="hp-plans__price">@unless($labelAfter)<span class="hp-plans__currency">{{ $plan['currency'] }}</span> @endunless<span class="js-price-amount" data-monthly="{{ $plan['monthly'] }}" data-yearly="{{ $plan['yearly'] }}">{{ $plan['yearly'] }}</span>@if($labelAfter) <span class="hp-plans__currency">{{ $plan['currency'] }}</span>@endif</span>
              </td>
            @endforeach
          </tr>
          <tr>
            <th scope="row">{{ __('homepage.pricing.billing_row') }}</th>
            @foreach($plans as $plan)
              <td class="hp-plans__billing js-billing-line {{ $cellClass($plan) }}" data-monthly="{{ $plan['billed_monthly'] }}" data-yearly="{{ $plan['billed_yearly'] }}">{{ $plan['billed_yearly'] }}</td>
            @endforeach
          </tr>

          {{-- Every feature, in the /pricing table's order, with its tooltip --}}
          @foreach($comparisonFeatures as $i => $feature)
            @php
              $featureKey = $feature['key'];
              $isMultiBranchRow = in_array($featureKey, ['multi_branch_management', 'multi-branch_management'], true);
            @endphp
            <tr>
              <th scope="row" class="hp-plans__feature">
                <span class="hp-feature">
                  <span>{{ $feature['name'] }}</span>
                  @if(!empty($feature['description']))
                    <span class="hp-tip">
                      <button type="button" class="hp-tip__btn" aria-label="{{ __('homepage.pricing.feature_info', ['feature' => $feature['name']]) }}" aria-describedby="hp-tip-{{ $i }}">
                        <svg width="16" height="16" aria-hidden="true" focusable="false"><use href="#hp-i-info"></use></svg>
                      </button>
                      <span class="hp-tip__text" role="tooltip" id="hp-tip-{{ $i }}">{{ $feature['description'] }}</span>
                    </span>
                  @endif
                </span>
              </th>
              @foreach($plans as $plan)
                @php
                  $planFeature = $plan['product']->features->firstWhere('key', $featureKey);
                  $limit = $planFeature?->pivot?->limit;
                @endphp
                <td class="{{ $cellClass($plan) }}">
                  @if($planFeature)
                    @if($isMultiBranchRow)
                      <span class="hp-plans__limit">{{ ($limit !== null && $limit !== '') ? trans_choice('pricing.branch_limit_up_to', (int) $limit, ['count' => (int) $limit]) : __('pricing.branch_limit_unlimited') }}</span>
                    @else
                      <svg class="hp-mark hp-mark--yes" width="20" height="20" role="img" aria-label="{{ __('pricing.included') }}"><use href="#hp-i-yes"></use></svg>
                    @endif
                  @else
                    <svg class="hp-mark hp-mark--no" width="20" height="20" role="img" aria-label="{{ __('pricing.not_included') }}"><use href="#hp-i-no"></use></svg>
                  @endif
                </td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr @class(['js-upgrade-actions-row' => $upgradeMode])>
            <td></td>
            @foreach($plans as $plan)
              <td class="{{ $cellClass($plan) }}">
                @if($upgradeMode)
                  <button
                    type="button"
                    class="hp-btn {{ $plan['featured'] ? 'hp-btn--primary' : 'hp-btn--secondary' }} hp-btn--small js-upgrade-plan-btn"
                    data-plan-id="{{ $plan['id'] }}"
                    data-plan-name="{{ $plan['en_name'] }}"
                    data-upgrade-label="{{ __('pricing.upgrade_to_this_plan') }}"
                    disabled
                    aria-busy="true"
                  >{{ __('pricing.upgrade_to_this_plan') }}</button>
                @else
                  <a href="{{ route('registration.show', ['locale' => $currentLocale, 'plan' => $plan['slug'], 'billing' => 'yearly']) }}"
                     class="hp-btn {{ $plan['featured'] ? 'hp-btn--primary' : 'hp-btn--secondary' }} hp-btn--small js-get-started"
                     data-plan-slug="{{ $plan['slug'] }}"
                     aria-label="{{ __('homepage.pricing.start_free_trial_plan', ['plan' => $plan['name']]) }}">{{ __('homepage.pricing.start_free_trial') }}</a>
                @endif
              </td>
            @endforeach
          </tr>
        </tfoot>
      </table>
    </div>
    <p class="hp-scroll-hint" aria-hidden="true">{{ __('homepage.pricing.scroll_hint') }}</p>
  </div>

  {{-- Icons used by the table (one copy each) --}}
  <svg class="hp-sprite" aria-hidden="true" focusable="false">
    <symbol id="hp-i-yes" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="#0B7A4B"></circle><path d="M7.5 12.5l3 3 6-6.5" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></symbol>
    <symbol id="hp-i-no" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.5" fill="none" stroke="#6B7770" stroke-width="1.6"></circle><path d="M9 9l6 6M15 9l-6 6" stroke="#6B7770" stroke-width="1.6" stroke-linecap="round"></path></symbol>
    <symbol id="hp-i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.5" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M12 11v6M12 7.5v.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></symbol>
  </svg>
</section>
