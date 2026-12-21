{{-- APX · Reopens the cookie banner. Used inside CMS pages as the {cookie-settings} line. --}}
<p><x-ui.button variant="default" size="sm" x-data @click="$dispatch('apx-cookie-settings')">{{ __('Change cookie settings') }}</x-ui.button></p>
