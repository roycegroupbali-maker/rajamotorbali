<section id="layanan">
    <h2>Layanan kami</h2>
    <div class="grid">
        @foreach ([
            'Servis berkala' => 'Ganti oli dan filter, cek rem, aki, serta cairan.',
            'Mesin dan tune up' => 'Mesin pincang, bocor, panas berlebih, atau sulit hidup.',
            'AC dan kelistrikan' => 'AC kurang dingin, aki, starter, dan lampu.',
            'Suku cadang' => 'Oli, filter, kampas rem, busi, ban, dan aki.',
        ] as $title => $text)
        <div class="box"><h3>{{ $title }}</h3><span class="mute">{{ $text }}</span></div>
        @endforeach
    </div>
</section>
