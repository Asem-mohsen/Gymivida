{{--
  Pricing cards + plan comparison, shared by the home page and /{locale}/pricing.
  Needs: $products, $comparisonFeatures, $averageDiscount, $demoDocumentation, $upgradeMode.
  $upgradeMode is true only when the request carries ?upgrade_token= (UpgradeMode::fromRequest):
  the upgrade bar, buttons and script are not rendered at all otherwise.
  $showSectionTitle: false on the pricing page, which has its own H1.
--}}
@php
  $upgradeMode = $upgradeMode ?? false;
  $showSectionTitle = $showSectionTitle ?? true;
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

    <!-- Billing Toggle -->
    <div class="pricing-toggle" data-aos="fade-up" data-aos-delay="200">
      <div class="toggle-wrapper">
        <span class="toggle-label" id="monthlyLabel">{{ __('pricing.monthly') }}</span>
        <label class="toggle-switch">
          <input type="checkbox" id="billingToggle" aria-labelledby="monthlyLabel yearlyLabel">
          <span class="toggle-slider"></span>
        </label>
        <span class="toggle-label" id="yearlyLabel">{{ __('pricing.yearly') }} <span class="badge">{{ __('pricing.save') }} {{ $averageDiscount ?? 17 }}%</span></span>
      </div>
    </div>

    <!-- No-Payment Trial Highlight -->
    <div class="pricing-trial-highlight" data-aos="fade-up" data-aos-delay="250">
      <div class="pricing-trial-highlight-inner">
        <i class="bi bi-shield-check"></i>
        <div class="pricing-trial-highlight-text">
          <strong>{{ __('pricing.no_payment_required') }}</strong>
        </div>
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
    <div class="row gy-4 justify-content-center" data-aos="fade-up" data-aos-delay="300">

      @foreach($products as $index => $product)
        <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="{{ 300 + ($index * 100) }}">
          <div class="pricing-card {{ $product->name === 'Professional' ? 'featured' : '' }}" data-plan-id="{{ $product->id }}" data-plan-name="{{ $product->getTranslation('name', 'en') }}">

            @if($product->getTranslation('name', 'en') === 'Professional')
              <div class="featured-badge">{{ __('pricing.most_popular') }}</div>
            @endif
            @if($upgradeMode)
              <div class="current-plan-badge d-none">{{ __('pricing.current_plan') }}</div>
            @endif

            <div class="pricing-header">
              <h3>{{ $product->getTranslation('name', app()->getLocale()) }}</h3>
              <p class="pricing-description">{{ $product->getTranslation('description', app()->getLocale()) }}</p>
            </div>

            <div class="pricing-price">
              <div class="price-wrapper">
                @unless(\App\Support\Money::labelAfter())
                  <span class="currency">{{ \App\Support\Money::label($product->currency) }}</span>
                @endunless
                <span class="amount monthly-price">{{ number_format($product->monthly_price, 0) }}</span>
                <span class="amount yearly-price" style="display: none;">{{ number_format($product->yearly_price / 12, 0) }}</span>
                @if(\App\Support\Money::labelAfter())
                  <span class="currency currency--after">{{ \App\Support\Money::label($product->currency) }}</span>
                @endif
                <span class="period">
                  <span class="monthly-period">{{ __('pricing.month') }}</span>
                  <span class="yearly-period" style="display: none;">{{ __('pricing.month') }}</span>
                </span>
              </div>
              @php
                $priceArgs = [
                    'monthly' => \App\Support\Money::format($product->monthly_price, $product->currency),
                    'yearly_monthly' => \App\Support\Money::format($product->yearly_price / 12, $product->currency),
                    'yearly' => \App\Support\Money::format($product->yearly_price, $product->currency),
                ];
              @endphp
              @if((float) $product->yearly_price > 0)
                {{-- Both prices spelled out under the big number, whichever toggle is on --}}
                <div class="price-alternative monthly-total">{{ __('pricing.or_yearly', $priceArgs) }}</div>
                <div class="yearly-total" style="display: none;">{{ __('pricing.billed_yearly_or_monthly', $priceArgs) }}</div>
              @endif
              @if($product->trial_period_days > 0)
                <div class="trial-period">
                  <span class="trial-badge">
                    <i class="bi bi-gift"></i>
                    {{ __('pricing.days_free_trial', ['days' => $product->trial_period_days]) }}
                  </span>
                </div>
              @endif
            </div>

            <div class="pricing-features">
              <ul>
                @foreach($product->features as $feature)
                  @php
                    $isMultiBranchFeature = in_array($feature->key ?? '', ['multi_branch_management', 'multi-branch_management'], true);
                    $branchLimit = $feature->pivot->limit ?? null;
                  @endphp
                  <li>
                    <i class="bi bi-check-circle-fill"></i>
                    <span class="pricing-feature-line">
                      <span class="pricing-feature-name">{{ $feature->getTranslation('name', app()->getLocale()) }}</span>
                      @if($isMultiBranchFeature)
                        @if($branchLimit !== null && $branchLimit !== '')
                          <span class="pricing-feature-limit">{{ __('pricing.branch_limit_up_to', ['count' => (int) $branchLimit]) }}</span>
                        @else
                          <span class="pricing-feature-limit">{{ __('pricing.branch_limit_unlimited') }}</span>
                        @endif
                      @endif
                    </span>
                  </li>
                @endforeach
              </ul>
            </div>

            <div class="pricing-footer">
              @php
                $planEnName = $product->getTranslation('name', 'en');
                $planSlug = str($planEnName)->lower()->replace(' ', '-')->toString();
              @endphp
              @if($upgradeMode)
              <button
                type="button"
                class="pricing-btn js-upgrade-plan-btn {{ $planEnName === 'Professional' ? 'btn-featured' : '' }}"
                data-plan-id="{{ $product->id }}"
                data-plan-name="{{ $planEnName }}"
                data-upgrade-label="{{ __('pricing.upgrade_to_this_plan') }}"
                disabled
                aria-busy="true"
              >
                {{ __('pricing.upgrade_to_this_plan') }}
              </button>
              @else
              <a href="{{ route('registration.show', ['locale' => $currentLocale, 'plan' => $planSlug]) }}" class="pricing-btn js-get-started {{ $planEnName === 'Professional' ? 'btn-featured' : '' }}" data-plan-slug="{{ $planSlug }}">
                {{ __('registration.start_free_trial') }}
              </a>
              @endif
            </div>

          </div>
        </div>
      @endforeach

    </div>

    <!-- Pricing Note -->
    <div class="pricing-note" data-aos="fade-up" data-aos-delay="600">
      <p><i class="bi bi-info-circle"></i> {{ __('pricing.all_plans_note') }}
        @if($demoDocumentation && $demoDocumentation->file_path)
          <a href="{{ $demoDocumentation->file_url }}" class="text-decoration-underline fw-semibold" download="{{ $demoDocumentation->file_name ?: basename($demoDocumentation->file_path) }}">{{ __('pricing.download_demo_link') }}</a>.
        @endif
      </p>
    </div>

    <div class="demo-cta" data-aos="fade-up">
      <p>{{ __('interactive_demo.pricing_note') }}</p>
      <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'pricing_page']) }}" class="btn-demo" data-demo-placement="pricing">
        <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('interactive_demo.cta') }}
      </a>        </div>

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
                              aria-label="{{ __('pricing.included_with_branch_limit', ['count' => (int) $planBranchLimit]) }}"
                            >{{ __('pricing.branch_limit_up_to', ['count' => (int) $planBranchLimit]) }}</span>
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
