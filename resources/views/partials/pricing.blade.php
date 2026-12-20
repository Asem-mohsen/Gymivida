{{--
  Pricing cards + plan comparison, shared by the home page and /{locale}/pricing.
  Needs: $products, $comparisonFeatures, $averageDiscount, $demoDocumentation, $upgradeMode.
  $upgradeMode is true only when the request carries ?upgrade_token= (UpgradeMode::fromRequest):
  the upgrade bar, buttons and script are not rendered at all otherwise.
  $showSectionTitle: false on the pricing page, which has its own H1.

  Card copy ("who it's for", lead line, five highlights) comes from lang/{locale}/pricing_plans.php,
  keyed by the plan's English name; the full feature list is only in the comparison table.
  Yearly is the default billing period: the server renders yearly prices, pricing-scripts swaps them.
--}}
@php
  $upgradeMode = $upgradeMode ?? false;
  $showSectionTitle = $showSectionTitle ?? true;
  $locale = app()->getLocale();
  $isHome = request()->routeIs('home');
  // Arabic copy writes the trial numbers in Arabic-Indic digits ("٦٠ يومًا"); prices stay Western.
  $localDigits = fn ($n) => $locale === 'ar' ? strtr((string) $n, ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']) : (string) $n;
  $trialDays = (int) $products->pluck('trial_period_days')->filter(fn ($d) => (int) $d > 0)->min();
  $saveLabel = __('pricing.yearly_save', ['percent' => $localDigits($averageDiscount ?? 17)]);
  $talkHref = $isHome ? '#book-demo' : route('home', ['locale' => $currentLocale]).'#book-demo';
@endphp
<!-- Pricing Section -->
<section id="pricing" class="pricing section light-background">

  @if($showSectionTitle)
  <!-- Section Title -->
  <div class="container section-title" data-aos="fade-up">
    <span class="subtitle">{{ __('pricing.subtitle') }}</span>
    <h2>{{ __('pricing.title') }}</h2>
    <p>
      {{ __('pricing.description') }}
    </p>
  </div><!-- End Section Title -->
  @endif

  <div class="container" data-aos="fade-up" data-aos-delay="100">

    @if($trialDays > 0)
    <!-- One trial banner for every plan -->
    <div class="pricing-trial-banner">
      <svg class="pricing-trial-banner__icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      <p><strong>{{ __('pricing.trial_banner_strong', ['days' => $localDigits($trialDays)]) }}</strong> {{ __('pricing.trial_banner_rest', ['next' => $localDigits($trialDays + 1)]) }}</p>
    </div>
    @endif

    <!-- Billing toggle: two real buttons, aria-pressed; yearly by default -->
    <div class="pricing-toggle">
      <div class="pricing-toggle__group" role="group" aria-label="{{ __('pricing.billing_period') }}" id="billingToggle" data-billing="yearly">
        <button type="button" class="pricing-toggle__option" data-billing="monthly" aria-pressed="false">{{ __('pricing.monthly') }}</button>
        <button type="button" class="pricing-toggle__option" data-billing="yearly" aria-pressed="true">{{ __('pricing.yearly') }} <span class="pricing-toggle__save">{{ $saveLabel }}</span></button>
      </div>
    </div>

    @if($upgradeMode)
    <!-- Upgrade mode: rendered only for requests with ?upgrade_token= -->
    <div class="upgrade-mode-bar js-upgrade-mode-bar">
      <a href="{{ \App\Support\Marketing\OutboundLink::url('/admin/site-settings?step=4') }}" data-gv-out class="upgrade-back-link">
        <i class="bi {{ $direction === 'rtl' ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i>
        {{ __('pricing.back_to_dashboard') }}
      </a>
    </div>
    <div class="upgrade-expired-alert d-none js-upgrade-expired" role="alert">
      <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
      <span>{{ __('pricing.upgrade_link_expired') }}</span>
    </div>
    @endif

    <!-- Pricing Cards -->
    <div class="row gy-4 justify-content-center pricing-cards">

      @foreach($products as $index => $product)
        @php
          $planEnName = $product->getTranslation('name', 'en');
          $planSlug = str($planEnName)->lower()->replace(' ', '-')->toString();
          $isFeatured = $planEnName === 'Professional';
          $isEnterprise = $planEnName === 'Enterprise';
          $copyKey = 'pricing_plans.'.str($planEnName)->lower()->replace(' ', '_')->toString();
          $copy = trans()->has($copyKey) ? __($copyKey) : null;
          $previous = $index > 0 ? $products->values()->get($index - 1) : null;
          $who = $copy['who'] ?? $product->getTranslation('description', $locale);
          $lead = isset($copy['lead']) ? str_replace(':plan', $previous?->getTranslation('name', $locale) ?? '', $copy['lead']) : null;
          $highlights = $copy['highlights']
              ?? $product->features->take(5)->map(fn ($f) => $f->getTranslation('name', $locale))->all();
          $branchFeature = $product->features->first(fn ($f) => in_array($f->key ?? '', ['multi_branch_management', 'multi-branch_management'], true));
          $branchLimit = $branchFeature?->pivot?->limit;
          $branchChip = $branchFeature === null ? null
              : (($branchLimit !== null && $branchLimit !== '')
                  ? trans_choice('pricing.branch_limit_up_to', (int) $branchLimit, ['count' => $localDigits((int) $branchLimit)])
                  : __('pricing.branch_limit_unlimited'));
          $hasYearly = (float) $product->yearly_price > 0;
          $monthlyAmount = number_format((float) $product->monthly_price, 0);
          $yearlyAmount = $hasYearly ? number_format((float) $product->yearly_price / 12, 0) : $monthlyAmount;
          $yearlyLine = $hasYearly
              ? __('pricing.billed_yearly_total', ['amount' => \App\Support\Money::format($product->yearly_price, $product->currency)])
              : __('pricing.billed_monthly');
          $monthlyLine = __('pricing.billed_monthly');
        @endphp
        <div class="col-lg-4 col-md-6">
          <article class="pricing-card {{ $isFeatured ? 'featured' : '' }}" data-plan-id="{{ $product->id }}" data-plan-name="{{ $planEnName }}" aria-labelledby="plan-name-{{ $product->id }}">

            @if($isFeatured)
              <div class="featured-badge">{{ __('pricing.most_popular') }}</div>
            @endif
            @if($upgradeMode)
              <div class="current-plan-badge d-none">{{ __('pricing.current_plan') }}</div>
            @endif

            <div class="pricing-header">
              <h3 id="plan-name-{{ $product->id }}">{{ $product->getTranslation('name', $locale) }}</h3>
              @if($who)
                <p class="pricing-description">{{ $who }}</p>
              @endif
              @if($branchChip)
                <p class="pricing-branch-chip">{{ $branchChip }}</p>
              @endif
            </div>

            <div class="pricing-price">
              <p class="price-wrapper">
                @unless(\App\Support\Money::labelAfter())
                  <span class="currency">{{ \App\Support\Money::label($product->currency) }}</span>
                @endunless
                <span class="amount js-price-amount" data-monthly="{{ $monthlyAmount }}" data-yearly="{{ $yearlyAmount }}">{{ $yearlyAmount }}</span>
                @if(\App\Support\Money::labelAfter())
                  <span class="currency currency--after">{{ \App\Support\Money::label($product->currency) }}</span>
                @endif
                <span class="period">{{ __('pricing.month') }}</span>
              </p>
              <p class="pricing-billing-line js-billing-line" data-monthly="{{ $monthlyLine }}" data-yearly="{{ $yearlyLine }}">{{ $yearlyLine }}</p>
            </div>

            <div class="pricing-features">
              @if($lead)
                <p class="pricing-features-lead">{{ $lead }}</p>
              @endif
              <ul>
                @foreach($highlights as $highlight)
                  <li>
                    <svg class="pricing-check" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5 9-10"/></svg>
                    <span>{{ $highlight }}</span>
                  </li>
                @endforeach
              </ul>
            </div>

            <div class="pricing-footer">
              @if($upgradeMode)
              <button
                type="button"
                class="pricing-btn js-upgrade-plan-btn {{ $isFeatured ? 'btn-featured' : '' }}"
                data-plan-id="{{ $product->id }}"
                data-plan-name="{{ $planEnName }}"
                data-upgrade-label="{{ __('pricing.upgrade_to_this_plan') }}"
                disabled
                aria-busy="true"
              >
                {{ __('pricing.upgrade_to_this_plan') }}
              </button>
              @elseif($isEnterprise)
              <a href="{{ $talkHref }}" class="pricing-btn" data-book-demo-placement="pricing_enterprise">
                {{ __('pricing.talk_to_us') }}
              </a>
              @else
              <a href="{{ route('registration.show', ['locale' => $currentLocale, 'plan' => $planSlug, 'billing' => 'yearly']) }}" class="pricing-btn js-get-started {{ $isFeatured ? 'btn-featured' : '' }}" data-plan-slug="{{ $planSlug }}">
                {{ __('pricing.start_free_trial') }}
              </a>
              @endif
            </div>

          </article>
        </div>
      @endforeach

    </div>

    <!-- Under the cards -->
    <p class="pricing-footnote">
      {{ __('pricing.plans_footnote') }}
      <a href="#pricing-compare" class="pricing-footnote__link">{{ __('pricing.compare_all_features') }}&nbsp;<span aria-hidden="true">{{ $direction === 'rtl' ? '←' : '→' }}</span></a>
      @if($demoDocumentation && $demoDocumentation->file_path)
        <br><a href="{{ $demoDocumentation->file_url }}" class="pricing-footnote__link" download="{{ $demoDocumentation->file_name ?: basename($demoDocumentation->file_path) }}">{{ __('pricing.download_demo_link') }}</a>
      @endif
    </p>

    <div class="demo-cta">
      <p>{{ __('interactive_demo.pricing_note') }}</p>
      <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'pricing_page']) }}" class="btn-demo" data-demo-placement="pricing">
        <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('interactive_demo.cta') }}
      </a>
    </div>

  </div>

</section>
<!-- /Pricing Section -->

<!-- Pricing Comparison -->
<section id="pricing-compare" class="pricing-compare section">
  <div class="container" data-aos="fade-up">
    <div class="section-title">
      <span class="subtitle">{{ __('pricing.compare_subtitle') }}</span>
      <h2>{{ __('pricing.compare_title') }}</h2>
      <p>{{ __('pricing.compare_description') }}</p>
    </div>

    @if(!empty($comparisonFeatures))
      <div class="comparison-table-wrapper" data-aos="fade-up" data-aos-delay="150">
        <table class="comparison-table">
          <thead>
            <tr>
              <th scope="col">{{ __('pricing.feature') }}</th>
              @foreach($products as $product)
                <th scope="col" data-plan-id="{{ $product->id }}">{{ $product->getTranslation('name', app()->getLocale()) }}</th>
              @endforeach
            </tr>
            @if($upgradeMode)
            <tr class="js-upgrade-actions-row">
              <th scope="col"></th>
              @foreach($products as $product)
                <th scope="col">
                  <button
                    type="button"
                    class="pricing-btn js-upgrade-plan-btn"
                    data-plan-id="{{ $product->id }}"
                    data-plan-name="{{ $product->getTranslation('name', 'en') }}"
                    data-upgrade-label="{{ __('pricing.upgrade') }}"
                    disabled
                    aria-busy="true"
                  >
                    {{ __('pricing.upgrade') }}
                  </button>
                </th>
              @endforeach
            </tr>
            @endif
          </thead>
          <tbody>
            @foreach($comparisonFeatures as $feature)
              @php
                $featureKey = $feature['key'];
                $featureName = $feature['name'];
                $featureDescription = $feature['description'] ?? null;
              @endphp
              <tr>
                <td data-label="{{ __('pricing.feature') }}">
                  <div class="feature-label">
                    <span>{{ $featureName }}</span>
                    @if(!empty($featureDescription))
                      <button type="button" class="feature-tooltip" data-tooltip="{{ $featureDescription }}" aria-label="{{ __('pricing.feature') }}: {{ $featureName }}">
                        <i class="bi bi-info-circle"></i>
                      </button>
                    @endif
                  </div>
                </td>
                @foreach($products as $product)
                  @php
                    $hasFeature = $product->features->contains('key', $featureKey);
                    $isMultiBranchRow = in_array($featureKey, ['multi_branch_management', 'multi-branch_management'], true);
                    $planFeature = $hasFeature ? $product->features->firstWhere('key', $featureKey) : null;
                    $planBranchLimit = $planFeature?->pivot?->limit;
                  @endphp
                  <td data-label="{{ $product->getTranslation('name', app()->getLocale()) }}">
                    @if($hasFeature)
                      @if($isMultiBranchRow)
                        <div class="compare-cell-branch">
                          <span class="compare-icon compare-icon-true" aria-hidden="true">
                            <i class="bi bi-check-circle-fill"></i>
                          </span>
                          @if($planBranchLimit !== null && $planBranchLimit !== '')
                            <span
                              class="compare-branch-caption"
                              role="img"
                              aria-label="{{ trans_choice('pricing.included_with_branch_limit', (int) $planBranchLimit, ['count' => (int) $planBranchLimit]) }}"
                            >{{ trans_choice('pricing.branch_limit_up_to', (int) $planBranchLimit, ['count' => (int) $planBranchLimit]) }}</span>
                          @else
                            <span
                              class="compare-branch-caption"
                              role="img"
                              aria-label="{{ __('pricing.included_unlimited_branches') }}"
                            >{{ __('pricing.branch_limit_unlimited') }}</span>
                          @endif
                        </div>
                      @else
                        <span class="compare-icon compare-icon-true" role="img" aria-label="{{ __('pricing.included') }}">
                          <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        </span>
                      @endif
                    @else
                      <span class="compare-icon compare-icon-false" role="img" aria-label="{{ __('pricing.not_included') }}">
                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                      </span>
                    @endif
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="comparison-empty" data-aos="fade-up" data-aos-delay="150">
        <p><i class="bi bi-info-circle"></i> Feature details will appear here once they are configured for each plan.</p>
      </div>
    @endif
  </div>
</section>
<!-- /Pricing Comparison -->
