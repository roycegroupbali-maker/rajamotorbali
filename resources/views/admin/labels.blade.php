<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Label barcode</title>
<style>
    body { font: 11px sans-serif; margin: 8mm; }
    .sheet { display: flex; flex-wrap: wrap; gap: 3mm; }
    .label { width: 50mm; border: 1px dashed #aaa; padding: 2mm; text-align: center; break-inside: avoid; }
    .label svg { max-width: 100%; }
    @media print { button { display: none; } }
</style>
</head>
<body>
<p><button onclick="print()">Cetak</button></p>
<div class="sheet">
    @foreach ($products as $product)
        @for ($i = 0; $i < $copies; $i++)
            <div class="label">
                <div>{{ $product->name }}</div>
                <svg class="bar" data-code="{{ $product->code }}"></svg>
                <div>Rp {{ number_format($product->sell_price, 0, ',', '.') }}</div>
            </div>
        @endfor
    @endforeach
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<script>
for (const el of document.querySelectorAll('.bar')) {
    JsBarcode(el, el.dataset.code, { format: 'CODE128', height: 40, width: 1.5, fontSize: 12, margin: 4 });
}
</script>
</body>
</html>
