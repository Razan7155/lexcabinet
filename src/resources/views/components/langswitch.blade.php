<div class="lang">
  <a href="{{ route('lang', 'fr') }}" class="{{ app()->getLocale() === 'fr' ? 'on' : '' }}">FR</a>
  <a href="{{ route('lang', 'ar') }}" class="{{ app()->getLocale() === 'ar' ? 'on' : '' }}">AR</a>
  <span class="sep">|</span>
  <a href="{{ route('lang', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'on' : '' }}">EN</a>
</div>
