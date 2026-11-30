{{-- Petits dessins au trait pour chaque type d'occasion (accueil public, nouvel événement). Paramètre : $type. --}}
<svg viewBox="0 0 48 48" width="48" height="48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
@switch($type)
  @case('christmas')
    <path d="M24 5l-9 13h5l-8 11h6L10 39h28l-8-10h6l-8-11h5z" fill="#e1efe6"/><path d="M24 39v5"/><circle cx="20" cy="24" r="1.6" fill="#c2412d" stroke="none"/><circle cx="28" cy="31" r="1.6" fill="#c2412d" stroke="none"/><circle cx="24" cy="15" r="1.4" fill="#d99a1e" stroke="none"/>
    @break
  @case('birthday')
    <rect x="9" y="24" width="30" height="16" rx="2" fill="#fbe5de"/><path d="M9 31c4 3 7-3 10 0s7 3 10 0 7-3 10 0"/><path d="M17 24v-7M24 24v-7M31 24v-7"/><path d="M17 12c-1.5 1.5-1.5 3 0 3.5 1.5-.5 1.5-2 0-3.5zM24 11c-1.5 1.5-1.5 3 0 3.5 1.5-.5 1.5-2 0-3.5zM31 12c-1.5 1.5-1.5 3 0 3.5 1.5-.5 1.5-2 0-3.5z" fill="#d99a1e" stroke="#d99a1e"/>
    @break
  @case('birth')
    <path d="M12 22h24v4a12 12 0 0 1-24 0z" fill="#e4e9f6"/><path d="M12 22c0-8 5-13 12-13v13"/><circle cx="17" cy="40" r="3"/><circle cx="33" cy="40" r="3"/><path d="M36 22l4-6"/>
    @break
  @case('wedding')
    <circle cx="19" cy="28" r="9" fill="#fbf0d5"/><circle cx="29" cy="28" r="9"/><path d="M26 14l3-5 3 5-3 4z" fill="#e4e9f6"/>
    @break
  @case('housewarming')
    <path d="M8 22L24 9l16 13" /><path d="M12 19v20h24V19" fill="#fbe5de"/><rect x="20" y="27" width="8" height="12" fill="#fffdf8"/><path d="M33 13v-4h3v7"/>
    @break
  @default
    <path d="M14 8h20a2 2 0 0 1 2 2v30l-12-6-12 6V10a2 2 0 0 1 2-2z" fill="#e4e9f6"/><path d="M18 17l3 3 7-7"/><path d="M18 26h12"/>
@endswitch
</svg>
