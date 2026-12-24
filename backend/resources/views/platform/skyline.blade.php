<svg class="city" viewBox="0 0 540 235" preserveAspectRatio="xMinYMax meet" fill="none" aria-hidden="true">
<defs>
<linearGradient id="glass" x2="0" y2="1"><stop stop-color="#4fdabb" stop-opacity=".28"/><stop offset="1" stop-color="#0b534f" stop-opacity=".9"/></linearGradient>
<linearGradient id="shade"><stop stop-color="#092e3b"/><stop offset="1" stop-color="#11635f"/></linearGradient>
<pattern id="windows" width="11" height="13" patternUnits="userSpaceOnUse"><path d="M2 2h6v8H2z" fill="#7ce7cf" opacity=".17"/></pattern>
</defs>
<circle cx="210" cy="160" r="126" fill="#8cf6c2" opacity=".08"/>
<g stroke="#95e9cd" stroke-width=".7" opacity=".3">
@foreach([142,160,182,208] as $r)<circle cx="210" cy="160" r="{{ $r }}"/>@endforeach
</g>
@foreach([[-20,94,70],[54,74,42],[120,130,52],[266,112,46],[345,74,51],[400,46,46]] as [$x,$h,$w])
<rect x="{{ $x }}" y="{{ 235-$h }}" width="{{ $w }}" height="{{ $h }}" fill="url(#windows)"/>
@endforeach
<g stroke="#7bddc3" stroke-width=".9">
@foreach([[74,149,56,27],[207,196,62,34],[308,124,47,26],[14,83,49,18],[133,103,47,22],[245,73,59,24],[359,49,39,14]] as [$x,$h,$w,$d])
<g transform="translate({{ $x }} {{ 235-$h }})">
<path d="M0 {{ $h }}V0L{{ $w }} -18V{{ $h }}" fill="url(#glass)"/>
<path d="M{{ $w }} {{ $h }}V-18l{{ $d }} 12V{{ $h }}" fill="url(#shade)"/>
@for($i=1;$i<6;$i++)<path d="M{{ $w*$i/6 }} -{{ 3*$i }}V{{ $h }}" opacity=".45"/>@endfor
@for($j=8;$j<$h+18;$j+=11)<path d="M0 {{ $j }}l{{ $w }} -18 {{ $d }} 12" opacity=".55"/>@endfor
</g>
@endforeach
</g></svg>
