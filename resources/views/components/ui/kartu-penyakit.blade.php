<div class="disease-grid">
    @foreach ($previewData['diseases'] as $disease)
        <article class="panel disease-card">
            <img src="{{ $disease['image'] }}" alt="Contoh gejala {{ $disease['name'] }}" loading="lazy">
            <div><h3>{{ $disease['name'] }}</h3><p>{{ $disease['description'] }}</p></div>
        </article>
    @endforeach
</div>
<p class="media-credit">Foto gejala dari <a href="{{ $previewData['credits']['diseases'] }}">BananaLSD</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>
