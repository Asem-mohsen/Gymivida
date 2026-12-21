{{--
  One FAQ answer: the generated free-trial / pricing answers (built from the live plans) or the
  stored text, plus its PDF link. Shared by components/faq-accordion (/faq) and the home page.
  Needs: $faq, $products.
--}}
          @if($faq->kind === \App\Enums\FaqKind::FreeTrial)
            <p class="faq-answer-lead">{{ __('faq.free_trial_lead') }}</p>
            @if($products->isEmpty())
              <p class="mb-0 text-muted">{{ __('faq.no_trial_configured') }}</p>
            @else
            <ul class="mb-0 faq-free-trial-plans">
              @foreach($products as $product)
                <li>
                  <span class="faq-plan-name">{{ $product->getTranslation('name', app()->getLocale()) }}</span>
                  <span class="text-muted">—</span>
                  @if($product->trial_period_days > 0)
                    {{ __('pricing.days_free_trial', ['days' => $product->trial_period_days]) }}
                  @else
                    {{ __('faq.no_trial_configured') }}
                  @endif
                </li>
              @endforeach
            </ul>
            @endif
          @elseif($faq->kind === \App\Enums\FaqKind::Pricing)
            @if($products->isEmpty())
              <p class="mb-0 text-muted">{{ __('faq.pricing_unavailable') }}</p>
            @else
            <p class="faq-answer-lead">{{ __('faq.pricing_lead') }}</p>
            <ul class="faq-free-trial-plans">
              @foreach($products as $product)
                @php
                  $monthly = (float) $product->monthly_price;
                  $yearly = (float) $product->yearly_price;
                  $yearlySaving = ($monthly > 0 && $yearly > 0 && $yearly < $monthly * 12)
                      ? (int) round((1 - $yearly / ($monthly * 12)) * 100)
                      : 0;
                  $branchFeature = $product->features->first(
                      fn ($f) => in_array($f->key ?? '', ['multi_branch_management', 'multi-branch_management'], true)
                  );
                  $branchLimit = $branchFeature?->pivot->limit;
                @endphp
                <li>
                  <span class="faq-plan-name">{{ $product->getTranslation('name', app()->getLocale()) }}</span>
                  <span class="text-muted">—</span>
                  {{ __('faq.pricing_plan_line', [
                      'monthly' => \App\Support\Money::format($monthly, $product->currency),
                      'yearly_monthly' => \App\Support\Money::format($yearly / 12, $product->currency),
                      'yearly' => \App\Support\Money::format($yearly, $product->currency),
                  ]) }}
                  @if($yearlySaving > 0)
                    {{ __('faq.pricing_yearly_saving', ['percent' => $yearlySaving]) }}
                  @endif
                  @if($branchFeature)
                    ·
                    @if($branchLimit !== null && $branchLimit !== '')
                      {{ trans_choice('pricing.branch_limit_up_to', (int) $branchLimit, ['count' => (int) $branchLimit]) }}
                    @else
                      {{ __('pricing.branch_limit_unlimited') }}
                    @endif
                  @endif
                </li>
              @endforeach
            </ul>
            <p class="mb-0">{{ __('faq.pricing_after') }}</p>
            @endif
          @else
            <div class="faq-answer">{!! nl2br(e($faq->answerForLocale())) !!}</div>
            @if($faq->documentation_type)
              @php
                $doc = \App\Models\Documentation::getByType($faq->documentation_type, app()->getLocale());
              @endphp
              @if($doc && $doc->file_path)
                <p class="faq-doc-download mb-0">
                  <a
                    href="{{ $doc->file_url }}"
                    class="faq-doc-link"
                    download="{{ $doc->file_name ?: 'guide.pdf' }}"
                    rel="nofollow"
                  >
                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                    <span>
                      @if($faq->documentation_type === 'registration')
                        {{ __('faq.download_registration_link') }}
                      @else
                        {{ __('faq.download_documentation_link') }}
                      @endif
                    </span>
                  </a>
                </p>
              @endif
            @endif
          @endif
