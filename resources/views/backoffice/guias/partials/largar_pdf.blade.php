{{-- Caixa para largar o PDF da guia (arrastar para cima), ou tocar para o escolher.
     $submeter: grava logo ao largar (página da guia). $codigo: o campo do código a preencher com o nome do ficheiro, se estiver vazio. --}}
<label class="gu-largar {{ $classe ?? '' }}" data-largar @isset($codigo) data-codigo="{{ $codigo }}" @endisset>
    <input type="file" name="pdfs[]" accept=".pdf,image/*" multiple @if($obrigatorio ?? false) required @endif
           @if($submeter ?? false) data-submeter @endif>
    <i class="fas fa-file-pdf"></i>
    <span class="gu-largar-txt">
        <b data-largar-txt>{{ __('Largue aqui o PDF da guia') }}</b>
        <small>{{ __('ou toque para o escolher') }}</small>
    </span>
</label>

@once
<style>
    .gu-largar { position: relative; display: flex; align-items: center; gap: .8rem; width: 100%; margin: 0; padding: .9rem 1rem; cursor: pointer;
                 border: 2px dashed #f3b5bd; border-radius: 12px; background: #fff7f8; color: #b91c1c; }
    .gu-largar input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
    .gu-largar > i { font-size: 1.9rem; }
    .gu-largar-txt { display: flex; flex-direction: column; line-height: 1.25; }
    .gu-largar-txt b { color: #7f1d1d; }
    .gu-largar-txt small { color: #b45309; }
    .gu-largar.sobre { background: #fee2e2; border-color: #dc2626; border-style: solid; }
    .gu-largar.com-ficheiro { background: #f0fdf4; border-color: #86efac; color: #15803d; }
    .gu-largar.com-ficheiro .gu-largar-txt b { color: #14532d; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-largar]').forEach(function (caixa) {
            var campo = caixa.querySelector('input[type=file]');
            var texto = caixa.querySelector('[data-largar-txt]');
            var mostrar = function () {
                var nomes = Array.prototype.map.call(campo.files, function (f) { return f.name; });
                if (!nomes.length) { return; }
                texto.textContent = nomes.join(', ');
                caixa.classList.add('com-ficheiro');
                // O código da guia: se ainda estiver vazio, vem do nome do ficheiro (sem a extensão)
                var codigo = caixa.dataset.codigo ? document.querySelector(caixa.dataset.codigo) : null;
                if (codigo && !codigo.value.trim()) { codigo.value = nomes[0].replace(/\.[^.]+$/, '').replace(/[_]+/g, ' ').trim(); }
                if (campo.hasAttribute('data-submeter')) { campo.form.submit(); }
            };
            ['dragenter', 'dragover'].forEach(function (ev) {
                caixa.addEventListener(ev, function (e) { e.preventDefault(); caixa.classList.add('sobre'); });
            });
            ['dragleave', 'dragend'].forEach(function (ev) {
                caixa.addEventListener(ev, function () { caixa.classList.remove('sobre'); });
            });
            caixa.addEventListener('drop', function (e) {
                e.preventDefault();
                caixa.classList.remove('sobre');
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    campo.files = e.dataTransfer.files;
                    mostrar();
                }
            });
            campo.addEventListener('change', mostrar);
        });
    });
</script>
@endonce
