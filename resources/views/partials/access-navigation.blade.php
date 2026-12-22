@can('clinical')
<a aria-label="{{ __('patients.title') }}" class="workspace-nav__link {{ request()->routeIs('clinical.patients.*')?'is-active':'' }}" href="{{ route('clinical.patients.index',['locale'=>app()->getLocale()]) }}" @if(request()->routeIs('clinical.patients.*')) aria-current="page" @endif><span class="workspace-nav__icon"><x-ui.icon name="users"/></span><span class="workspace-nav__text">{{ __('patients.title') }}</span></a>
<a aria-label="{{ __('consultations.title') }}" class="workspace-nav__link {{ request()->routeIs('clinical.consultations.*','clinical.documents.*','clinical.plans.*','clinical.literacy.*')?'is-active':'' }}" href="{{ route('clinical.consultations.index',['locale'=>app()->getLocale()]) }}"><span class="workspace-nav__icon"><x-ui.icon name="notes"/></span><span class="workspace-nav__text">{{ __('consultations.title') }}</span></a>
<a class="workspace-nav__link {{ request()->routeIs('clinical.nutrition.*') ? 'is-active' : '' }}" href="{{ route('clinical.nutrition.index', ['locale' => app()->getLocale()]) }}" @if(request()->routeIs('clinical.nutrition.*')) aria-current="page" @endif aria-label="{{ __('ciqual.tools') }}">
    <span class="workspace-nav__icon"><x-ui.icon name="leaf" /></span><span class="workspace-nav__text">{{ __('ciqual.tools') }}</span>
</a>
<a aria-label="{{ __('help.title') }}" class="workspace-nav__link {{ request()->routeIs('clinical.help') ? 'is-active' : '' }}" href="{{ route('clinical.help', ['locale' => app()->getLocale()]) }}" @if(request()->routeIs('clinical.help')) aria-current="page" @endif><span class="workspace-nav__icon"><x-ui.icon name="help" /></span><span class="workspace-nav__text">{{ __('help.title') }}</span></a>
@endcan
@if(config('workspace-navigation.show_management_links'))
@foreach(['team'=>'team.index','practice'=>'practice.settings'] as $ability=>$target)
@can($ability)<a aria-label="{{ __('access.'.$ability) }}" class="workspace-nav__link {{ request()->routeIs($target)?'is-active':'' }}" href="{{ route($target,['locale'=>app()->getLocale()]) }}"><span class="workspace-nav__icon"><x-ui.icon name="settings"/></span><span class="workspace-nav__text">{{ __('access.'.$ability) }}</span></a>@endcan
@endforeach
@endif
<a aria-label="{{ __('access.account') }}" class="workspace-nav__link {{ request()->routeIs('account.*')?'is-active':'' }}" href="{{ route('account.show',['locale'=>app()->getLocale()]) }}"><span class="workspace-nav__icon"><x-ui.icon name="users"/></span><span class="workspace-nav__text">{{ __('access.account') }}</span></a>
@if(config('workspace-navigation.show_management_links'))
<a aria-label="{{ __('access.switch') }}" class="workspace-nav__link" href="{{ route('practice.choose',['locale'=>app()->getLocale()]) }}"><span class="workspace-nav__icon"><x-ui.icon name="home"/></span><span class="workspace-nav__text">{{ __('access.switch') }}</span></a>

@can('security')<a class="workspace-nav__link {{ request()->routeIs('practice.security')?'is-active':'' }}" href="{{ route('practice.security',['locale'=>app()->getLocale()]) }}"><span class="workspace-nav__icon"><x-ui.icon name="settings"/></span><span class="workspace-nav__text">{{ __('security.title') }}</span></a>@endcan
@can('security')<a class="workspace-nav__link {{ request()->routeIs('practice.privacy.*')?'is-active':'' }}" href="{{ route('practice.privacy.index',['locale'=>app()->getLocale()]) }}"><span class="workspace-nav__icon"><x-ui.icon name="file"/></span><span class="workspace-nav__text">{{ __('privacy.queue') }}</span></a>@endcan
@endif
